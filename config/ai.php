<?php

declare(strict_types=1);

return [
    'provider' => $_ENV['AI_PROVIDER'] ?? 'gemini',
    'model' => $_ENV['AI_MODEL'] ?? 'gemini-2.5-flash',
    'api_key' => $_ENV['AI_API_KEY'] ?? '',
    'timeout' => (int) ($_ENV['AI_TIMEOUT'] ?? 25),
];
