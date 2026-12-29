<?php

declare(strict_types=1);

namespace App\Services\Quota;

use App\Core\Database;
use App\Documents\DocumentTypeInterface;
use App\Repositories\UsageLogRepository;
use PDO;

final class QuotaService
{
    private PDO $pdo;

    public function __construct(
        private readonly UsageLogRepository $usage = new UsageLogRepository()
    ) {
        $this->pdo = Database::connection();
    }

    /**
     * @param array<string, mixed> $user
     */
    public function canAccessDocumentType(array $user, DocumentTypeInterface $docType): bool
    {
        if ($docType->category() === 'commercial') {
            return true;
        }
        return ($user['plan_code'] ?? 'free') !== 'free';
    }

    /**
     * @param array<string, mixed> $user
     */
    public function canExportWord(array $user): bool
    {
        return (int) ($user['allow_word_export'] ?? 0) === 1;
    }

    /**
     * @param array<string, mixed> $user
     */
    public function canCreateDocument(array $user): bool
    {
        $limit = $user['monthly_doc_limit'] ?? null;
        if ($limit === null) {
            return true;
        }
        return $this->usage->countMonthly((int) $user['id'], 'doc_created') < (int) $limit;
    }

    /**
     * @param array<string, mixed> $user
     */
    public function canUseAi(array $user): bool
    {
        $limit = $user['monthly_ai_limit'] ?? null;
        if ($limit === null) {
            return true;
        }
        return $this->usage->countMonthly((int) $user['id'], 'ai_generate') < (int) $limit;
    }

    public function logAiUsage(
        int $userId,
        ?int $documentId,
        string $provider,
        string $model,
        ?int $promptTokens = null,
        ?int $completionTokens = null
    ): void {
        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO usage_logs (user_id, document_id, action_type, ai_provider, ai_model, prompt_tokens, completion_tokens)
            VALUES (:user_id, :document_id, 'ai_generate', :provider, :model, :prompt_tokens, :completion_tokens)
        SQL);
        $stmt->execute([
            'user_id' => $userId,
            'document_id' => $documentId,
            'provider' => $provider,
            'model' => $model,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
        ]);
    }
}
