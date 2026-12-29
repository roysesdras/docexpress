<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PlanRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        return $this->pdo->query('SELECT * FROM plans ORDER BY price_monthly ASC, id ASC')->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM plans WHERE code = :code LIMIT 1');
        $stmt->execute(['code' => strtolower(trim($code))]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }
}
