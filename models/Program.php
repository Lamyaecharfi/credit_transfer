<?php
require_once __DIR__ . '/../config/database.php';

class Program
{
    public static function getAllWithInstitution(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT programs.*, institutions.name AS institution_name
                FROM programs
                JOIN institutions ON programs.institution_id = institutions.id
                ORDER BY institutions.name, programs.name';
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT programs.*, institutions.name AS institution_name
             FROM programs
             JOIN institutions ON programs.institution_id = institutions.id
             WHERE programs.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function create(int $institutionId, string $name, int $mqfLevel, int $creditsRequired): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO programs (institution_id, name, mqf_level, credits_required)
             VALUES (:institution_id, :name, :mqf_level, :credits_required)'
        );
        $stmt->execute([
            'institution_id' => $institutionId,
            'name' => $name,
            'mqf_level' => $mqfLevel,
            'credits_required' => $creditsRequired,
        ]);
        return (int) $pdo->lastInsertId();
    }
}
