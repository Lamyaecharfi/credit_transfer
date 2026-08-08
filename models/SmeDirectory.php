<?php
require_once __DIR__ . '/../config/database.php';

class SmeDirectory
{
    /**
     * Directory entries not yet linked to a login account —
     * these are the names an SME can "claim" when registering.
     */
    public static function getUnclaimed(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query('SELECT id, full_name FROM sme_directory WHERE user_id IS NULL ORDER BY full_name')->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM sme_directory WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Links a directory entry to a freshly created user account.
     * Only succeeds if the entry hasn't already been claimed by
     * someone else in the meantime (protects against a race).
     */
    public static function claim(int $directoryId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE sme_directory SET user_id = :user_id WHERE id = :id AND user_id IS NULL'
        );
        $stmt->execute(['user_id' => $userId, 'id' => $directoryId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Copies the directory entry's pre-assigned courses into the
     * live sme_course_assignments table for the newly created user.
     */
    public static function copyCoursesToAssignments(int $directoryId, int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO sme_course_assignments (user_id, course_id)
             SELECT :user_id, course_id FROM sme_directory_courses WHERE sme_directory_id = :directory_id'
        );
        $stmt->execute(['user_id' => $userId, 'directory_id' => $directoryId]);
    }
}
