<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class BusinessProfileRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT * FROM business_profiles
            WHERE user_id = :user_id
            ORDER BY is_default DESC, created_at DESC
        SQL);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT * FROM business_profiles
            WHERE id = :id AND user_id = :user_id
            LIMIT 1
        SQL);
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function ownsLogoFile(int $userId, string $filename): bool
    {
        $stmt = $this->pdo->prepare(<<<SQL
            SELECT 1 FROM business_profiles
            WHERE user_id = :user_id
              AND (logo_path = :filename OR signature_path = :filename2)
            LIMIT 1
        SQL);
        $stmt->execute([
            'user_id' => $userId,
            'filename' => $filename,
            'filename2' => $filename,
        ]);
        return $stmt->fetchColumn() !== false;
    }

    public function countByUser(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM business_profiles WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(int $userId, array $data): int
    {
        $isDefault = !empty($data['is_default']) ? 1 : 0;
        if ($isDefault === 1) {
            $this->clearDefault($userId);
        }

        $stmt = $this->pdo->prepare(<<<SQL
            INSERT INTO business_profiles (
                user_id, profile_type, profile_name, company_name, tagline, email, phone, website,
                address, city, country, tax_id, legal_notice,
                default_currency, default_tax_rate, primary_color,
                logo_path, signature_path, is_default
            ) VALUES (
                :user_id, :profile_type, :profile_name, :company_name, :tagline, :email, :phone, :website,
                :address, :city, :country, :tax_id, :legal_notice,
                :default_currency, :default_tax_rate, :primary_color,
                :logo_path, :signature_path, :is_default
            )
        SQL);

        $stmt->execute([
            'user_id' => $userId,
            'profile_type' => $data['profile_type'] ?? 'professional',
            'profile_name' => $data['profile_name'],
            'company_name' => $data['company_name'],
            'tagline' => $data['tagline'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'website' => $data['website'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'legal_notice' => $data['legal_notice'] ?? null,
            'default_currency' => $data['default_currency'] ?? 'XOF',
            'default_tax_rate' => $data['default_tax_rate'] ?? 0.00,
            'primary_color' => $data['primary_color'] ?? '#065F46',
            'logo_path' => $data['logo_path'] ?? null,
            'signature_path' => $data['signature_path'] ?? null,
            'is_default' => $isDefault,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, int $userId, array $data): void
    {
        $isDefault = !empty($data['is_default']) ? 1 : 0;
        if ($isDefault === 1) {
            $this->clearDefault($userId);
        }

        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE business_profiles SET
                profile_type = :profile_type,
                profile_name = :profile_name,
                company_name = :company_name,
                tagline = :tagline,
                email = :email,
                phone = :phone,
                website = :website,
                address = :address,
                city = :city,
                country = :country,
                tax_id = :tax_id,
                legal_notice = :legal_notice,
                default_currency = :default_currency,
                default_tax_rate = :default_tax_rate,
                primary_color = :primary_color,
                logo_path = :logo_path,
                signature_path = :signature_path,
                is_default = :is_default
            WHERE id = :id AND user_id = :user_id
        SQL);

        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'profile_type' => $data['profile_type'] ?? 'professional',
            'profile_name' => $data['profile_name'],
            'company_name' => $data['company_name'],
            'tagline' => $data['tagline'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'website' => $data['website'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'legal_notice' => $data['legal_notice'] ?? null,
            'default_currency' => $data['default_currency'] ?? 'XOF',
            'default_tax_rate' => $data['default_tax_rate'] ?? 0.00,
            'primary_color' => $data['primary_color'] ?? '#065F46',
            'logo_path' => $data['logo_path'] ?? null,
            'signature_path' => $data['signature_path'] ?? null,
            'is_default' => $isDefault,
        ]);
    }

    public function setDefault(int $id, int $userId): void
    {
        $this->clearDefault($userId);
        $stmt = $this->pdo->prepare('UPDATE business_profiles SET is_default = 1 WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM business_profiles WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    private function clearDefault(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE business_profiles SET is_default = 0 WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }
}
