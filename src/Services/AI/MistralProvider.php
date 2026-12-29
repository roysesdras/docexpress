<?php

declare(strict_types=1);

namespace App\Services\AI;

use RuntimeException;

final class MistralProvider implements AiProviderInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $modelName = 'mistral-small-latest',
        private readonly int $timeout = 25
    ) {
    }

    public function name(): string { return 'mistral'; }
    public function model(): string { return $this->modelName; }

    public function generate(string $systemPrompt, string $userPrompt): array
    {
        $body = json_encode([
            'model' => $this->modelName,
            'temperature' => 0.4,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init('https://api.mistral.ai/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => $body,
        ]);

        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $code < 200 || $code >= 300) {
            throw new RuntimeException('Erreur API Mistral : ' . ($err ?: "HTTP {$code}"));
        }

        $json = json_decode($raw, true);
        $text = (string) ($json['choices'][0]['message']['content'] ?? '');
        if (trim($text) === '') {
            throw new RuntimeException('Réponse vide reçue depuis Mistral.');
        }

        return [
            'text' => trim($text),
            'prompt_tokens' => isset($json['usage']['prompt_tokens']) ? (int) $json['usage']['prompt_tokens'] : null,
            'completion_tokens' => isset($json['usage']['completion_tokens']) ? (int) $json['usage']['completion_tokens'] : null,
        ];
    }
}
