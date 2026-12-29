<?php

declare(strict_types=1);

return [
    'fedapay' => [
        'env' => strtolower((string) ($_ENV['FEDAPAY_ENV'] ?? 'sandbox')),
        'public_key' => trim((string) ($_ENV['FEDAPAY_PUBLIC_KEY'] ?? '')),
        'secret_key' => trim((string) ($_ENV['FEDAPAY_SECRET_KEY'] ?? '')),
        'webhook_secret' => trim((string) ($_ENV['FEDAPAY_WEBHOOK_SECRET'] ?? '')),
        'currency' => 'XOF',
    ],
    'paddle' => [
        'enabled' => filter_var($_ENV['PADDLE_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'env' => strtolower((string) ($_ENV['PADDLE_ENV'] ?? 'live')),
        'client_token' => trim((string) ($_ENV['PADDLE_CLIENT_TOKEN'] ?? '')),
        'api_key' => trim((string) ($_ENV['PADDLE_API_KEY'] ?? '')),
        'webhook_secret' => trim((string) ($_ENV['PADDLE_WEBHOOK_SECRET'] ?? '')),
        'prices' => [
            'pro' => [
                'monthly' => trim((string) ($_ENV['PADDLE_PRICE_PRO_MONTHLY'] ?? '')),
                'yearly' => trim((string) ($_ENV['PADDLE_PRICE_PRO_YEARLY'] ?? '')),
            ],
            'business' => [
                'monthly' => trim((string) ($_ENV['PADDLE_PRICE_BUSINESS_MONTHLY'] ?? '')),
                'yearly' => trim((string) ($_ENV['PADDLE_PRICE_BUSINESS_YEARLY'] ?? '')),
            ],
        ],
    ],
];
