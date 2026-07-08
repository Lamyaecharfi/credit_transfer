<?php
require_once __DIR__ . '/../config/database.php';

class Student
{
    /**
     * Finds the student profile linked to a given user account.
     */
    public static function getByUserId(int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM students WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }
}
