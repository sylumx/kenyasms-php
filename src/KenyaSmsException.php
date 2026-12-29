<?php

declare(strict_types=1);

namespace KenyaSms;

use RuntimeException;

class KenyaSmsException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly string $errorCode = 'API_ERROR',
        public readonly array $details = [],
    ) {
        parent::__construct($message, $statusCode);
    }
}
