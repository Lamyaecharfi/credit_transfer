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

    /**
     * All students with account info and a summary of their transfer
     * requests, for the admin "Students" list page. Deliberately counts
     * requests via transfer_requests.student_id rather than relying on a
     * static "current programme" field on the student row, since a
     * student's requests are the more reliable source of truth for what
     * they're actually enrolled in / transferring into.
     *
     * Filters on users.role = 'student' explicitly: a row in `students`
     * doesn't guarantee the account is still a student — accounts whose
     * role was later changed to admin/committee/sme directly in
     * phpMyAdmin keep their original leftover `students` row.
     */
    public static function getAllWithDetails(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT students.*, users.first_name, users.last_name, users.email,
                       COUNT(tr.id) AS total_requests,
                       SUM(tr.status = "done") AS done_requests
                FROM students
                JOIN users ON students.user_id = users.id
                LEFT JOIN transfer_requests tr ON tr.student_id = students.id
                WHERE users.role = "student"
                GROUP BY students.id
                ORDER BY users.first_name';
        return $pdo->query($sql)->fetchAll();
    }
}
