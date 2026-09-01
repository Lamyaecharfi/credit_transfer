<?php
require_once __DIR__ . '/../config/database.php';

class CommitteeAssignment
{
    /**
     * All committee <-> department assignments, joined with the
     * committee's name and department name, for the admin screen.
     */
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT cda.id, cda.user_id, cda.department_id,
                       u.first_name, u.last_name,
                       d.name AS department_name
                FROM committee_department_assignments cda
                JOIN users u ON cda.user_id = u.id
                JOIN departments d ON cda.department_id = d.id
                ORDER BY d.name, u.first_name';
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * All users with the 'committee' role, for the admin assignment form.
     */
    public static function getAllCommitteeUsers(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query("SELECT id, first_name, last_name FROM users WHERE role = 'committee' ORDER BY first_name")->fetchAll();
    }

    public static function create(int $userId, int $departmentId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO committee_department_assignments (user_id, department_id) VALUES (:user_id, :department_id)'
        );
        $stmt->execute(['user_id' => $userId, 'department_id' => $departmentId]);
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM committee_department_assignments WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * The department ids a given committee member is assigned to.
     */
    public static function getDepartmentIdsForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT department_id FROM committee_department_assignments WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Every programme id this committee member can see/validate:
     * programmes belonging to one of their assigned departments, PLUS
     * any programme with no department assigned yet (department_id IS
     * NULL) — kept visible to every committee member until an admin
     * explicitly organizes it under a department, so nothing silently
     * disappears from an existing committee's queue the moment this
     * feature is turned on.
     */
    public static function getAccessibleProgramIds(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id FROM programs
             WHERE department_id IS NULL
                OR department_id IN (
                    SELECT department_id FROM committee_department_assignments WHERE user_id = :user_id
                )'
        );
        $stmt->execute(['user_id' => $userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Whether this committee member can see/validate requests for one
     * specific programme (their assigned department's programmes, or
     * any programme with no department assigned yet).
     */
    public static function committeeHasAccessToProgram(int $userId, int $programId): bool
    {
        return in_array($programId, self::getAccessibleProgramIds($userId), true);
    }
        /**
     * Removes every department assignment for one user — used when
     * deleting a committee account, since this table has no FK
     * constraint on user_id (no ON DELETE CASCADE) and would otherwise
     * leave orphaned rows behind pointing at a deleted user.
     */
    public static function deleteByUser(int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM committee_department_assignments WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }
}
