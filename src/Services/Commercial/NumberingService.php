<?php

declare(strict_types=1);

namespace App\Services\Commercial;

use App\Core\Database;
use PDO;
use Throwable;

final class NumberingService
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * Génère le prochain numéro séquentiel de façon atomique (ex. FAC-2026-0001).
     */
    public function nextReference(int $userId, int $profileId, string $docType, string $prefix, ?int $year = null): string
    {
        $seqYear = $year ?? (int) date('Y');
        $ownTransaction = !$this->pdo->inTransaction();

        if ($ownTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $stmt = $this->pdo->prepare(<<<SQL
                SELECT id, last_number
                FROM document_sequences
                WHERE user_id = :user_id
                  AND business_profile_id = :profile_id
                  AND doc_type = :doc_type
                  AND seq_year = :seq_year
                FOR UPDATE
            SQL);
            $stmt->execute([
                'user_id' => $userId,
                'profile_id' => $profileId,
                'doc_type' => $docType,
                'seq_year' => $seqYear,
            ]);
            $row = $stmt->fetch();

            if ($row === false) {
                $next = 1;
                $insert = $this->pdo->prepare(<<<SQL
                    INSERT INTO document_sequences (user_id, business_profile_id, doc_type, seq_year, prefix, last_number)
                    VALUES (:user_id, :profile_id, :doc_type, :seq_year, :prefix, :last_number)
                SQL);
                $insert->execute([
                    'user_id' => $userId,
                    'profile_id' => $profileId,
                    'doc_type' => $docType,
                    'seq_year' => $seqYear,
                    'prefix' => $prefix,
                    'last_number' => $next,
                ]);
            } else {
                $next = ((int) $row['last_number']) + 1;
                $update = $this->pdo->prepare('UPDATE document_sequences SET last_number = :last_number WHERE id = :id');
                $update->execute([
                    'last_number' => $next,
                    'id' => (int) $row['id'],
                ]);
            }

            if ($ownTransaction) {
                $this->pdo->commit();
            }

            return sprintf('%s-%d-%04d', strtoupper($prefix), $seqYear, $next);
        } catch (Throwable $e) {
            if ($ownTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
