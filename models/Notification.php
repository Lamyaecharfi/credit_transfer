<?php
require_once __DIR__ . '/../config/database.php';

class Notification
{
    public static function create(int $userId, int $requestId, string $message): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, request_id, message) VALUES (:user_id, :request_id, :message)'
        );
        $stmt->execute(['user_id' => $userId, 'request_id' => $requestId, 'message' => $message]);
    }
        /**
     * Marks every unread notification tied to one request as read, for
     * a specific set of user ids — the building block behind the
     * SME-side cleanup: a course can have several SMEs assigned, so
     * when one of them acts on a subject flagged by the committee, the
     * notification should clear for every SME sharing THAT course, not
     * every SME with any course in the request's programme.
     */
    public static function markAllReadForRequestAndUsers(int $requestId, array $userIds): void
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        if (empty($userIds)) {
            return;
        }

        $pdo = Database::getConnection();
        $placeholders = [];
        $params = ['request_id' => $requestId];
        foreach ($userIds as $i => $uid) {
            $key = 'u' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = $uid;
        }

        $sql = 'UPDATE notifications SET is_read = 1
                WHERE request_id = :request_id AND is_read = 0
                  AND user_id IN (' . implode(',', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }
        /**
     * Marks every unread notification tied to one request as read, but
     * only for users with the given role — used so that once ANY
     * committee member acts on a request (the work notifyCommitteesForProgram()
     * alerted the whole department about), the notification disappears
     * for every OTHER committee member too, not just the one who acted.
     * Scoped by role (not by programme) since the recipients were
     * already correctly targeted at send time by
     * notifyCommitteesForProgram() — this just clears whatever they
     * actually received.
     */
    public static function markAllReadForRequestAndRole(int $requestId, string $role): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE notifications
             SET is_read = 1
             WHERE request_id = :request_id
               AND is_read = 0
               AND user_id IN (SELECT id FROM users WHERE role = :role)"
        );
        $stmt->execute(['request_id' => $requestId, 'role' => $role]);
    }

    /**
     * Notifies every distinct SME who has proposed at least one mapping
     * on a given request (there can be several, one per subject).
     */
    public static function notifySmesForRequest(int $requestId, string $message): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT DISTINCT mapped_by FROM transfer_subjects WHERE request_id = :request_id AND mapped_by IS NOT NULL'
        );
        $stmt->execute(['request_id' => $requestId]);
        $smeIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($smeIds as $smeId) {
            self::create((int) $smeId, $requestId, $message);
        }
    }

    public static function notifySmeForSubject(int $subjectId, string $message): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT mapped_by, request_id FROM transfer_subjects WHERE id = :id AND mapped_by IS NOT NULL'
        );
        $stmt->execute(['id' => $subjectId]);
        $row = $stmt->fetch();

        if ($row && $row['mapped_by']) {
            self::create((int) $row['mapped_by'], (int) $row['request_id'], $message);
        }
    }

        /**
     * Notifies only the committee members who can actually access the
     * given programme — i.e. those whose assigned department covers it,
     * PLUS every committee member if the programme has no department
     * assigned at all yet. Mirrors
     * CommitteeAssignment::getAccessibleProgramIds()'s access rule
     * exactly, just inverted (programme -> eligible committees instead
     * of committee -> eligible programmes), so a committee member can
     * never receive a notification for a request they'd be refused
     * (403) from opening.
     */
    /**
     * Notifies committee members who can access the given programme —
     * their assigned department, or every committee member if the
     * programme has no department yet (mirrors
     * CommitteeAssignment::getAccessibleProgramIds()). $excludeUserId
     * optionally skips one committee member — used when a committee
     * member's own action (e.g. giving the first signature) is what
     * triggers the notification, so they don't get notified about
     * their own action.
     */
    public static function notifyCommitteesForProgram(int $requestId, int $programId, string $message, ?int $excludeUserId = null): void
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            'SELECT department_id FROM programs WHERE id = :program_id'
        );
        $stmt->execute(['program_id' => $programId]);
        $departmentId = $stmt->fetchColumn();

        if ($departmentId === false || $departmentId === null) {
            $sql = "SELECT id FROM users WHERE role = 'committee'";
            $params = [];
            if ($excludeUserId !== null) {
                $sql .= ' AND id != :exclude_id';
                $params['exclude_id'] = $excludeUserId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $committeeIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($committeeIds as $committeeId) {
                self::create((int) $committeeId, $requestId, $message);
            }
            return;
        }

        $sql = "SELECT DISTINCT u.id
                FROM users u
                JOIN committee_department_assignments cda ON cda.user_id = u.id
                WHERE u.role = 'committee' AND cda.department_id = :department_id";
        $params = ['department_id' => $departmentId];
        if ($excludeUserId !== null) {
            $sql .= ' AND u.id != :exclude_id';
            $params['exclude_id'] = $excludeUserId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $committeeIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($committeeIds as $committeeId) {
            self::create((int) $committeeId, $requestId, $message);
        }
    }

    public static function getUnreadForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT n.*, u.first_name, u.last_name
                FROM notifications n
                JOIN transfer_requests tr ON n.request_id = tr.id
                JOIN students s ON tr.student_id = s.id
                JOIN users u ON s.user_id = u.id
                WHERE n.user_id = :user_id AND n.is_read = 0
                ORDER BY n.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function countUnreadForUser(int $userId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function markAsRead(int $id, int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }
        /**
     * Marks every unread notification a user has for one specific
     * request as read. Called when that user opens the request AND
     * actually submits a modification (not just viewing it) — so a
     * notification about a request disappears once the recipient has
     * acted on it, without requiring them to manually dismiss it from
     * the notifications page.
     */
    public static function markAllReadForUserAndRequest(int $userId, int $requestId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND request_id = :request_id AND is_read = 0'
        );
        $stmt->execute(['user_id' => $userId, 'request_id' => $requestId]);
    }
}
