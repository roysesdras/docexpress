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
];
