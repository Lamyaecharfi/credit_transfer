<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/TransferSubject.php';
require_once __DIR__ . '/Document.php';

class TransferRequest
{
    /**
     * Creates a new transfer request together with its subject list and
     * the uploaded documents (syllabus + transcript).
     */
    public static function create(array $data, array $subjects, string $syllabusPath, string $transcriptPath): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO transfer_requests
                (student_id, academic_year, source_institution_name, source_programme_name,
                 level_of_studies, year_completed, target_program_id, transfer_type,
                 status, subject_registration_status)
             VALUES
                (:student_id, :academic_year, :source_institution_name, :source_programme_name,
                 :level_of_studies, :year_completed, :target_program_id, :transfer_type,
                 \'in_progress\', \'pending\')'
        );
        $stmt->execute([
            'student_id' => $data['student_id'],
            'academic_year' => $data['academic_year'],
            'source_institution_name' => $data['source_institution_name'],
            'source_programme_name' => $data['source_programme_name'],
            'level_of_studies' => $data['level_of_studies'],
            'year_completed' => $data['year_completed'],
            'target_program_id' => $data['target_program_id'],
            'transfer_type' => $data['transfer_type'],
        ]);

        $requestId = (int) $pdo->lastInsertId();

        TransferSubject::createMany($requestId, $subjects);
        Document::create($requestId, 'syllabus', $syllabusPath);
        Document::create($requestId, 'transcript', $transcriptPath);

        return $requestId;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*,
                       s.student_number, s.nationality, s.ic_number,
                       u.first_name, u.last_name,
                       p.name AS target_program_name,
                       sb.first_name AS suggested_by_first_name, sb.last_name AS suggested_by_last_name,
                       vb.first_name AS validated_by_first_name, vb.last_name AS validated_by_last_name
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN users sb ON tr.suggested_by = sb.id
                LEFT JOIN users vb ON tr.validated_by = vb.id
                WHERE tr.id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * All requests submitted by a given student (student dashboard).
     */
    public static function getByStudent(int $studentId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*, p.name AS target_program_name
                FROM transfer_requests tr
                JOIN programs p ON tr.target_program_id = p.id
                WHERE tr.student_id = :student_id
                ORDER BY tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['student_id' => $studentId]);
        return $stmt->fetchAll();
    }

    /**
     * Committee overview: one row per target programme with the 3 counters.
     */
    public static function getProgrammeOverview(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT p.id AS program_id, p.name AS program_name,
                       COUNT(tr.id) AS registered_count,
                       SUM(tr.status = "done") AS status_done_count,
                       SUM(tr.subject_registration_status = "done") AS subject_registration_done_count
                FROM programs p
                LEFT JOIN transfer_requests tr ON tr.target_program_id = p.id
                GROUP BY p.id, p.name
                ORDER BY p.name';
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * All requests across the whole system, with a mapping-progress count
     * (how many subjects still need an equivalence vs total), for the
     * SME overview/history split.
     */
    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*, u.first_name, u.last_name, s.student_number, p.name AS target_program_name,
                       COUNT(ts.id) AS total_subjects,
                       SUM(ts.mapping_status != "pending") AS mapped_subjects
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                JOIN programs p ON tr.target_program_id = p.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                GROUP BY tr.id
                ORDER BY tr.submitted_at DESC';
        return $pdo->query($sql)->fetchAll();
    }

    /**
     * All requests for one target programme (committee drill-down list).
     */
    public static function getByProgram(int $programId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*, u.first_name, u.last_name, s.student_number,
                       vb.first_name AS validated_by_first_name, vb.last_name AS validated_by_last_name,
                       sb.first_name AS suggested_by_first_name, sb.last_name AS suggested_by_last_name,
                       COUNT(ts.id) AS total_subjects,
                       SUM(ts.mapping_status != "pending") AS mapped_subjects
                FROM transfer_requests tr
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                LEFT JOIN users vb ON tr.validated_by = vb.id
                LEFT JOIN users sb ON tr.suggested_by = sb.id
                LEFT JOIN transfer_subjects ts ON ts.request_id = tr.id
                WHERE tr.target_program_id = :program_id
                GROUP BY tr.id
                ORDER BY tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['program_id' => $programId]);
        return $stmt->fetchAll();
    }

    /**
     * Committee decision update: status, subject registration status,
     * suggested/validated by + dates, remarks.
     */
    public static function updateDecision(int $requestId, array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE transfer_requests SET
                status = :status,
                subject_registration_status = :subject_registration_status,
                suggested_by = :suggested_by,
                suggested_date = :suggested_date,
                validated_by = :validated_by,
                validated_date = :validated_date,
                remarks = :remarks
             WHERE id = :id'
        );
        $stmt->execute([
            'status' => $data['status'],
            'subject_registration_status' => $data['subject_registration_status'],
            'suggested_by' => $data['suggested_by'] ?: null,
            'suggested_date' => $data['suggested_date'] ?: null,
            'validated_by' => $data['validated_by'] ?: null,
            'validated_date' => $data['validated_date'] ?: null,
            'remarks' => $data['remarks'],
            'id' => $requestId,
        ]);
    }
}
