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
}
