<?php
require_once __DIR__ . '/../config/database.php';

class TransferSubject
{
    /**
     * Bulk-inserts the subjects a student declares on the submission form.
     * $subjects is an array of ['subject_code','subject_name','grade','credit_hours']
     */
    public static function createMany(int $requestId, array $subjects): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO transfer_subjects (request_id, subject_code, subject_name, grade, credit_hours, syllabus_content)
             VALUES (:request_id, :subject_code, :subject_name, :grade, :credit_hours, :syllabus_content)'
        );

        foreach ($subjects as $subject) {
            $stmt->execute([
                'request_id' => $requestId,
                'subject_code' => $subject['subject_code'],
                'subject_name' => $subject['subject_name'],
                'grade' => $subject['grade'],
                'credit_hours' => $subject['credit_hours'],
                'syllabus_content' => $subject['syllabus_content'] ?? null,
            ]);
        }
    }

    /**
     * Returns all subject rows for a request, joined with the equivalent
     * UNITEN course (if the committee has already matched one).
     */
    public static function getByRequest(int $requestId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT ts.*,
                       c.course_code AS equivalent_course_code,
                       c.name AS equivalent_course_name,
                       c.credits AS equivalent_credit_hours,
                       mapper.first_name AS mapped_by_first_name,
                       mapper.last_name AS mapped_by_last_name
                FROM transfer_subjects ts
                LEFT JOIN courses c ON ts.equivalent_course_id = c.id
                LEFT JOIN users mapper ON ts.mapped_by = mapper.id
                WHERE ts.request_id = :request_id
                ORDER BY ts.id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->fetchAll();
    }

    /**
     * Direct edit by the committee (bypassing/overriding an SME suggestion).
     * Always marks the mapping as validated, since the committee is the
     * final authority.
     */
    public static function updateEquivalence(int $subjectId, ?int $equivalentCourseId, ?int $creditHoursTransferred, int $committeeUserId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET equivalent_course_id = :equivalent_course_id,
                 credit_hours_transferred = :credit_hours_transferred,
                 mapping_status = "validated",
                 confirmed_by = :confirmed_by,
                 confirmed_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'equivalent_course_id' => $equivalentCourseId,
            'credit_hours_transferred' => $creditHoursTransferred,
            'confirmed_by' => $committeeUserId,
            'id' => $subjectId,
        ]);
    }

    /**
     * Sum of approved credit hours for a request (used as "Total Credit Transferred").
     */
    public static function getTotalTransferred(int $requestId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(credit_hours_transferred), 0) AS total
             FROM transfer_subjects WHERE request_id = :request_id'
        );
        $stmt->execute(['request_id' => $requestId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * All subject rows across all requests that still need an equivalent
     * course proposed (status 'pending'), for the SME dashboard.
     */
    public static function getPendingForSme(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT ts.*, tr.id AS request_id, u.first_name, u.last_name, s.student_number
                FROM transfer_subjects ts
                JOIN transfer_requests tr ON ts.request_id = tr.id
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE ts.mapping_status = "pending"
                ORDER BY tr.submitted_at';
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * SME proposes an equivalence: sets the course + credit hours and
     * marks the row as "suggested", awaiting committee validation.
     */
    public static function suggestEquivalence(int $subjectId, int $equivalentCourseId, int $creditHoursTransferred, int $smeUserId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET equivalent_course_id = :equivalent_course_id,
                 credit_hours_transferred = :credit_hours_transferred,
                 mapping_status = "suggested",
                 mapped_by = :mapped_by,
                 mapped_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'equivalent_course_id' => $equivalentCourseId,
            'credit_hours_transferred' => $creditHoursTransferred,
            'mapped_by' => $smeUserId,
            'id' => $subjectId,
        ]);
    }

    /**
     * Committee confirms a mapping as final.
     */
    public static function confirmMapping(int $subjectId, int $committeeUserId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_subjects
             SET mapping_status = "validated", confirmed_by = :confirmed_by, confirmed_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['confirmed_by' => $committeeUserId, 'id' => $subjectId]);
    }
}
