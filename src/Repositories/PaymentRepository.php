<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PaymentRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllByUser(int $userId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT pay.*, p.name AS plan_name, p.code AS plan_code
            FROM payments pay
            INNER JOIN plans p ON p.id = pay.plan_id
            WHERE pay.user_id = :user_id
            ORDER BY pay.created_at DESC
            LIMIT :lim
        SQL);
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByProviderTransactionId(string $txId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE provider_transaction_id = :tx_id LIMIT 1');
        $stmt->execute(['tx_id' => $txId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUuid(string $uuid): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE uuid = :uuid LIMIT 1');
        $stmt->execute(['uuid' => $uuid]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * @return array{id: int, uuid: string}
     */
    public function createPending(int $userId, int $planId, string $billingCycle, float $amount, string $currency = 'XOF'): array
    {
        $uuid = $this->generateUuid();
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO payments (uuid, user_id, plan_id, provider, billing_cycle, amount, currency, status)
            VALUES (:uuid, :user_id, :plan_id, 'fedapay', :billing_cycle, :amount, :currency, 'pending')
        SQL);
        $stmt->execute([
            'uuid' => $uuid,
            'user_id' => $userId,
            'plan_id' => $planId,
            'billing_cycle' => $billingCycle,
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => strtoupper($currency),
        ]);

        return ['id' => (int) $this->pdo->lastInsertId(), 'uuid' => $uuid];
    }

    public function attachProviderTransaction(int $paymentId, string $providerTxId, string $checkoutUrl): void
    {
        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE payments
            SET provider_transaction_id = :tx_id, checkout_url = :url
            WHERE id = :id
        SQL);
        $stmt->execute([
            'id' => $paymentId,
            'tx_id' => $providerTxId,
            'url' => $checkoutUrl,
        ]);
    }

    /**
     * Marque un paiement comme approuvé de façon idempotente.
     * Retourne true uniquement si la transition pending -> approved vient d'avoir lieu.
     */
    public function markApprovedIdempotent(int $paymentId, string $rawPayloadJson): bool
    {
        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE payments
            SET status = 'approved', paid_at = NOW(), raw_payload_json = :raw
            WHERE id = :id AND status <> 'approved'
        SQL);
        $stmt->execute([
            'id' => $paymentId,
            'raw' => $rawPayloadJson,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function markStatus(int $paymentId, string $status, string $rawPayloadJson): void
    {
        $allowed = ['pending', 'approved', 'declined', 'canceled', 'refunded'];
        if (!in_array($status, $allowed, true)) {
            $status = 'declined';
        }

        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE payments
            SET status = :status, raw_payload_json = :raw
            WHERE id = :id AND status <> 'approved'
        SQL);
        $stmt->execute([
            'id' => $paymentId,
            'status' => $status,
            'raw' => $rawPayloadJson,
        ]);
    }

    /**
     * Enregistre un paiement approuvé issu d'un webhook (ex. Paddle) de façon idempotente.
     * Retourne true uniquement lors de la première validation (évite tout double crédit).
     */
    public function upsertApprovedFromWebhook(
        int $userId,
        int $planId,
        string $provider,
        string $providerTxId,
        string $billingCycle,
        float $amount,
        string $currency,
        string $rawPayloadJson
    ): bool {
        $existing = $this->findByProviderTransactionId($providerTxId);
        if ($existing !== null) {
            return $this->markApprovedIdempotent((int) $existing['id'], $rawPayloadJson);
        }

        $uuid = $this->generateUuid();
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO payments (
                uuid, user_id, plan_id, provider, provider_transaction_id,
                billing_cycle, amount, currency, status, paid_at, raw_payload_json
            ) VALUES (
                :uuid, :user_id, :plan_id, :provider, :tx_id,
                :billing_cycle, :amount, :currency, 'approved', NOW(), :raw
            )
        SQL);
        $stmt->execute([
            'uuid' => $uuid,
            'user_id' => $userId,
            'plan_id' => $planId,
            'provider' => $provider,
            'tx_id' => $providerTxId,
            'billing_cycle' => $billingCycle,
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => strtoupper($currency),
            'raw' => $rawPayloadJson,
        ]);

        return true;
    }

    private function generateUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
