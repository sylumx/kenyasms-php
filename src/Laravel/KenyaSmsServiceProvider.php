<?php

declare(strict_types=1);

namespace KenyaSms\Laravel;

use Illuminate\Support\ServiceProvider;
use KenyaSms\KenyaSmsClient;

class KenyaSmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(KenyaSmsClient::class, static function ($app): KenyaSmsClient {
            $config = $app['config']->get('services.kenyasms', []);

            return new KenyaSmsClient(
                apiKey: (string) ($config['key'] ?? env('KENYASMS_API_KEY', '')),
                baseUrl: (string) ($config['base_url'] ?? env('KENYASMS_BASE_URL', KenyaSmsClient::DEFAULT_BASE_URL)),
                sandbox: (bool) ($config['sandbox'] ?? env('KENYASMS_SANDBOX', false)),
            );
        });

        $this->app->alias(KenyaSmsClient::class, 'kenyasms');
    }
}
