<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Course.php';
require_once __DIR__ . '/SyllabusComparator.php';
require_once __DIR__ . '/Document.php';

class TransferRequest
{
    // 1 MQF credit = 40 notional learning hours
    private const HOURS_PER_CREDIT = 40;

    // Similarity score thresholds that decide the request's initial status
    private const THRESHOLD_PRE_APPROVED = 80;
    private const THRESHOLD_COMMITTEE_REVIEW = 60;

    /**
     * Converts the source course's hours into MQF credits, capped to what
     * the target course actually requires.
     */
    public static function calculateConvertedCredits(int $sourceHours, int $targetCredits): int
    {
        $equivalentCredits = (int) floor($sourceHours / self::HOURS_PER_CREDIT);
        return min($equivalentCredits, $targetCredits);
    }

    /**
     * Creates a new transfer request. The source course is described freely
     * by the student (external institution, not in our catalog). The grade
     * is not entered directly: it will be verified manually by an admin or
     * committee member from the uploaded transcript before final approval.
     *
     * Returns ['success' => bool, 'message' => string]
     */
    public static function create(
        int $studentId,
        string $sourceInstitutionName,
        string $sourceCourseName,
        string $sourceSyllabus,
        int $sourceHours,
        int $targetCourseId,
        string $transferType,
        string $transcriptFilePath,
        string $syllabusFilePath,
        array $detectedGrades = []
    ): array {
        $targetCourse = Course::findById($targetCourseId);

        if ($targetCourse === null) {
            return ['success' => false, 'message' => 'Selected target course could not be found.'];
        }

        $creditsConverted = self::calculateConvertedCredits($sourceHours, $targetCourse['credits']);

        $similarityScore = null;
        $aiNotes = null;
        $status = 'committee_review';
        $resultMessage = '';

        // Run the free, local syllabus comparison (cosine similarity)
        try {
            $comparison = SyllabusComparator::compare($sourceSyllabus, $targetCourse['syllabus'] ?? '');
            $similarityScore = $comparison['similarity_score'];
            $aiNotes = json_encode([
                'common_points' => $comparison['common_points'],
                'missing_points' => $comparison['missing_points'],
                'recommendation' => $comparison['recommendation'],
            ]);

            if ($similarityScore >= self::THRESHOLD_PRE_APPROVED) {
                $status = 'pre_approved';
                $resultMessage = "Request submitted (syllabus similarity: {$similarityScore}%). Pre-approved pending grade verification from your transcript.";
            } elseif ($similarityScore >= self::THRESHOLD_COMMITTEE_REVIEW) {
                $status = 'committee_review';
                $resultMessage = "Request submitted (syllabus similarity: {$similarityScore}%). Sent to the committee for review.";
            } else {
                $status = 'rejected';
                $resultMessage = "Request likely rejected: syllabi are too different (similarity: {$similarityScore}%). You may appeal.";
            }
        } catch (RuntimeException $e) {
            $status = 'under_review';
            $aiNotes = json_encode(['error' => 'Syllabus comparison unavailable: ' . $e->getMessage()]);
            $resultMessage = 'Request submitted. Syllabus comparison could not run, sent for manual review.';
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO transfer_requests
                (student_id, source_institution_name, source_course_name, source_syllabus,
                 source_hours, target_course_id, transfer_type, status, credits_converted,
                 similarity_score, ai_notes, detected_grades)
             VALUES
                (:student_id, :source_institution_name, :source_course_name, :source_syllabus,
                 :source_hours, :target_course_id, :transfer_type, :status, :credits_converted,
                 :similarity_score, :ai_notes, :detected_grades)'
        );
        $stmt->execute([
            'student_id' => $studentId,
            'source_institution_name' => $sourceInstitutionName,
            'source_course_name' => $sourceCourseName,
            'source_syllabus' => $sourceSyllabus,
            'source_hours' => $sourceHours,
            'target_course_id' => $targetCourseId,
            'transfer_type' => $transferType,
            'status' => $status,
            'credits_converted' => $creditsConverted,
            'similarity_score' => $similarityScore,
            'ai_notes' => $aiNotes,
            'detected_grades' => !empty($detectedGrades) ? json_encode($detectedGrades) : null,
        ]);

        $requestId = (int) $pdo->lastInsertId();
        Document::create($requestId, 'transcript', $transcriptFilePath);
        Document::create($requestId, 'syllabus', $syllabusFilePath);

        $gradeHint = !empty($detectedGrades)
            ? ' Detected grade candidates from your transcript: ' . implode(', ', $detectedGrades) . '.'
            : ' Your transcript could not be read automatically; a staff member will check it manually.';

        return ['success' => true, 'message' => $resultMessage . $gradeHint];
    }

    /**
     * Returns all requests made by a given student, with target course/institution names.
     */
    public static function getByStudent(int $studentId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT tr.*,
                       tc.name AS target_course_name,
                       ti.name AS target_institution_name
                FROM transfer_requests tr
                JOIN courses tc ON tr.target_course_id = tc.id
                JOIN programs tp ON tc.program_id = tp.id
                JOIN institutions ti ON tp.institution_id = ti.id
                WHERE tr.student_id = :student_id
                ORDER BY tr.submitted_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['student_id' => $studentId]);
        return $stmt->fetchAll();
    }
}
