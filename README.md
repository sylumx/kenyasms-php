# KenyaSMS PHP & Laravel SDK (`webzillacreators/kenyasms-php`)

Official zero-dependency PHP 8.1+ and Laravel SDK for **[KenyaSMS](https://kenyasms.com)** — send [Bulk SMS in Kenya](https://kenyasms.com/channels/bulk-sms), [24/7 OTP verification codes](https://kenyasms.com/channels/otp), automated M-Pesa payment confirmations, and Kenyan phone number lookups across **Safaricom**, **Airtel Kenya**, and **Telkom Kenya**.

- **REST API Docs:** [https://kenyasms.com/api-documentation](https://kenyasms.com/api-documentation)
- **OpenAPI 3.1 Spec:** [https://kenyasms.com/openapi.yaml](https://kenyasms.com/openapi.yaml)
- **Pricing Model:** [https://kenyasms.com/pricing](https://kenyasms.com/pricing) (zero setup fees, M-Pesa top-ups from KES 1,000, non-expiring credits, automatic KRA eTIMS invoicing)
- **Free SMS Character Counter (with Kenya CAK `STOP*456#` toggle):** [https://kenyasms.com/tools/sms-character-counter](https://kenyasms.com/tools/sms-character-counter)

## Installation

```bash
composer require webzillacreators/kenyasms-php
```

Laravel 10/11/12/13 auto-discovers `KenyaSmsServiceProvider` and the `KenyaSms` facade. Add to `config/services.php`:

```php
'kenyasms' => [
    'key' => env('KENYASMS_API_KEY'),
    'sandbox' => env('KENYASMS_SANDBOX', false),
],
```

## Quickstart (Plain PHP)

```php
<?php

use KenyaSms\KenyaSmsClient;

$client = new KenyaSmsClient(
    apiKey: getenv('KENYASMS_API_KEY'),
    sandbox: false, // set true to send X-Sandbox-Mode: true without spending credit
);

// Single transactional SMS (runs 24/7 outside CAK quiet hours)
$receipt = $client->send(
    senderId: 'MYBRAND',
    recipient: '254712345678',
    message: 'Asante! M-Pesa payment of KES 2,500 received (Ref QK84X92L).',
    messageType: 'transactional',
    options: ['idempotency_key' => 'mpesa-QK84X92L'],
);
```

## Send Bulk SMS & Personalized Mail Merge

```php
// Up to 100,000 recipients per request
$campaign = $client->sendBulk(
    senderId: 'MYBRAND',
    recipients: ['254712345678', '254722000111', '254733000222'],
    message: 'Term 2 opening reminder: classes begin Monday at 8:00 AM.',
    messageType: 'promotional',
);

// Personalized mail-merge (up to 10,000 recipients)
$merged = $client->sendPersonalized(
    senderId: 'MYBRAND',
    template: 'Hi {{name}}, your rent balance for Unit {{unit}} is KES {{balance}}.',
    recipients: [
        ['phone' => '254712345678', 'variables' => ['name' => 'Amina', 'unit' => 'B12', 'balance' => '25,000']],
    ],
    messageType: 'transactional',
);
```

## Managed 24/7 OTP / 2FA Verification

```php
$started = $client->startVerification(phone: '0722123456', senderId: 'VERIFY');
$result = $client->checkVerification($started['request_id'], $userSubmittedCode);
```

## Verify Outbound Delivery-Report Webhooks

```php
$valid = KenyaSmsClient::verifyWebhookSignature(
    rawBody: file_get_contents('php://input'),
    signatureHeader: $_SERVER['HTTP_X_KENYASMS_SIGNATURE'] ?? '',
    secret: getenv('KENYASMS_WEBHOOK_SECRET'),
);
```

## Running Tests

```bash
php -d zend.assertions=1 tests/ClientTest.php
```

## License

Apache-2.0 — maintained by [Webzilla Creators](https://kenyasms.com/about) in Nairobi, Kenya.
