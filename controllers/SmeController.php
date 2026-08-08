<?php
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/TransferSubject.php';
require_once __DIR__ . '/../models/SmeAssignment.php';
require_once __DIR__ . '/../models/Notification.php';

class SmeController
{
    /**
     * Overview: requests that still have at least one subject without
     * any proposed mapping yet ("pending"). Fully-mapped requests are
     * moved out of this list into the history screen.
     */
    public function overview(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notification_read'])) {
            Notification::markAsRead((int) $_POST['mark_notification_read'], $userId);
        }

        $notifications = Notification::getUnreadForUser($userId);

        $allRequests = TransferRequest::getAll();

        $requests = array_filter($allRequests, function ($r) {
            return (int) $r['total_subjects'] === 0 || (int) $r['mapped_subjects'] < (int) $r['total_subjects'];
        });

        require __DIR__ . '/../views/sme/overview.php';
    }

    /**
     * History: requests where every subject already has a proposed
     * (or validated) mapping — nothing left for an SME to act on,
     * kept here for reference only.
     */
    public function history(): void
    {
        requireRole('sme');
        $allRequests = TransferRequest::getAll();

        $requests = array_filter($allRequests, function ($r) {
            return (int) $r['total_subjects'] > 0 && (int) $r['mapped_subjects'] === (int) $r['total_subjects'];
        });

        require __DIR__ . '/../views/sme/history.php';
    }

    /**
     * Detail screen for one student's request: shows all their subjects.
     * The SME can only propose/edit an equivalence using one of their
     * OWN assigned courses; subjects already mapped to a course outside
     * their expertise are shown read-only.
     */
    public function requestDetail(): void
    {
        requireRole('sme');
        $userId = currentUser()['id'];
        $requestId = (int) ($_GET['id'] ?? 0);
        $message = null;

        $myCourses = SmeAssignment::getCoursesForUser($userId);
        $myCourseIds = array_map(fn($c) => (int) $c['id'], $myCourses);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $message = $this->handleMapping($userId, $myCourseIds, $_POST);
        }

        $request = TransferRequest::findById($requestId);
        if ($request === null) {
            http_response_code(404);
            echo 'Request not found.';
            return;
        }

        $subjects = TransferSubject::getByRequest($requestId);

        require __DIR__ . '/../views/sme/request_detail.php';
    }

    private function handleMapping(int $userId, array $myCourseIds, array $post): array
    {
        $subjectIds = $post['subject_id'] ?? [];
        $equivalentCourseIds = $post['equivalent_course_id'] ?? [];
        $creditHoursTransferred = $post['credit_hours_transferred'] ?? [];

        $updated = 0;
        foreach ($subjectIds as $i => $subjectId) {
            $equivalentCourseId = (int) ($equivalentCourseIds[$i] ?? 0);
            $creditHours = (int) ($creditHoursTransferred[$i] ?? 0);

            // Skip rows the SME didn't touch (empty selection)
            if ($equivalentCourseId <= 0) {
                continue;
            }

            // Security check: only allow mapping to one of the SME's own courses
            if (!in_array($equivalentCourseId, $myCourseIds, true)) {
                continue;
            }

            if ($creditHours <= 0) {
                continue;
            }

            TransferSubject::suggestEquivalence((int) $subjectId, $equivalentCourseId, $creditHours, $userId);
            $updated++;
        }

        if ($updated === 0) {
            return ['type' => 'error', 'text' => 'No mapping was saved. Make sure you selected one of your own courses and entered credit hours.'];
        }

        return ['type' => 'success', 'text' => $updated . ' mapping(s) proposed. They will now be reviewed by the committee.'];
    }
}
