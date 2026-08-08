<?php
require_once __DIR__ . '/../config/database.php';

class User
{
    /**
     * Finds a user by email. Returns the associative array or null.
     */
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Creates a new user with a hashed password.
     * Returns the created id, or false if the email is already used.
     */
    public static function create(string $firstName, string $lastName, string $email, string $password, string $role = 'student')
    {
        if (self::findByEmail($email) !== null) {
            return false; // email already used
        }

        $pdo = Database::getConnection();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            'INSERT INTO users (first_name, last_name, email, password, role)
             VALUES (:first_name, :last_name, :email, :password, :role)'
        );
        $stmt->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password' => $hash,
            'role' => $role,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Verifies email + password. Returns the user if valid, null otherwise.
     */
    public static function verifyLogin(string $email, string $password): ?array
    {
        $user = self::findByEmail($email);

        if ($user === null) {
            return null;
        }

        if (!password_verify($password, $user['password'])) {
            return null;
        }

        return $user;
    }

    /**
     * Lists admin + committee accounts, used to populate the
     * "suggested by" / "validated by" dropdowns.
     */
    public static function getStaff(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT id, first_name, last_name, role FROM users WHERE role IN ('admin', 'committee') ORDER BY first_name");
        return $stmt->fetchAll();
    }
}
