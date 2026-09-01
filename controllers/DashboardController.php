<?php
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/TransferRequest.php';
require_once __DIR__ . '/../models/Stats.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/CommitteeAssignment.php';

class DashboardController
{
    public function show(): void
    {
        requireRole(['student', 'admin', 'committee', 'sme']);
        $role = currentUser()['role'];
        $userId = currentUser()['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notification_read'])) {
            Notification::markAsRead((int) $_POST['mark_notification_read'], $userId);
        }

        $requests = [];
        $stats = [];
        $catalogStats = [];
        $statusBreakdown = [];
        $programmeStats = [];
        $smeStats = [];
        $committeeStats = [];
        $notifications = [];

        if ($role === 'student') {
            $student = Student::getByUserId($userId);
            $requests = TransferRequest::getByStudent($student['id']);
            $notifications = Notification::getUnreadForUser($userId);
        } elseif ($role === 'admin' || $role === 'committee') {
            $programmeStats = TransferRequest::getProgrammeOverview();

            if ($role === 'admin') {
                $statusBreakdown = Stats::getRequestStatusBreakdown();
                $stats = Stats::getAdminStats();
            } elseif ($role === 'committee') {
                // Committee members only see the chart/stats for
                // programmes belonging to their assigned department(s).
                // Programmes with no department assigned yet remain
                // visible to everyone — see
                // CommitteeAssignment::getAccessibleProgramIds().
                $allowedProgramIds = CommitteeAssignment::getAccessibleProgramIds($userId);
                $programmeStats = array_values(array_filter($programmeStats, function ($row) use ($allowedProgramIds) {
                    return in_array((int) $row['program_id'], $allowedProgramIds, true);
                }));
                $statusBreakdown = Stats::getRequestStatusBreakdown($allowedProgramIds);
                $committeeStats = Stats::getCommitteeStats($userId, $allowedProgramIds);
                // Committee members can also manage the shared catalog
                // (institutions, programs, courses, SME accounts/
                // directory/assignments) — see AdminController's
                // requireRole(['admin', 'committee']) on those methods.
                $catalogStats = Stats::getCatalogStats();
                $notifications = Notification::getUnreadForUser($userId);
            }
        } elseif ($role === 'sme') {
            $smeStats = Stats::getSmeStats($userId);
            $notifications = Notification::getUnreadForUser($userId);
        }

        require __DIR__ . '/../views/dashboard.php';
    }

    public function notifications(): void
    {
        requireRole(['student']);
        $userId = currentUser()['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notification_read'])) {
            Notification::markAsRead((int) $_POST['mark_notification_read'], $userId);
            header('Location: index.php?action=student-notifications');
            exit;
        }

        $notifications = Notification::getUnreadForUser($userId);
        require __DIR__ . '/../views/student/notifications.php';
    }
}
