<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UsageLogRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    public function log(int $userId, ?int $documentId, string $actionType): void
    {
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO usage_logs (user_id, document_id, action_type)
            VALUES (:user_id, :document_id, :action_type)
        SQL);
        $stmt->execute([
            'user_id' => $userId,
            'document_id' => $documentId,
            'action_type' => $actionType,
        ]);
    }

    public function countMonthly(int $userId, string $actionType): int
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT COUNT(*) FROM usage_logs
            WHERE user_id = :user_id
              AND action_type = :action_type
              AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')
        SQL);
        $stmt->execute([
            'user_id' => $userId,
            'action_type' => $actionType,
        ]);
        return (int) $stmt->fetchColumn();
    }
}
