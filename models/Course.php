<?php
require_once __DIR__ . '/../config/database.php';

class Course
{
    /**
     * Returns all courses joined with their program and institution name,
     * used to populate the source/target dropdowns in the request form,
     * and to power the institution/program filters on the admin courses
     * screen. Includes program_id, program variant, and institution_id
     * as data for those filters, plus the syllabus text so the
     * "Syllabus: yes/missing" badge reflects the real column.
     */
        /**
     * program_name here is display-only (used for browsing/filtering
     * the admin courses list, never for editing the program itself),
     * so it's safe to strip "Honours" and append Local/International
     * directly in SQL — unlike Program::getAllWithInstitution()/
     * findById(), which must keep the raw name intact for the edit form.
     */
    public static function getAllWithDetails(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT courses.id, courses.course_code, courses.name, courses.credits, courses.hours,
                       courses.syllabus, courses.program_id,
                       CONCAT(
                           TRIM(REPLACE(REPLACE(programs.name, " Honours", ""), "Honours ", "")),
                           " — ",
                           CASE WHEN programs.variant = "international" THEN "International" ELSE "Local" END
                       ) AS program_name,
                       programs.variant AS program_variant,
                       institutions.id AS institution_id, institutions.name AS institution_name
                FROM courses
                JOIN programs ON courses.program_id = programs.id
                JOIN institutions ON programs.institution_id = institutions.id
                ORDER BY institutions.name, courses.name';
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Finds a single course by id (used for eligibility/credit calculations).
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Courses belonging to a specific programme — used by the committee
     * to propose a mapping restricted to the student's target programme,
     * instead of the entire course catalog.
     */
    public static function getByProgram(int $programId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM courses WHERE program_id = :program_id ORDER BY course_code');
        $stmt->execute(['program_id' => $programId]);
        return $stmt->fetchAll();
    }

    /**
     * $courseCode is optional to stay backward-compatible with existing
     * call sites, but should be passed whenever available — it wasn't
     * previously being saved at all, even from the manual "Add Course"
     * form.
     *
     * Idempotent: if a course with the same programme + code + name
     * already exists, its existing id is reused instead of inserting a
     * duplicate row. This is what makes re-running the PDF course-import
     * feature on the same programme safe, and what stops the manual
     * "Add Course" form from creating accidental duplicates too.
     */
    public static function create(int $programId, string $name, int $credits, int $hours, string $syllabus, ?string $courseCode = null): int
    {
        $pdo = Database::getConnection();
        $normalizedCode = $courseCode !== '' ? $courseCode : null;

        $stmt = $pdo->prepare(
            'SELECT id FROM courses WHERE program_id = :program_id AND name = :name AND course_code <=> :course_code'
        );
        $stmt->execute([
            'program_id' => $programId,
            'name' => $name,
            'course_code' => $normalizedCode,
        ]);
        $existingId = $stmt->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO courses (program_id, course_code, name, credits, hours, syllabus)
             VALUES (:program_id, :course_code, :name, :credits, :hours, :syllabus)'
        );
        $stmt->execute([
            'program_id' => $programId,
            'course_code' => $normalizedCode,
            'name' => $name,
            'credits' => $credits,
            'hours' => $hours,
            'syllabus' => $syllabus,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Bulk-inserts several courses at once for the same programme — used
     * by the "auto-extract courses from an uploaded syllabus PDF" admin
     * feature. $courses is an array of
     * ['course_code','name','credits','hours','syllabus']. Returns the
     * number of courses actually created (rows failing basic validation
     * are silently skipped rather than aborting the whole batch).
     */
    public static function createMany(int $programId, array $courses): int
    {
        $created = 0;
        foreach ($courses as $course) {
            $name = trim($course['name'] ?? '');
            $credits = (int) ($course['credits'] ?? 0);
            $hours = (int) ($course['hours'] ?? 0);
            $syllabus = trim($course['syllabus'] ?? '');
            $courseCode = trim($course['course_code'] ?? '');

            if ($name === '' || $credits <= 0 || $hours <= 0 || $syllabus === '') {
                continue;
            }

            self::create($programId, $name, $credits, $hours, $syllabus, $courseCode !== '' ? $courseCode : null);
            $created++;
        }
        return $created;
    }

    public static function updateSyllabus(int $courseId, string $syllabus): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE courses SET syllabus = :syllabus WHERE id = :id');
        $stmt->execute(['syllabus' => $syllabus, 'id' => $courseId]);
    }

    /**
     * Deletes a course, cascading to its own dependents:
     *  - Removes every SME <-> course assignment for it.
     *  - UNLINKS (never deletes) any transfer_subjects row that was
     *    matched to this course: that row holds real student-submitted
     *    data (their subject name/grade/credit hours from their own
     *    transcript), so we only clear the committee's mapping back to
     *    "pending" instead of destroying the student's submission.
     * Returns the number of transfer-subject mappings that were unlinked,
     * so the caller can show the admin what was affected.
     */
    public static function delete(int $id): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('DELETE FROM sme_course_assignments WHERE course_id = :id');
        $stmt->execute(['id' => $id]);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM transfer_subjects WHERE equivalent_course_id = :id');
        $stmt->execute(['id' => $id]);
        $unlinkedCount = (int) $stmt->fetchColumn();

        if ($unlinkedCount > 0) {
            $stmt = $pdo->prepare(
                'UPDATE transfer_subjects
                 SET equivalent_course_id = NULL,
                     credit_hours_transferred = NULL,
                     mapping_status = "pending",
                     first_committee_id = NULL,
                     first_committee_at = NULL,
                     second_committee_id = NULL,
                     second_committee_at = NULL,
                     confirmed_by = NULL,
                     confirmed_at = NULL
                 WHERE equivalent_course_id = :id'
            );
            $stmt->execute(['id' => $id]);
        }

        $stmt = $pdo->prepare('DELETE FROM courses WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $unlinkedCount;
    }
}
