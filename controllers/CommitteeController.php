<?php
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/TransferSubject.php';
require_once __DIR__ . '/../models/Program.php';
require_once __DIR__ . '/../models/Course.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Document.php';
require_once __DIR__ . '/../models/Notification.php';

class CommitteeController
{
    /**
     * Overview screen: one row per programme with the 3 counters.
     */
    public function overview(): void
    {
        requireRole(['admin', 'committee']);
        $programmeStats = TransferRequest::getProgrammeOverview();
        require __DIR__ . '/../views/committee/overview.php';
    }

    /**
     * List of all requests for one target programme.
     */
    public function programmeRequests(): void
    {
        requireRole(['admin', 'committee']);
        $programId = (int) ($_GET['program_id'] ?? 0);
        $program = Program::findById($programId);

        if ($program === null) {
            http_response_code(404);
            echo 'Programme not found.';
            return;
        }

        $requests = TransferRequest::getByProgram($programId);
        require __DIR__ . '/../views/committee/programme_requests.php';
    }

    /**
     * Detail screen for one request: student info, previous institution info,
     * the 2 side-by-side subject tables, and the committee decision form.
     */
    public function requestDetail(): void
    {
        requireRole(['admin', 'committee']);
        $requestId = (int) ($_GET['id'] ?? 0);
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $existingRequest = TransferRequest::findById($requestId);
            $previousRemarks = $existingRequest['remarks'] ?? '';

            $this->handleUpdate($requestId, $_POST);

            $newRemarks = trim($_POST['remarks'] ?? '');
            if ($newRemarks !== '' && $newRemarks !== $previousRemarks) {
                $studentName = $existingRequest['first_name'] . ' ' . $existingRequest['last_name'];
                Notification::notifySmesForRequest(
                    $requestId,
                    "New committee remark on {$studentName}'s request: \"{$newRemarks}\""
                );
            }

            $message = ['type' => 'success', 'text' => 'Request updated.'];
        }

        $request = TransferRequest::findById($requestId);
        if ($request === null) {
            http_response_code(404);
            echo 'Request not found.';
            return;
        }

        $subjects = TransferSubject::getByRequest($requestId);
        $totalTransferred = TransferSubject::getTotalTransferred($requestId);
        $courses = Course::getAllWithDetails();
        $staff = User::getStaff();
        $documents = Document::getByRequest($requestId);

        require __DIR__ . '/../views/committee/request_detail.php';
    }

    private function handleUpdate(int $requestId, array $post): void
    {
        // Save each subject's equivalent course + approved credit hours
        $subjectIds = $post['subject_id'] ?? [];
        $equivalentCourseIds = $post['equivalent_course_id'] ?? [];
        $creditHoursTransferred = $post['credit_hours_transferred'] ?? [];

        foreach ($subjectIds as $i => $subjectId) {
            $equivalentCourseId = (int) ($equivalentCourseIds[$i] ?? 0);
            $creditHours = $creditHoursTransferred[$i] !== '' ? (int) $creditHoursTransferred[$i] : null;

            TransferSubject::updateEquivalence(
                (int) $subjectId,
                $equivalentCourseId > 0 ? $equivalentCourseId : null,
                $creditHours,
                currentUser()['id']
            );
        }

        // Save the overall committee decision
        TransferRequest::updateDecision($requestId, [
            'status' => $post['status'] ?? 'in_progress',
            'subject_registration_status' => $post['subject_registration_status'] ?? 'pending',
            'suggested_by' => $post['suggested_by'] ?? null,
            'suggested_date' => $post['suggested_date'] ?? null,
            'validated_by' => $post['validated_by'] ?? null,
            'validated_date' => $post['validated_date'] ?? null,
            'remarks' => trim($post['remarks'] ?? ''),
        ]);
    }
}
