<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/EmailService.php';
require_once __DIR__ . '/../lib/EmailValidator.php';

class AuthController
{
    /**
     * Shows the login form, or processes the submission.
     *
     * Error messages are split into 3 distinct cases instead of one
     * generic "incorrect email or password":
     *  - no account at all with this email -> says so directly
     *  - account exists but password is wrong -> says so directly
     *  - account exists, password correct, but email not yet
     *    confirmed -> the "check your inbox / resend" message
     */
    public function login(): void
    {
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $user = User::findByEmail($email);

            if ($user === null) {
                $error = 'No account exists with this email address.';
            } elseif (!password_verify($password, $user['password'])) {
                $error = 'Incorrect password.';
            } elseif ($user['email_verified_at'] === null) {
                // Correct credentials, but the email link was never
                // clicked — refuse the session, don't just warn.
                $error = 'Please confirm your email address before logging in. '
                    . 'Check your inbox for the confirmation link, or '
                    . '<a href="index.php?action=resend-verification">resend it</a>.';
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
     * Shows the registration form, or processes the submission.
     * The account is created UNVERIFIED — a confirmation link is
     * emailed, and login() refuses to start a session until that link
     * is clicked (see verifyEmail()).
     *
     * Before creating anything, the email address is checked in two
     * layers (see EmailValidator): a DNS/MX lookup (always reliable,
     * catches typo'd/non-existent domains) and a best-effort SMTP probe
     * of the recipient's mail server (catches a made-up mailbox on a
     * real domain, where the network allows it — inconclusive results
     * never block registration, only a definite rejection does).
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
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } elseif (!EmailValidator::hasMxRecord($email)) {
                $error = 'This email address does not exist. Please check for typos.';
            } elseif (EmailValidator::checkMailboxExists($email) === false) {
                $error = 'This email address does not exist. Please check for typos.';
            } else {
                $userId = User::create($firstName, $lastName, $email, $password, 'student');

                if ($userId === false) {
                    $error = 'This email is already in use.';
                } elseif (Student::studentNumberExists($studentNumber)) {
                    // Roll back the user account we just created, since the
                    // student profile can't be linked to it
                    User::delete($userId);
                    $error = 'This student number is already registered. Please use your own student number.';
                } else {
                    // Create the linked student profile
                    $pdo = Database::getConnection();
                    $stmt = $pdo->prepare(
                        'INSERT INTO students (user_id, student_number) VALUES (:user_id, :student_number)'
                    );

                    try {
                        $stmt->execute(['user_id' => $userId, 'student_number' => $studentNumber]);

                        $newUser = User::findById($userId);
                        EmailService::sendVerificationEmail(
                            $email,
                            $firstName . ' ' . $lastName,
                            $newUser['email_verification_token']
                        );

                        header('Location: index.php?action=login&registered=pending_email');
                        exit;
                    } catch (PDOException $e) {
                        // Safety net in case of a race condition between the check above and the insert
                        User::delete($userId);
                        $error = 'This student number is already registered. Please use your own student number.';
                    }
                }
            }
        }

        require __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Destination of the confirmation link emailed by
     * EmailService::sendVerificationEmail(). Marks the account verified
     * if the token is valid, shows a plain success/failure page either
     * way (no auto-login — the person still has to log in normally).
     */
    public function verifyEmail(): void
    {
        $token = $_GET['token'] ?? '';
        $success = User::verifyEmailToken($token);

        require __DIR__ . '/../views/auth/verify_email.php';
    }

    /**
     * Small standalone form to re-send the confirmation email, for
     * when the original one was lost, went to spam, or expired the
     * person's patience. Reachable both from the login error message
     * and directly by URL.
     *
     * Unlike before, this now actually verifies the email is real
     * (same EmailValidator checks as registration) and checks the true
     * result of EmailService::sendVerificationEmail() before claiming
     * anything was sent — no more "A new confirmation email has been
     * sent" for an address that was never going to receive it.
     */
    public function resendVerification(): void
    {
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $user = User::findByEmail($email);

            if ($user === null) {
                $message = ['type' => 'error', 'text' => 'No account exists with this email address.'];
            } elseif ($user['email_verified_at'] !== null) {
                $message = ['type' => 'error', 'text' => 'This email is already verified — you can log in directly.'];
            } elseif (!EmailValidator::hasMxRecord($email) || EmailValidator::checkMailboxExists($email) === false) {
                $message = ['type' => 'error', 'text' => 'This email address does not appear to exist. Please check for typos, or contact an administrator to update it on your account.'];
            } else {
                $token = User::regenerateVerificationToken((int) $user['id']);
                $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
                $sent = EmailService::sendVerificationEmail($user['email'], $fullName, $token);

                $message = $sent
                    ? ['type' => 'success', 'text' => 'A new confirmation email has been sent.']
                    : ['type' => 'error', 'text' => 'Could not send the confirmation email right now. Please try again in a moment.'];
            }
        }

        require __DIR__ . '/../views/auth/resend_verification.php';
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
