<?php
require_once __DIR__ . '/../config/database.php';

class SmeAssignment
{
    /**
     * All assignments, joined with course and SME name (for the admin screen).
     */
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT sca.id, sca.course_id, sca.user_id,
                       c.course_code, c.name AS course_name,
                       u.first_name, u.last_name
                FROM sme_course_assignments sca
                JOIN courses c ON sca.course_id = c.id
                JOIN users u ON sca.user_id = u.id
                ORDER BY c.course_code, u.first_name';
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * The list of courses a given SME is responsible for.
     */
    public static function getCoursesForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        // Group by course_code/name because the same course can exist as
        // several separate rows (one per program), each with a different
        // id — we only want to display/offer it once.
        $stmt = $pdo->prepare(
            'SELECT MIN(c.id) AS id, c.course_code, c.name,
                    ANY_VALUE(c.credits) AS credits, ANY_VALUE(c.hours) AS hours,
                    ANY_VALUE(c.syllabus) AS syllabus
             FROM sme_course_assignments sca
             JOIN courses c ON sca.course_id = c.id
             WHERE sca.user_id = :user_id
             GROUP BY c.course_code, c.name
             ORDER BY c.course_code'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * The list of course ids a given SME is responsible for
     * (used to restrict their mapping dropdown).
     */
    public static function getCourseIdsForUser(int $userId): array
    {
        return array_map(fn($c) => (int) $c['id'], self::getCoursesForUser($userId));
    }

    public static function create(int $userId, int $courseId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO sme_course_assignments (user_id, course_id) VALUES (:user_id, :course_id)'
        );
        $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM sme_course_assignments WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * All users with the 'sme' role, for the admin assignment form.
     */
    public static function getAllSmeUsers(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query("SELECT id, first_name, last_name FROM users WHERE role = 'sme' ORDER BY first_name")->fetchAll();
    }
}
