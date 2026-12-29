<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ClientRepository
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
                SELECT c.*, bp.profile_name
                FROM clients c
                LEFT JOIN business_profiles bp ON bp.id = c.business_profile_id
                WHERE c.user_id = :user_id
                  AND (c.name LIKE :q1 OR c.contact_person LIKE :q2 OR c.email LIKE :q3 OR c.phone LIKE :q4)
                ORDER BY c.name ASC
            SQL);
            $stmt->execute([
                'user_id' => $userId,
                'q1' => $term,
                'q2' => $term,
                'q3' => $term,
                'q4' => $term,
            ]);
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo->prepare(<<<SQL
            SELECT c.*, bp.profile_name
            FROM clients c
            LEFT JOIN business_profiles bp ON bp.id = c.business_profile_id
            WHERE c.user_id = :user_id
            ORDER BY c.name ASC
        SQL);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM clients WHERE id = :id AND user_id = :user_id LIMIT 1');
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
            INSERT INTO clients (
                user_id, business_profile_id, name, contact_person, email, phone,
                address, city, country, tax_id, registration_number, notes
            ) VALUES (
                :user_id, :business_profile_id, :name, :contact_person, :email, :phone,
                :address, :city, :country, :tax_id, :registration_number, :notes
            )
        SQL);
        $stmt->execute([
            'user_id' => $userId,
            'business_profile_id' => $data['business_profile_id'] ?? null,
            'name' => $data['name'],
            'contact_person' => $data['contact_person'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'registration_number' => $data['registration_number'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, int $userId, array $data): void
    {
        $stmt = $this->pdo->prepare(<<<SQL
            UPDATE clients SET
                business_profile_id = :business_profile_id,
                name = :name,
                contact_person = :contact_person,
                email = :email,
                phone = :phone,
                address = :address,
                city = :city,
                country = :country,
                tax_id = :tax_id,
                registration_number = :registration_number,
                notes = :notes
            WHERE id = :id AND user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'business_profile_id' => $data['business_profile_id'] ?? null,
            'name' => $data['name'],
            'contact_person' => $data['contact_person'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'registration_number' => $data['registration_number'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM clients WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
}
