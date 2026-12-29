<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class SavedTemplateRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllByUser(int $userId, ?string $docType = null): array
    {
        if ($docType !== null && $docType !== '') {
            $stmt = $this->pdo->prepare(<<<SQL
                SELECT * FROM saved_templates
                WHERE user_id = :user_id AND doc_type = :doc_type
                ORDER BY updated_at DESC
            SQL);
            $stmt->execute(['user_id' => $userId, 'doc_type' => $docType]);
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo->prepare(<<<SQL
            SELECT * FROM saved_templates
            WHERE user_id = :user_id
            ORDER BY updated_at DESC
        SQL);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM saved_templates WHERE id = :id AND user_id = :user_id LIMIT 1');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $decoded = json_decode((string) $row['default_payload_json'], true);
        $row['default_payload'] = is_array($decoded) ? $decoded : [];
        return $row;
    }

    /**
     * @param array<string, mixed> $defaultPayload
     */
    public function create(int $userId, string $docType, string $name, array $defaultPayload): int
    {
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO saved_templates (user_id, doc_type, name, template_slug, default_payload_json)
            VALUES (:user_id, :doc_type, :name, 'classic', :payload)
        SQL);
        $stmt->execute([
            'user_id' => $userId,
            'doc_type' => $docType,
            'name' => mb_substr(trim($name), 0, 150),
            'payload' => (string) json_encode($defaultPayload, JSON_UNESCAPED_UNICODE),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM saved_templates WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
