<?php

declare(strict_types=1);

namespace App\Services\AI;

interface AiProviderInterface
{
    public function name(): string;

    public function model(): string;

    /**
     * @return array{text: string, prompt_tokens: ?int, completion_tokens: ?int}
     */
    public function generate(string $systemPrompt, string $userPrompt): array;
}
