<?php
require_once __DIR__ . '/../config/database.php';

class Student
{
    public static function getByUserId(int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT students.*, users.first_name, users.last_name, users.email
             FROM students
             JOIN users ON students.user_id = users.id
             WHERE students.user_id = :user_id'
        );
        $stmt->execute(['user_id' => $userId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function getById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT students.*, users.first_name, users.last_name, users.email
             FROM students
             JOIN users ON students.user_id = users.id
             WHERE students.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Updates the identity fields not captured at registration.
     */
    public static function updateProfile(int $studentId, string $nationality, string $icNumber): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE students SET nationality = :nationality, ic_number = :ic_number WHERE id = :id'
        );
        $stmt->execute([
            'nationality' => $nationality,
            'ic_number' => $icNumber,
            'id' => $studentId,
        ]);
    }

    public static function studentNumberExists(string $studentNumber): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id FROM students WHERE student_number = :student_number');
        $stmt->execute(['student_number' => $studentNumber]);
        return $stmt->fetch() !== false;
    }
}
