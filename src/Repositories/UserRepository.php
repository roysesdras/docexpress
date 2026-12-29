<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdWithPlan(int $id): ?array
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT
                u.*,
                p.code AS plan_code,
                p.name AS plan_name,
                p.monthly_doc_limit,
                p.monthly_ai_limit,
                p.max_profiles,
                p.allow_word_export,
                p.allow_custom_templates,
                (SELECT COUNT(*) FROM business_profiles bp WHERE bp.user_id = u.id) AS profiles_count
            FROM users u
            INNER JOIN plans p ON p.id = u.plan_id
            WHERE u.id = :id
            LIMIT 1
        SQL);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        // Retour automatique en Gratuit si l'abonnement payant a expiré
        if ($row['plan_code'] !== 'free' && !empty($row['plan_expires_at'])) {
            $expiresTs = strtotime((string) $row['plan_expires_at']);
            if ($expiresTs !== false && $expiresTs < time()) {
                $this->downgradeToFree((int) $row['id']);
                $stmt->execute(['id' => $id]);
                $refreshed = $stmt->fetch();
                return $refreshed !== false ? $refreshed : $row;
            }
        }

        return $row;
    }

    public function create(string $fullName, string $email, ?string $phone, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO users (plan_id, full_name, email, phone, password_hash)
            VALUES (
                (SELECT id FROM plans WHERE code = 'free' LIMIT 1),
                :full_name,
                :email,
                :phone,
                :password_hash
            )
        SQL);
        $stmt->execute([
            'full_name' => trim($fullName),
            'email' => mb_strtolower(trim($email)),
            'phone' => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
            'password_hash' => $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function touchLastLogin(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }

    public function updateAccount(int $userId, string $fullName, ?string $phone): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id');
        $stmt->execute([
            'id' => $userId,
            'full_name' => trim($fullName),
            'phone' => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
        ]);
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $stmt->execute([
            'id' => $userId,
            'password_hash' => $passwordHash,
        ]);
    }

    public function markEmailVerified(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }

    public function activatePlan(int $userId, int $planId, string $billingCycle): string
    {
        $days = $billingCycle === 'yearly' ? 365 : 30;
        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE users
            SET plan_id = :plan_id,
                plan_expires_at = DATE_ADD(
                    IF(plan_id = :plan_id2 AND plan_expires_at IS NOT NULL AND plan_expires_at > NOW(), plan_expires_at, NOW()),
                    INTERVAL :days DAY
                )
            WHERE id = :id
        SQL);
        $stmt->bindValue('plan_id', $planId, PDO::PARAM_INT);
        $stmt->bindValue('plan_id2', $planId, PDO::PARAM_INT);
        $stmt->bindValue('days', $days, PDO::PARAM_INT);
        $stmt->bindValue('id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        $sel = $this->pdo->prepare('SELECT plan_expires_at FROM users WHERE id = :id LIMIT 1');
        $sel->execute(['id' => $userId]);
        return (string) $sel->fetchColumn();
    }

    public function downgradeToFree(int $userId): void
    {
        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE users
            SET plan_id = (SELECT id FROM plans WHERE code = 'free' LIMIT 1),
                plan_expires_at = NULL
            WHERE id = :id
        SQL);
        $stmt->execute(['id' => $userId]);
    }

    public function createAuthToken(int $userId, string $tokenHash, string $type, int $ttlSeconds): void
    {
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO auth_tokens (user_id, token_hash, token_type, expires_at)
            VALUES (:user_id, :token_hash, :token_type, DATE_ADD(NOW(), INTERVAL :ttl SECOND))
        SQL);
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('token_hash', $tokenHash, PDO::PARAM_STR);
        $stmt->bindValue('token_type', $type, PDO::PARAM_STR);
        $stmt->bindValue('ttl', $ttlSeconds, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findValidAuthToken(string $tokenHash, string $type): ?array
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT * FROM auth_tokens
            WHERE token_hash = :token_hash
              AND token_type = :token_type
              AND used_at IS NULL
              AND expires_at > NOW()
            LIMIT 1
        SQL);
        $stmt->execute([
            'token_hash' => $tokenHash,
            'token_type' => $type,
        ]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function markTokenUsed(int $tokenId): void
    {
        $stmt = $this->pdo->prepare('UPDATE auth_tokens SET used_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $tokenId]);
    }

    /**
     * @return array{profiles: int, documents: int, clients: int, monthly_docs: int, monthly_ai: int}
     */
    public function getDashboardStats(int $userId): array
    {
        $profiles = (int) $this->scalar('SELECT COUNT(*) FROM business_profiles WHERE user_id = :uid', $userId);
        $documents = (int) $this->scalar('SELECT COUNT(*) FROM documents WHERE user_id = :uid', $userId);
        $clients = (int) $this->scalar('SELECT COUNT(*) FROM clients WHERE user_id = :uid', $userId);
        $monthlyDocs = (int) $this->scalar(
            "SELECT COUNT(*) FROM usage_logs WHERE user_id = :uid AND action_type = 'doc_created' AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')",
            $userId
        );
        $monthlyAi = (int) $this->scalar(
            "SELECT COUNT(*) FROM usage_logs WHERE user_id = :uid AND action_type = 'ai_generate' AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')",
            $userId
        );

        return [
            'profiles' => $profiles,
            'documents' => $documents,
            'clients' => $clients,
            'monthly_docs' => $monthlyDocs,
            'monthly_ai' => $monthlyAi,
        ];
    }

    private function scalar(string $sql, int $userId): mixed
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchColumn();
    }
}
