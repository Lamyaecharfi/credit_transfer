<?php
require_once __DIR__ . '/../config/database.php';

class SmeAssignment
{
    /**
     * All assignments, joined with course and SME name (for the admin
     * screen). Grouped by user + course_code + course_name, because the
     * same course can exist as several separate `courses` rows (one per
     * programme/variant) and/or the same (user_id, course_id) pair could
     * have been inserted more than once historically — either way, the
     * admin should see ONE row per SME/course pairing, not several. The
     * `ids` field carries every underlying sme_course_assignments.id
     * behind that row (comma-separated) so a single "Delete" removes all
     * of them together.
     */
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT GROUP_CONCAT(sca.id) AS ids, sca.user_id,
                       c.course_code, c.name AS course_name,
                       u.first_name, u.last_name
                FROM sme_course_assignments sca
                JOIN courses c ON sca.course_id = c.id
                JOIN users u ON sca.user_id = u.id
                GROUP BY sca.user_id, c.course_code, c.name, u.first_name, u.last_name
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

    /**
     * Same as getCoursesForUser(), but restricted to one specific
     * programme — used on a request's detail screen so the SME can only
     * pick from their courses that actually belong to THAT student's
     * target programme, not any of their courses across other
     * programmes they may also be assigned to.
     */
    public static function getCoursesForUserAndProgram(int $userId, int $programId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT MIN(c.id) AS id, c.course_code, c.name,
                    ANY_VALUE(c.credits) AS credits, ANY_VALUE(c.hours) AS hours,
                    ANY_VALUE(c.syllabus) AS syllabus
             FROM sme_course_assignments sca
             JOIN courses c ON sca.course_id = c.id
             WHERE sca.user_id = :user_id AND c.program_id = :program_id
             GROUP BY c.course_code, c.name
             ORDER BY c.course_code'
        );
        $stmt->execute(['user_id' => $userId, 'program_id' => $programId]);
        return $stmt->fetchAll();
    }

    /**
     * Reverse lookup: which SME user(s) are responsible for a given
     * course. Matches by course_code + name (not raw id) because the
     * same course can exist as several rows, one per programme.
     */
    public static function getSmeUserIdsForCourse(int $courseId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT DISTINCT sca.user_id
             FROM sme_course_assignments sca
             JOIN courses c ON sca.course_id = c.id
             WHERE c.course_code = (SELECT course_code FROM courses WHERE id = :course_id_a)
               AND c.name = (SELECT name FROM courses WHERE id = :course_id_b)'
        );
        $stmt->execute(['course_id_a' => $courseId, 'course_id_b' => $courseId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * All distinct SME user ids with at least one course assignment in
     * a given programme — the full roster expected to weigh in on a
     * request targeting that programme. Used by the "no equivalent
     * found" confirmation flow (see SmeNoMatchConfirmation) to know how
     * many confirmations are needed before the committee is notified.
     */
    public static function getDistinctSmeUserIdsForProgram(int $programId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT DISTINCT sca.user_id
             FROM sme_course_assignments sca
             JOIN courses c ON sca.course_id = c.id
             WHERE c.program_id = :program_id'
        );
        $stmt->execute(['program_id' => $programId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function create(int $userId, int $courseId): void
    {
        $pdo = Database::getConnection();

        // Defensive dedupe check — INSERT IGNORE alone only helps if the
        // table has a UNIQUE(user_id, course_id) constraint, which isn't
        // guaranteed here, so re-clicking "Assign" was creating literal
        // duplicate rows.
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM sme_course_assignments WHERE user_id = :user_id AND course_id = :course_id'
        );
        $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);
        if ((int) $stmt->fetchColumn() > 0) {
            return;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO sme_course_assignments (user_id, course_id) VALUES (:user_id, :course_id)'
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
     * Deletes several assignment rows at once — used by the admin screen
     * to remove every duplicate/underlying row behind one grouped
     * display row in a single click.
     */
    public static function deleteMany(array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (empty($ids)) {
            return;
        }
        $pdo = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM sme_course_assignments WHERE id IN ($placeholders)");
        $stmt->execute($ids);
    }

    /**
     * All users with the 'sme' role, for the admin assignment form.
     */
    public static function getAllSmeUsers(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query("SELECT id, first_name, last_name FROM users WHERE role = 'sme' ORDER BY first_name")->fetchAll();
    }
        /**
     * One row per DISTINCT course (by code+name) across the whole
     * catalog, for the "Assign a course to an SME" dropdown — a course
     * commonly exists as several separate `courses` rows (one per
     * programme/variant using it), and previously showed up once per
     * row, forcing the admin to pick the same course repeatedly to
     * cover every programme. The returned `id` is just one
     * representative row's id, used only to look the course back up by
     * code+name in createForCourseGroup() below — never inserted
     * directly on its own.
     */
    public static function getDistinctCourseOptions(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT MIN(c.id) AS id, c.course_code, c.name
                FROM courses c
                GROUP BY c.course_code, c.name
                ORDER BY c.course_code, c.name';
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * Assigns an SME to EVERY underlying `courses` row sharing the same
     * code+name as $representativeCourseId — i.e. every programme
     * variant of that course, not just the one the admin happened to
     * pick from the deduplicated dropdown. This is what lets the SME
     * see and map requests from ANY programme containing this course,
     * not only the specific programme tied to $representativeCourseId.
     * Uses the null-safe <=> operator for course_code since it can be
     * NULL — a plain "=" would never match two NULLs against each
     * other. Each individual insert still goes through create()'s
     * existing dedupe check, so calling this again later is safe.
     */
    public static function createForCourseGroup(int $userId, int $representativeCourseId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id FROM courses
             WHERE course_code <=> (SELECT course_code FROM courses WHERE id = :rep_id_a)
               AND name = (SELECT name FROM courses WHERE id = :rep_id_b)'
        );
        $stmt->execute(['rep_id_a' => $representativeCourseId, 'rep_id_b' => $representativeCourseId]);
        $courseIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($courseIds as $courseId) {
            self::create($userId, (int) $courseId);
        }
    }
}
