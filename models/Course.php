<?php
require_once __DIR__ . '/../config/database.php';

class Course
{
    /**
     * Returns all courses joined with their program and institution name,
     * used to populate the source/target dropdowns in the request form.
     */
    public static function getAllWithDetails(): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT courses.id, courses.course_code, courses.name, courses.credits, courses.hours,
                       programs.name AS program_name,
                       institutions.name AS institution_name
                FROM courses
                JOIN programs ON courses.program_id = programs.id
                JOIN institutions ON programs.institution_id = institutions.id
                ORDER BY institutions.name, courses.name';
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Finds a single course by id (used for eligibility/credit calculations).
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function create(int $programId, string $name, int $credits, int $hours, string $syllabus): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO courses (program_id, name, credits, hours, syllabus)
             VALUES (:program_id, :name, :credits, :hours, :syllabus)'
        );
        $stmt->execute([
            'program_id' => $programId,
            'name' => $name,
            'credits' => $credits,
            'hours' => $hours,
            'syllabus' => $syllabus,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function updateSyllabus(int $courseId, string $syllabus): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE courses SET syllabus = :syllabus WHERE id = :id');
        $stmt->execute(['syllabus' => $syllabus, 'id' => $courseId]);
    }
}
