<?php
require_once __DIR__ . '/../config/database.php';

class Institution
{
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM institutions ORDER BY name');
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM institutions WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function create(string $name, string $country, string $accreditationStatus, ?string $mqaReference): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO institutions (name, country, mqa_accreditation_status, mqa_reference, last_verified_date)
             VALUES (:name, :country, :status, :reference, CURDATE())'
        );
        $stmt->execute([
            'name' => $name,
            'country' => $country,
            'status' => $accreditationStatus,
            'reference' => $mqaReference !== '' ? $mqaReference : null,
        ]);
        return (int) $pdo->lastInsertId();
    }
}
