<?php
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/Program.php';
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/SyllabusSubjectExtractor.php';
require_once __DIR__ . '/../models/TranscriptGradeMatcher.php';
require_once __DIR__ . '/../models/TransferSubject.php';

class TransferRequestController
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
    private const MAX_FILE_SIZE_BYTES = 5 * 1024 * 1024; // 5 MB

    public function showForm(): void
    {
        requireRole('student');

        $student = Student::getByUserId(currentUser()['id']);
        $programs = Program::getAllWithInstitution();
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $message = $this->handleSubmission($student, $_POST, $_FILES);
        }

        require __DIR__ . '/../views/transfer/request_form.php';
    }

    public function myRequests(): void
    {
        requireRole('student');

        $student = Student::getByUserId(currentUser()['id']);
        $requests = TransferRequest::getByStudent($student['id']);

        require __DIR__ . '/../views/transfer/my_requests.php';
    }
        /**
     * Read-only breakdown of one of the student's own requests: every
     * subject with its equivalent UNITEN course (if any) and the
     * credit hours actually transferred, so the student can see at a
     * glance what transferred and what didn't — including subjects
     * closed out as "no equivalent found" via the committee's
     * Finalize action or the whole-request "failed" path.
     * Ownership is enforced server-side: a student can only view a
     * request tied to their OWN student_id, not by guessing another
     * student's request id in the URL.
     */
    public function requestDetail(): void
    {
        requireRole('student');

        $student = Student::getByUserId(currentUser()['id']);
        $requestId = (int) ($_GET['id'] ?? 0);

        $request = TransferRequest::findById($requestId);
        if ($request === null || (int) $request['student_id'] !== (int) $student['id']) {
            http_response_code(404);
            echo 'Request not found.';
            return;
        }

        $subjects = TransferSubject::getByRequest($requestId);

        require __DIR__ . '/../views/transfer/request_detail.php';
    }

    private function handleSubmission(array $student, array $post, array $files): array
    {
        // Update the student's identity info (nationality / IC number) if provided
        $nationality = trim($post['nationality'] ?? '');
        $icNumber = trim($post['ic_number'] ?? '');
        if ($nationality !== '' && $icNumber !== '') {
            Student::updateProfile($student['id'], $nationality, $icNumber);
        }

        $academicYear = trim($post['academic_year'] ?? '');
        $semester = trim($post['semester'] ?? '');
        $sourceInstitutionName = trim($post['source_institution_name'] ?? '');
        $sourceProgrammeName = trim($post['source_programme_name'] ?? '');
        $levelOfStudies = trim($post['level_of_studies'] ?? '');
        $yearCompleted = trim($post['year_completed'] ?? '');
        $targetProgramId = (int) ($post['target_program_id'] ?? 0);
        $transferType = $post['transfer_type'] ?? '';

        if ($academicYear === '' || $semester === '' || $sourceInstitutionName === '' || $sourceProgrammeName === ''
            || $levelOfStudies === '' || $yearCompleted === '' || $targetProgramId <= 0 || $transferType === '') {
            return ['type' => 'error', 'text' => 'Please fill in all fields.'];
        }

        if (empty($files['syllabus_file']['name'])) {
            return ['type' => 'error', 'text' => 'Please upload your course syllabus.'];
        }
        if (empty($files['transcript']['name'])) {
            return ['type' => 'error', 'text' => 'Please upload your transcript.'];
        }

        $syllabusUpload = $this->handleFileUpload($files['syllabus_file'], 'syllabi');
        if (!$syllabusUpload['success']) {
            return ['type' => 'error', 'text' => $syllabusUpload['message']];
        }

        $transcriptUpload = $this->handleFileUpload($files['transcript'], 'transcripts');
        if (!$transcriptUpload['success']) {
            return ['type' => 'error', 'text' => $transcriptUpload['message']];
        }

        // Automatic extraction: subjects from the syllabus, grades from the transcript
        $syllabusAbsolutePath = __DIR__ . '/../' . $syllabusUpload['path'];
        $transcriptAbsolutePath = __DIR__ . '/../' . $transcriptUpload['path'];

        $syllabusText = SyllabusSubjectExtractor::extractText($syllabusAbsolutePath);
        $subjects = SyllabusSubjectExtractor::parseSubjects($syllabusText);

        if (empty($subjects)) {
            $preview = $syllabusText !== '' ? substr($syllabusText, 0, 1500) : '(no text could be extracted)';
            return [
                'type' => 'error',
                'text' => 'No subjects could be detected automatically from your syllabus. Please contact administration, or check the file. Raw extracted text for diagnosis: ' . $preview,
            ];
        }

        $transcriptText = TranscriptGradeMatcher::extractText($transcriptAbsolutePath);
        $subjects = TranscriptGradeMatcher::matchGrades($subjects, $transcriptText);

        // Map the extractor's field names to what TransferSubject::createMany() expects
        $subjectsForStorage = array_map(fn($s) => [
            'subject_code' => $s['subject_code'],
            'subject_name' => $s['subject_name'],
            'grade' => $s['grade'],
            'credit_hours' => $s['credit_hours'],
            'syllabus_content' => $s['content'],
        ], $subjects);

        TransferRequest::create(
            [
                'student_id' => $student['id'],
                'academic_year' => $academicYear,
                'semester' => $semester,
                'source_institution_name' => $sourceInstitutionName,
                'source_programme_name' => $sourceProgrammeName,
                'level_of_studies' => $levelOfStudies,
                'year_completed' => $yearCompleted,
                'target_program_id' => $targetProgramId,
                'transfer_type' => $transferType,
            ],
            $subjectsForStorage,
            $syllabusUpload['path'],
            $transcriptUpload['path']
        );

        header('Location: index.php?action=my-requests&submitted=1');
        exit;
    }

    private function handleFileUpload(array $file, string $subfolder): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds the server\'s max upload size (upload_max_filesize in php.ini).',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds the form\'s max size (MAX_FILE_SIZE).',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded, please retry.',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder for uploads.',
                UPLOAD_ERR_CANT_WRITE => 'Server failed to write the file to disk.',
                UPLOAD_ERR_EXTENSION => 'A server extension stopped the upload.',
            ];
            $reason = $errorMessages[$file['error']] ?? ('Unknown upload error (code ' . $file['error'] . ').');
            return ['success' => false, 'message' => 'File upload failed: ' . $reason];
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

        return ['success' => true, 'path' => 'public/uploads/' . $subfolder . '/' . $uniqueName];
    }
}
