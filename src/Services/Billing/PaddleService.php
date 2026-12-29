<?php

declare(strict_types=1);

namespace App\Services\Billing;

final class PaddleService
{
    public function environment(): string
    {
        return strtolower((string) config('billing.paddle.env', 'live')) === 'sandbox' ? 'sandbox' : 'live';
    }

    public function clientToken(): string
    {
        return trim((string) config('billing.paddle.client_token', ''));
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function priceIds(): array
    {
        $prices = config('billing.paddle.prices', []);
        return is_array($prices) ? $prices : [];
    }

    public function isConfigured(): bool
    {
        if (!((bool) config('billing.paddle.enabled', false))) {
            return false;
        }

        if ($this->clientToken() === '') {
            return false;
        }

        foreach ($this->priceIds() as $cycles) {
            foreach ($cycles as $priceId) {
                if (is_string($priceId) && trim($priceId) !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array{plan_code: string, billing_cycle: string}|null
     */
    public function resolvePlanFromPriceId(string $priceId): ?array
    {
        $target = trim($priceId);
        if ($target === '') {
            return null;
        }

        foreach ($this->priceIds() as $planCode => $cycles) {
            foreach ($cycles as $cycle => $id) {
                if ($id === $target) {
                    return ['plan_code' => (string) $planCode, 'billing_cycle' => (string) $cycle];
                }
            }
        }

        return null;
    }

    /**
     * Vérifie la signature officielle Paddle Billing v2 :
     * En-tête : Paddle-Signature: ts=1671552777;h1=eb4d0dc...
     * Payload signé : "{ts}:{rawBody}" en HMAC-SHA256 avec PADDLE_WEBHOOK_SECRET.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = trim((string) config('billing.paddle.webhook_secret', ''));
        if ($secret === '') {
            return $this->environment() !== 'live';
        }

        if ($signatureHeader === null || trim($signatureHeader) === '') {
            return false;
        }

        $ts = null;
        $hashes = [];
        foreach (explode(';', $signatureHeader) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 'ts') {
                $ts = $v;
            } elseif ($k === 'h1' && $v !== '') {
                $hashes[] = $v;
            }
        }

        if ($ts === null || !ctype_digit($ts) || $hashes === []) {
            return false;
        }

        if (abs(time() - (int) $ts) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $ts . ':' . $rawBody, $secret);
        foreach ($hashes as $h1) {
            if (hash_equals($expected, $h1)) {
                return true;
            }
        }

        return false;
    }
}
