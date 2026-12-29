<?php

declare(strict_types=1);

namespace KenyaSms\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use KenyaSms\KenyaSmsClient;

/**
 * @method static array send(string $senderId, string $recipient, string $message, string $messageType = 'transactional', array $options = [])
 * @method static array sendBulk(string $senderId, array $recipients, string $message, string $messageType = 'promotional', array $options = [])
 * @method static array sendPersonalized(string $senderId, string $template, array $recipients, string $messageType = 'transactional')
 * @method static array calculate(string $message, string $messageType = 'promotional', int $recipientCount = 1)
 * @method static array getStatus(string $messageId)
 * @method static array startVerification(string $phone, string $senderId, array $options = [])
 * @method static array checkVerification(string $requestId, string $code)
 * @method static array lookup(string $phone, bool $hlr = false)
 *
 * @see \KenyaSms\KenyaSmsClient
 */
class KenyaSms extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return KenyaSmsClient::class;
    }
}
