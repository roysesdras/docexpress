<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class DocumentRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllByUser(int $userId, ?string $type = null, ?string $status = null, string $search = ''): array
    {
        $where = ['d.user_id = :user_id'];
        $params = ['user_id' => $userId];

        if ($type !== null && $type !== '') {
            $where[] = 'd.doc_type = :doc_type';
            $params['doc_type'] = $type;
        }
        if ($status !== null && $status !== '') {
            $where[] = 'd.status = :status';
            $params['status'] = $status;
        }
        if (trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = '(d.title LIKE :q1 OR d.reference LIKE :q2 OR c.name LIKE :q3)';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $sql = sprintf(<<<SQL
            SELECT d.*, c.name AS client_name, bp.profile_name
            FROM documents d
            LEFT JOIN clients c ON c.id = d.client_id
            LEFT JOIN business_profiles bp ON bp.id = d.business_profile_id
            WHERE %s
            ORDER BY d.updated_at DESC
        SQL, implode(' AND ', $where));

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findRecentByUser(int $userId, int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT d.*, c.name AS client_name
            FROM documents d
            LEFT JOIN clients c ON c.id = d.client_id
            WHERE d.user_id = :user_id
            ORDER BY d.updated_at DESC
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
    public function findByUuidAndUser(string $uuid, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM documents WHERE uuid = :uuid AND user_id = :user_id LIMIT 1');
        $stmt->execute(['uuid' => $uuid, 'user_id' => $userId]);
        $doc = $stmt->fetch();
        if ($doc === false) {
            return null;
        }

        $itemsStmt = $this->pdo->prepare('SELECT * FROM document_items WHERE document_id = :doc_id ORDER BY position ASC, id ASC');
        $itemsStmt->execute(['doc_id' => (int) $doc['id']]);
        $doc['items'] = $itemsStmt->fetchAll();
        $decoded = json_decode((string) $doc['payload_json'], true);
        $doc['payload'] = is_array($decoded) ? $decoded : [];

        return $doc;
    }

    /**
     * @param array<string, mixed> $docData
     * @param list<array<string, mixed>> $items
     * @return array{id: int, uuid: string}
     */
    public function createWithItems(int $userId, array $docData, array $items): array
    {
        $uuid = $this->generateUuid();
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(<<<SQL
                INSERT INTO documents (
                    uuid, user_id, business_profile_id, client_id, parent_document_id,
                    doc_type, doc_level, reference, title, status, template_slug, currency,
                    subtotal_ht, discount_amount, tax_amount, total_ttc,
                    payload_json, ai_used, issued_at, due_at
                ) VALUES (
                    :uuid, :user_id, :business_profile_id, :client_id, :parent_document_id,
                    :doc_type, :doc_level, :reference, :title, :status, :template_slug, :currency,
                    :subtotal_ht, :discount_amount, :tax_amount, :total_ttc,
                    :payload_json, :ai_used, :issued_at, :due_at
                )
            SQL);

            $stmt->execute([
                'uuid' => $uuid,
                'user_id' => $userId,
                'business_profile_id' => $docData['business_profile_id'] ?? null,
                'client_id' => $docData['client_id'] ?? null,
                'parent_document_id' => $docData['parent_document_id'] ?? null,
                'doc_type' => $docData['doc_type'],
                'doc_level' => $docData['doc_level'] ?? 'structured',
                'reference' => $docData['reference'] ?? null,
                'title' => $docData['title'],
                'status' => $docData['status'] ?? 'draft',
                'template_slug' => $docData['template_slug'] ?? 'classic',
                'currency' => $docData['currency'] ?? 'XOF',
                'subtotal_ht' => $docData['subtotal_ht'] ?? '0.00',
                'discount_amount' => $docData['discount_amount'] ?? '0.00',
                'tax_amount' => $docData['tax_amount'] ?? '0.00',
                'total_ttc' => $docData['total_ttc'] ?? '0.00',
                'payload_json' => $docData['payload_json'],
                'ai_used' => (int) ($docData['ai_used'] ?? 0),
                'issued_at' => $docData['issued_at'] ?: null,
                'due_at' => $docData['due_at'] ?: null,
            ]);

            $docId = (int) $this->pdo->lastInsertId();
            $this->insertItems($docId, $items);

            $this->pdo->commit();
            return ['id' => $docId, 'uuid' => $uuid];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $docData
     * @param list<array<string, mixed>> $items
     */
    public function updateWithItems(int $docId, int $userId, array $docData, array $items): void
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(<<<SQL
                UPDATE documents SET
                    business_profile_id = :business_profile_id,
                    client_id = :client_id,
                    title = :title,
                    template_slug = :template_slug,
                    currency = :currency,
                    subtotal_ht = :subtotal_ht,
                    discount_amount = :discount_amount,
                    tax_amount = :tax_amount,
                    total_ttc = :total_ttc,
                    payload_json = :payload_json,
                    issued_at = :issued_at,
                    due_at = :due_at
                WHERE id = :id AND user_id = :user_id
            SQL);

            $stmt->execute([
                'id' => $docId,
                'user_id' => $userId,
                'business_profile_id' => $docData['business_profile_id'] ?? null,
                'client_id' => $docData['client_id'] ?? null,
                'title' => $docData['title'],
                'template_slug' => $docData['template_slug'] ?? 'classic',
                'currency' => $docData['currency'] ?? 'XOF',
                'subtotal_ht' => $docData['subtotal_ht'] ?? '0.00',
                'discount_amount' => $docData['discount_amount'] ?? '0.00',
                'tax_amount' => $docData['tax_amount'] ?? '0.00',
                'total_ttc' => $docData['total_ttc'] ?? '0.00',
                'payload_json' => $docData['payload_json'],
                'issued_at' => $docData['issued_at'] ?: null,
                'due_at' => $docData['due_at'] ?: null,
            ]);

            $del = $this->pdo->prepare('DELETE FROM document_items WHERE document_id = :doc_id');
            $del->execute(['doc_id' => $docId]);
            $this->insertItems($docId, $items);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function markFinalized(int $docId, int $userId, string $reference, string $payloadJson): void
    {
        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE documents
            SET status = 'finalized', reference = :reference, payload_json = :payload_json
            WHERE id = :id AND user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $docId,
            'user_id' => $userId,
            'reference' => $reference,
            'payload_json' => $payloadJson,
        ]);
    }

    public function delete(int $docId, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM documents WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $docId, 'user_id' => $userId]);
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function insertItems(int $docId, array $items): void
    {
        if ($items === []) {
            return;
        }

        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO document_items (
                document_id, position, name, description, quantity, unit,
                unit_price, discount_rate, tax_rate, line_total_ht, line_total_ttc
            ) VALUES (
                :document_id, :position, :name, :description, :quantity, :unit,
                :unit_price, :discount_rate, :tax_rate, :line_total_ht, :line_total_ttc
            )
        SQL);

        foreach ($items as $item) {
            $stmt->execute([
                'document_id' => $docId,
                'position' => (int) $item['position'],
                'name' => $item['name'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'unit' => $item['unit'],
                'unit_price' => $item['unit_price'],
                'discount_rate' => $item['discount_rate'],
                'tax_rate' => $item['tax_rate'],
                'line_total_ht' => $item['line_total_ht'],
                'line_total_ttc' => $item['line_total_ttc'],
            ]);
        }
    }

    private function generateUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
