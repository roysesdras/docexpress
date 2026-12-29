<?php

declare(strict_types=1);

namespace App\Services\Billing;

use RuntimeException;

final class FedaPayService
{
    public function isConfigured(): bool
    {
        return trim((string) config('billing.fedapay.secret_key', '')) !== '';
    }

    public function environment(): string
    {
        $env = strtolower((string) config('billing.fedapay.env', 'sandbox'));
        return $env === 'live' ? 'live' : 'sandbox';
    }

    private function apiBaseUrl(): string
    {
        return $this->environment() === 'live'
            ? 'https://api.fedapay.com/v1'
            : 'https://sandbox-api.fedapay.com/v1';
    }

    /**
     * Crée une transaction FedaPay et retourne son ID et son URL de paiement hébergée.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $plan
     * @return array{transaction_id: string, checkout_url: string}
     */
    public function createCheckout(
        array $user,
        array $plan,
        string $billingCycle,
        int $amountXof,
        string $callbackUrl,
        string $paymentUuid
    ): array {
        if (!$this->isConfigured()) {
            throw new RuntimeException('FedaPay n\'est pas encore configuré. Ajoutez votre clé secrète FEDAPAY_SECRET_KEY dans .env.');
        }

        $nameParts = preg_split('/\s+/', trim((string) ($user['full_name'] ?? 'Client DocExpress')), 2) ?: ['Client'];
        $firstName = $nameParts[0] ?: 'Client';
        $lastName = $nameParts[1] ?? $firstName;

        $cycleLabel = $billingCycle === 'yearly' ? 'annuel' : 'mensuel';
        $payload = [
            'description' => sprintf('DocExpress : offre %s (%s)', (string) $plan['name'], $cycleLabel),
            'amount' => $amountXof,
            'currency' => ['iso' => 'XOF'],
            'callback_url' => $callbackUrl,
            'custom_metadata' => [
                'payment_uuid' => $paymentUuid,
                'user_id' => (int) $user['id'],
                'plan_code' => (string) $plan['code'],
                'billing_cycle' => $billingCycle,
            ],
            'customer' => [
                'firstname' => $firstName,
                'lastname' => $lastName,
                'email' => (string) $user['email'],
            ],
        ];

        $txResp = $this->request('POST', '/transactions', $payload);
        $txData = $txResp['v1/transaction'] ?? $txResp['transaction'] ?? $txResp;
        $txId = (string) ($txData['id'] ?? '');
        if ($txId === '') {
            throw new RuntimeException('Impossible de créer la transaction FedaPay.');
        }

        $tokenResp = $this->request('POST', '/transactions/' . rawurlencode($txId) . '/token', []);
        $checkoutUrl = (string) ($tokenResp['url'] ?? '');
        if ($checkoutUrl === '') {
            throw new RuntimeException('Impossible de générer le lien de paiement FedaPay.');
        }

        return [
            'transaction_id' => $txId,
            'checkout_url' => $checkoutUrl,
        ];
    }

    /**
     * Interroge directement l'API FedaPay pour confirmer le statut réel d'une transaction.
     *
     * @return array<string, mixed>
     */
    public function fetchTransaction(string $transactionId): array
    {
        $resp = $this->request('GET', '/transactions/' . rawurlencode($transactionId));
        return $resp['v1/transaction'] ?? $resp['transaction'] ?? $resp;
    }

    /**
     * Vérifie la signature HMAC-SHA256 de l'en-tête X-FEDAPAY-SIGNATURE (format t=...,s=...).
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = trim((string) config('billing.fedapay.webhook_secret', ''));
        if ($secret === '') {
            // Si aucun webhook_secret n'est encore défini, on refuse en mode live mais on peut vérifier via API
            return $this->environment() !== 'live';
        }

        if ($signatureHeader === null || trim($signatureHeader) === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $timestamp = $v;
            } elseif ($k === 's' && $v !== '') {
                $signatures[] = $v;
            }
        }

        if ($timestamp === null || !ctype_digit($timestamp) || $signatures === []) {
            return false;
        }

        // Tolérance de 5 minutes contre les attaques par rejeu
        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $secretKey = trim((string) config('billing.fedapay.secret_key', ''));
        $url = $this->apiBaseUrl() . $path;

        $ch = curl_init($url);
        $headers = [
            'Authorization: Bearer ' . $secretKey,
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
        ];

        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $status < 200 || $status >= 300) {
            error_log("[FedaPayService] {$method} {$path} -> HTTP {$status} {$err} {$raw}");
            throw new RuntimeException('Erreur de communication avec FedaPay (HTTP ' . $status . ').');
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
