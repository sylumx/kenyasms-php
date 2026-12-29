<?php

declare(strict_types=1);

namespace KenyaSms;

use Closure;
use JsonException;

/**
 * Official PHP client for the KenyaSMS REST API (https://kenyasms.com/api-documentation).
 * Covers Safaricom, Airtel Kenya, and Telkom Kenya with Bearer authentication and sandbox testing.
 */
class KenyaSmsClient
{
    public const DEFAULT_BASE_URL = 'https://kenyasms.com/api/v1';

    private readonly string $baseUrl;

    /**
     * @param  (Closure(string, string, array<string, string>, ?string): array{status: int, body: string})|null  $transport
     */
    public function __construct(
        private readonly string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        private readonly bool $sandbox = false,
        private readonly int $timeoutSeconds = 30,
        private readonly ?Closure $transport = null,
    ) {
        if (trim($apiKey) === '') {
            throw new KenyaSmsException('KenyaSMS API key cannot be empty.', 0, 'MISSING_API_KEY');
        }

        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Send a single SMS (POST /sms/send).
     *
     * @param  array<string, mixed>  $options  Optional keys: idempotency_key, priority, schedule_at
     * @return array<string, mixed>
     */
    public function send(
        string $senderId,
        string $recipient,
        string $message,
        string $messageType = 'transactional',
        array $options = [],
    ): array {
        return $this->request('POST', '/sms/send', array_merge([
            'sender_id' => $senderId,
            'recipient' => $recipient,
            'message' => $message,
            'message_type' => $messageType,
        ], $options));
    }

    /**
     * Send bulk SMS to up to 100,000 Kenyan recipients (POST /sms/bulk).
     *
     * @param  array<int, string>  $recipients
     * @param  array<string, mixed>  $options  Optional keys: schedule_at
     * @return array<string, mixed>
     */
    public function sendBulk(
        string $senderId,
        array $recipients,
        string $message,
        string $messageType = 'promotional',
        array $options = [],
    ): array {
        return $this->request('POST', '/sms/bulk', array_merge([
            'sender_id' => $senderId,
            'recipients' => array_values($recipients),
            'message' => $message,
            'message_type' => $messageType,
        ], $options));
    }

    /**
     * Send personalized mail-merge SMS to up to 10,000 recipients (POST /sms/personalized).
     *
     * @param  array<int, array{phone: string, variables: array<string, string>}>  $recipients
     * @return array<string, mixed>
     */
    public function sendPersonalized(
        string $senderId,
        string $template,
        array $recipients,
        string $messageType = 'transactional',
    ): array {
        return $this->request('POST', '/sms/personalized', [
            'sender_id' => $senderId,
            'template' => $template,
            'message_type' => $messageType,
            'recipients' => array_values($recipients),
        ]);
    }

    /**
     * Preview SMS character count, encoding, parts, and account cost (POST /sms/calculate).
     *
     * @return array<string, mixed>
     */
    public function calculate(string $message, string $messageType = 'promotional', int $recipientCount = 1): array
    {
        return $this->request('POST', '/sms/calculate', [
            'message' => $message,
            'message_type' => $messageType,
            'recipient_count' => $recipientCount,
        ]);
    }

    /**
     * Check delivery status for an SMS or campaign UUID (GET /sms/status/{id}).
     *
     * @return array<string, mixed>
     */
    public function getStatus(string $messageId): array
    {
        return $this->request('GET', '/sms/status/'.rawurlencode($messageId));
    }

    /**
     * Start a managed OTP / 2FA verification (POST /verify/start).
     *
     * @param  array<string, mixed>  $options  Optional keys: channel, code_length, expires_in, template
     * @return array<string, mixed>
     */
    public function startVerification(string $phone, string $senderId, array $options = []): array
    {
        return $this->request('POST', '/verify/start', array_merge([
            'phone' => $phone,
            'sender_id' => $senderId,
        ], $options));
    }

    /**
     * Verify a user-submitted OTP code (POST /verify/check).
     *
     * @return array<string, mixed>
     */
    public function checkVerification(string $requestId, string $code): array
    {
        return $this->request('POST', '/verify/check', [
            'request_id' => $requestId,
            'code' => $code,
        ]);
    }

    /**
     * Validate a Kenyan phone number and detect Safaricom/Airtel/Telkom network (POST /lookup).
     *
     * @return array<string, mixed>
     */
    public function lookup(string $phone, bool $hlr = false): array
    {
        $payload = ['phone' => $phone];
        if ($hlr) {
            $payload['hlr'] = true;
        }

        return $this->request('POST', '/lookup', $payload);
    }

    /**
     * Verify a KenyaSMS webhook HMAC-SHA256 signature header.
     */
    public static function verifyWebhookSignature(string $rawBody, string $signatureHeader, string $secret): bool
    {
        if ($signatureHeader === '' || $secret === '') {
            return false;
        }

        $provided = str_starts_with($signatureHeader, 'sha256=')
            ? substr($signatureHeader, 7)
            : $signatureHeader;

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, strtolower(trim($provided)));
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $payload = null): array
    {
        $url = $this->baseUrl.'/'.ltrim($path, '/');
        $headers = [
            'Authorization' => 'Bearer '.$this->apiKey,
            'Accept' => 'application/json',
            'User-Agent' => 'kenyasms-php/1.0.0',
        ];

        if ($this->sandbox) {
            $headers['X-Sandbox-Mode'] = 'true';
        }

        $encodedBody = null;
        if ($payload !== null) {
            try {
                $encodedBody = json_encode($payload, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new KenyaSmsException('Failed to encode JSON payload: '.$e->getMessage(), 0, 'JSON_ENCODE_ERROR');
            }
            $headers['Content-Type'] = 'application/json';
        }

        $response = $this->transport !== null
            ? ($this->transport)($method, $url, $headers, $encodedBody)
            : $this->curlRequest($method, $url, $headers, $encodedBody);

        $decoded = json_decode($response['body'], true);
        if (! is_array($decoded)) {
            throw new KenyaSmsException(
                'Invalid JSON response from KenyaSMS API.',
                $response['status'],
                'INVALID_RESPONSE',
            );
        }

        if ($response['status'] < 200 || $response['status'] >= 300 || ($decoded['success'] ?? true) === false) {
            $err = is_array($decoded['error'] ?? null) ? $decoded['error'] : [];
            throw new KenyaSmsException(
                (string) ($err['message'] ?? 'KenyaSMS API request failed.'),
                $response['status'],
                (string) ($err['code'] ?? 'API_ERROR'),
                is_array($err['details'] ?? null) ? $err['details'] : [],
            );
        }

        return is_array($decoded['data'] ?? null) ? $decoded['data'] : $decoded;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, body: string}
     */
    private function curlRequest(string $method, string $url, array $headers, ?string $body): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new KenyaSmsException('Failed to initialize cURL session.', 0, 'TRANSPORT_ERROR');
        }

        $headerLines = [];
        foreach ($headers as $k => $v) {
            $headerLines[] = "{$k}: {$v}";
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeoutSeconds),
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new KenyaSmsException('HTTP transport error: '.$err, 0, 'TRANSPORT_ERROR');
        }

        return ['status' => $status, 'body' => (string) $raw];
    }
}
