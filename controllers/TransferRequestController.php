<?php
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/GradeExtractor.php';

class TransferRequestController
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
    private const MAX_FILE_SIZE_BYTES = 5 * 1024 * 1024; // 5 MB

    /**
     * Shows the transfer request submission form (student only)
     */
    public function showForm(): void
    {
        requireRole('student');

        $student = Student::getByUserId(currentUser()['id']);
        $courses = Course::getAllWithDetails();
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sourceInstitutionName = trim($_POST['source_institution_name'] ?? '');
            $sourceCourseName = trim($_POST['source_course_name'] ?? '');
            $sourceHours = (int) ($_POST['source_hours'] ?? 0);
            $targetCourseId = (int) ($_POST['target_course_id'] ?? 0);
            $transferType = $_POST['transfer_type'] ?? '';

            if ($sourceInstitutionName === '' || $sourceCourseName === ''
                || $sourceHours <= 0 || $targetCourseId <= 0 || $transferType === '') {
                $message = ['type' => 'error', 'text' => 'Please fill in all fields.'];
            } elseif (empty($_FILES['transcript']['name'])) {
                $message = ['type' => 'error', 'text' => 'Please upload your transcript (grade proof).'];
            } elseif (empty($_FILES['syllabus_file']['name'])) {
                $message = ['type' => 'error', 'text' => 'Please upload your course syllabus.'];
            } else {
                $transcriptUpload = $this->handleFileUpload($_FILES['transcript'], 'transcripts');
                $syllabusUpload = $this->handleFileUpload($_FILES['syllabus_file'], 'syllabi');

                if (!$transcriptUpload['success']) {
                    $message = ['type' => 'error', 'text' => $transcriptUpload['message']];
                } elseif (!$syllabusUpload['success']) {
                    $message = ['type' => 'error', 'text' => $syllabusUpload['message']];
                } else {
                    $transcriptText = GradeExtractor::extractText($transcriptUpload['absolute_path']);
                    $detectedGrades = GradeExtractor::extractGradeCandidates($transcriptText);

                    $sourceSyllabusText = GradeExtractor::extractText($syllabusUpload['absolute_path']);

                    $result = TransferRequest::create(
                        $student['id'],
                        $sourceInstitutionName,
                        $sourceCourseName,
                        $sourceSyllabusText,
                        $sourceHours,
                        $targetCourseId,
                        $transferType,
                        $transcriptUpload['path'],
                        $syllabusUpload['path'],
                        $detectedGrades
                    );

                    if ($result['success']) {
                        header('Location: index.php?action=my-requests&submitted=1');
                        exit;
                    }
                    $message = ['type' => 'error', 'text' => $result['message']];
                }
            }
        }

        require __DIR__ . '/../views/transfer/request_form.php';
    }

    /**
     * Shows the list of requests submitted by the logged-in student
     */
    public function myRequests(): void
    {
        requireRole('student');

        $student = Student::getByUserId(currentUser()['id']);
        $requests = TransferRequest::getByStudent($student['id']);

        require __DIR__ . '/../views/transfer/my_requests.php';
    }

    /**
     * Validates and moves an uploaded file into the given subfolder.
     * Returns ['success' => bool, 'path' => string|null, 'absolute_path' => string|null, 'message' => string]
     */
    private function handleFileUpload(array $file, string $subfolder): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'File upload failed, please try again.'];
        }

        if ($file['size'] > self::MAX_FILE_SIZE_BYTES) {
            return ['success' => false, 'message' => 'File is too large (max 5 MB).'];
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return ['success' => false, 'message' => 'Invalid file type. Allowed: PDF, JPG, PNG.'];
        }

        $uploadDir = __DIR__ . '/../public/uploads/' . $subfolder . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $uniqueName = uniqid($subfolder . '_', true) . '.' . $extension;
        $destination = $uploadDir . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => false, 'message' => 'Could not save the uploaded file.'];
        }

        return [
            'success' => true,
            'path' => 'public/uploads/' . $subfolder . '/' . $uniqueName,
            'absolute_path' => $destination,
            'message' => '',
        ];
    }
}
