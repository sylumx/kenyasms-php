<?php

declare(strict_types=1);

require_once __DIR__.'/../src/KenyaSmsException.php';
require_once __DIR__.'/../src/KenyaSmsClient.php';

use KenyaSms\KenyaSmsClient;
use KenyaSms\KenyaSmsException;

$captured = [];
$client = new KenyaSmsClient(
    apiKey: 'ks_live_test_token',
    sandbox: true,
    transport: static function (string $method, string $url, array $headers, ?string $body) use (&$captured): array {
        $captured[] = compact('method', 'url', 'headers', 'body');

        if (str_ends_with($url, '/sms/send')) {
            return [
                'status' => 201,
                'body' => json_encode([
                    'success' => true,
                    'data' => ['message_id' => 'msg-123', 'status' => 'queued', 'parts' => 1],
                ], JSON_THROW_ON_ERROR),
            ];
        }

        if (str_ends_with($url, '/verify/start')) {
            return [
                'status' => 201,
                'body' => json_encode([
                    'success' => true,
                    'data' => ['request_id' => 'req-456', 'status' => 'pending'],
                ], JSON_THROW_ON_ERROR),
            ];
        }

        return [
            'status' => 403,
            'body' => json_encode([
                'success' => false,
                'error' => ['code' => 'INSUFFICIENT_SCOPE', 'message' => 'Missing scope'],
            ], JSON_THROW_ON_ERROR),
        ];
    },
);

$res = $client->send('MYBRAND', '254712345678', 'Asante! Payment confirmed.', 'transactional', [
    'idempotency_key' => 'mpesa-QK84X92L',
]);
assert($res['message_id'] === 'msg-123');
assert($captured[0]['method'] === 'POST');
assert($captured[0]['url'] === 'https://kenyasms.com/api/v1/sms/send');
assert($captured[0]['headers']['Authorization'] === 'Bearer ks_live_test_token');
assert($captured[0]['headers']['X-Sandbox-Mode'] === 'true');

$otp = $client->startVerification('0722123456', 'VERIFY');
assert($otp['request_id'] === 'req-456');

$sig = 'sha256='.hash_hmac('sha256', '{"event":"delivered"}', 'top-secret');
assert(KenyaSmsClient::verifyWebhookSignature('{"event":"delivered"}', $sig, 'top-secret') === true);
assert(KenyaSmsClient::verifyWebhookSignature('{"event":"tampered"}', $sig, 'top-secret') === false);

$caught = false;
try {
    $client->lookup('254712345678');
} catch (KenyaSmsException $e) {
    $caught = ($e->statusCode === 403 && $e->errorCode === 'INSUFFICIENT_SCOPE');
}
assert($caught === true);

echo "PASS: all KenyaSMS PHP SDK assertions succeeded.\n";
