<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CatalogItemRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllByUser(int $userId, string $search = ''): array
    {
        if (trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $stmt = $this->pdo->prepare(<<<SQL
                SELECT ci.*, bp.profile_name
                FROM catalog_items ci
                LEFT JOIN business_profiles bp ON bp.id = ci.business_profile_id
                WHERE ci.user_id = :user_id
                  AND (ci.name LIKE :q1 OR ci.description LIKE :q2)
                ORDER BY ci.name ASC
            SQL);
            $stmt->execute([
                'user_id' => $userId,
                'q1' => $term,
                'q2' => $term,
            ]);
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo->prepare(<<<SQL
            SELECT ci.*, bp.profile_name
            FROM catalog_items ci
            LEFT JOIN business_profiles bp ON bp.id = ci.business_profile_id
            WHERE ci.user_id = :user_id
            ORDER BY ci.name ASC
        SQL);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM catalog_items WHERE id = :id AND user_id = :user_id LIMIT 1');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO catalog_items (
                user_id, business_profile_id, name, description, unit, unit_price, tax_rate
            ) VALUES (
                :user_id, :business_profile_id, :name, :description, :unit, :unit_price, :tax_rate
            )
        SQL);
        $stmt->execute([
            'user_id' => $userId,
            'business_profile_id' => $data['business_profile_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'unit' => $data['unit'] ?? 'unité',
            'unit_price' => $data['unit_price'] ?? 0.00,
            'tax_rate' => $data['tax_rate'] ?? 0.00,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, int $userId, array $data): void
    {
        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE catalog_items SET
                business_profile_id = :business_profile_id,
                name = :name,
                description = :description,
                unit = :unit,
                unit_price = :unit_price,
                tax_rate = :tax_rate
            WHERE id = :id AND user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'business_profile_id' => $data['business_profile_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'unit' => $data['unit'] ?? 'unité',
            'unit_price' => $data['unit_price'] ?? 0.00,
            'tax_rate' => $data['tax_rate'] ?? 0.00,
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM catalog_items WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
