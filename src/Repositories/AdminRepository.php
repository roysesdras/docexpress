<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AdminRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return array<string, int|float>
     */
    public function getOverviewStats(): array
    {
        $totalUsers = (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $paidUsers = (int) $this->pdo->query(<<<SQL
            SELECT COUNT(*) FROM users u
            INNER JOIN plans p ON p.id = u.plan_id
            WHERE p.code <> 'free'
        SQL)->fetchColumn();
        $totalDocs = (int) $this->pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
        $totalAiCalls = (int) $this->pdo->query("SELECT COUNT(*) FROM usage_logs WHERE action_type = 'ai_generate'")->fetchColumn();
        $totalTokens = (int) $this->pdo->query("SELECT COALESCE(SUM(COALESCE(prompt_tokens,0) + COALESCE(completion_tokens,0)), 0) FROM usage_logs WHERE action_type = 'ai_generate'")->fetchColumn();
        $revenueXof = (float) $this->pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'approved' AND currency = 'XOF'")->fetchColumn();
        $approvedPayments = (int) $this->pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'approved'")->fetchColumn();

        return [
            'total_users' => $totalUsers,
            'paid_users' => $paidUsers,
            'total_docs' => $totalDocs,
            'total_ai_calls' => $totalAiCalls,
            'total_tokens' => $totalTokens,
            'revenue_xof' => $revenueXof,
            'approved_payments' => $approvedPayments,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUsers(string $search = '', int $limit = 100): array
    {
        $where = '';
        $params = [];
        if (trim($search) !== '') {
            $where = 'WHERE u.full_name LIKE :q1 OR u.email LIKE :q2';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
        }

        $sql = <<<SQL
            SELECT
                u.id, u.full_name, u.email, u.phone, u.is_active,
                u.email_verified_at, u.plan_expires_at, u.last_login_at, u.created_at,
                p.code AS plan_code, p.name AS plan_name,
                (SELECT COUNT(*) FROM documents d WHERE d.user_id = u.id) AS docs_count,
                (SELECT COUNT(*) FROM business_profiles bp WHERE bp.user_id = u.id) AS profiles_count
            FROM users u
            INNER JOIN plans p ON p.id = u.plan_id
            {$where}
            ORDER BY u.created_at DESC
            LIMIT {$limit}
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRecentPayments(int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT
                pay.*,
                u.full_name AS user_name,
                u.email AS user_email,
                p.name AS plan_name
            FROM payments pay
            INNER JOIN users u ON u.id = pay.user_id
            INNER JOIN plans p ON p.id = pay.plan_id
            ORDER BY pay.created_at DESC
            LIMIT :lim
        SQL);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function setUserPlan(int $userId, int $planId, ?int $days): void
    {
        if ($days === null || $days <= 0) {
            $stmt = $this->pdo->prepare('UPDATE users SET plan_id = :plan_id, plan_expires_at = NULL WHERE id = :id');
            $stmt->execute(['plan_id' => $planId, 'id' => $userId]);
            return;
        }

        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE users
            SET plan_id = :plan_id,
                plan_expires_at = DATE_ADD(NOW(), INTERVAL :days DAY)
            WHERE id = :id
        SQL);
        $stmt->bindValue('plan_id', $planId, PDO::PARAM_INT);
        $stmt->bindValue('days', $days, PDO::PARAM_INT);
        $stmt->bindValue('id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function toggleUserActive(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }
}
