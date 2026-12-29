<?php

declare(strict_types=1);

namespace App\Services\AI;

use RuntimeException;

final class GeminiProvider implements AiProviderInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $modelName = 'gemini-3.5-flash-lite',
        private readonly int $timeout = 25
    ) {
    }

    public function name(): string { return 'gemini'; }
    public function model(): string { return $this->modelName; }

    public function generate(string $systemPrompt, string $userPrompt): array
    {
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($this->modelName),
            rawurlencode($this->apiKey)
        );

        $body = json_encode([
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
            'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 1400],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $body,
        ]);

        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $code < 200 || $code >= 300) {
            throw new RuntimeException('Erreur API Gemini : ' . ($err ?: "HTTP {$code}"));
        }

        $json = json_decode($raw, true);
        $text = (string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
        if (trim($text) === '') {
            throw new RuntimeException('Réponse vide reçue depuis Gemini.');
        }

        return [
            'text' => trim($text),
            'prompt_tokens' => isset($json['usageMetadata']['promptTokenCount']) ? (int) $json['usageMetadata']['promptTokenCount'] : null,
            'completion_tokens' => isset($json['usageMetadata']['candidatesTokenCount']) ? (int) $json['usageMetadata']['candidatesTokenCount'] : null,
        ];
    }
}
