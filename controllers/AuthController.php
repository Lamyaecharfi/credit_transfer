<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/database.php';

class AuthController
{
    /**
     * Shows the login form, or processes the submission
     */
    public function login(): void
    {
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $user = User::verifyLogin($email, $password);

            if ($user === null) {
                $error = 'Incorrect email or password.';
            } else {
                // Login successful: store info in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['user_role'] = $user['role'];

                header('Location: index.php?action=dashboard');
                exit;
            }
        }

        require __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Shows the registration form, or processes the submission
     */
    public function register(): void
    {
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $studentNumber = trim($_POST['student_number'] ?? '');

            if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $studentNumber === '') {
                $error = 'All fields are required.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } else {
                $userId = User::create($firstName, $lastName, $email, $password, 'student');

                if ($userId === false) {
                    $error = 'This email is already in use.';
                } else {
                    // Create the linked student profile
                    $pdo = Database::getConnection();
                    $stmt = $pdo->prepare(
                        'INSERT INTO students (user_id, student_number) VALUES (:user_id, :student_number)'
                    );
                    $stmt->execute(['user_id' => $userId, 'student_number' => $studentNumber]);

                    header('Location: index.php?action=login&registered=success');
                    exit;
                }
            }
        }

        require __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Logs the user out
     */
    public function logout(): void
    {
        session_destroy();
        header('Location: index.php?action=login');
        exit;
    }
}
