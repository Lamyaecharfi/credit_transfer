<?php
require_once __DIR__ . '/../config/database.php';

class Department
{
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM departments WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function create(string $name): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO departments (name) VALUES (:name)');
        $stmt->execute(['name' => $name]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Every programme, tagged with its department name if it has one
     * ("Unassigned" otherwise) — used by the admin screen to assign
     * programmes to departments without needing to touch Program.php's
     * existing create/update/delete logic at all.
     */
    public static function getAllProgramsWithDepartment(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT p.id, p.name, p.variant, p.department_id,
                       d.name AS department_name,
                       i.name AS institution_name
                FROM programs p
                JOIN institutions i ON p.institution_id = i.id
                LEFT JOIN departments d ON p.department_id = d.id
                ORDER BY i.name, p.name';
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * Assigns (or reassigns) one programme to a department. Uses a raw
     * UPDATE directly on `programs` rather than going through
     * Program.php, so this feature doesn't duplicate/risk that model's
     * existing create/update/delete logic.
     */
    public static function assignProgram(int $departmentId, int $programId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE programs SET department_id = :department_id WHERE id = :program_id');
        $stmt->execute(['department_id' => $departmentId, 'program_id' => $programId]);
    }

    /**
     * Removes a programme from its department (back to "Unassigned",
     * visible to every committee member again until reassigned).
     */
    public static function unassignProgram(int $programId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE programs SET department_id = NULL WHERE id = :program_id');
        $stmt->execute(['program_id' => $programId]);
    }
}
