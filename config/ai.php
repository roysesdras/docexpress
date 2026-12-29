<?php

declare(strict_types=1);

return [
    'provider' => $_ENV['AI_PROVIDER'] ?? 'gemini',
    'model' => $_ENV['AI_MODEL'] ?? 'gemini-3.5-flash-lite',
    'api_key' => $_ENV['AI_API_KEY'] ?? '',
    'timeout' => (int) ($_ENV['AI_TIMEOUT'] ?? 25),
];
