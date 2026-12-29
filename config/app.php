<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'DocExpress',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) ($_ENV['APP_URL'] ?? 'http://localhost:8000'), '/'),
    'key' => $_ENV['APP_KEY'] ?? '',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
    'default_currency' => $_ENV['APP_DEFAULT_CURRENCY'] ?? 'XOF',
    'admin_emails' => array_values(array_filter(array_map(
        static fn (string $e): string => mb_strtolower(trim($e)),
        explode(',', (string) ($_ENV['ADMIN_EMAILS'] ?? ''))
    ))),
    'paths' => [
        'root' => dirname(__DIR__),
        'views' => dirname(__DIR__) . '/views',
        'templates' => dirname(__DIR__) . '/templates',
        'storage' => dirname(__DIR__) . '/storage',
    ],
];
