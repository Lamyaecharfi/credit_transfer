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
     * Creates a new user with a hashed password. The account starts
     * UNVERIFIED (email_verified_at = NULL) with a freshly generated
     * email_verification_token — the caller (AuthController) is
     * responsible for emailing that token via EmailService and for
     * blocking login until it's confirmed via verifyEmailToken().
     * Returns the created id, or false if the email is already used.
     */
    public static function create(string $firstName, string $lastName, string $email, string $password, string $role = 'student')
    {
        if (self::findByEmail($email) !== null) {
            return false; // email already used
        }

        $pdo = Database::getConnection();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $token = bin2hex(random_bytes(32));

        $stmt = $pdo->prepare(
            'INSERT INTO users (first_name, last_name, email, password, role, email_verification_token, email_verified_at)
             VALUES (:first_name, :last_name, :email, :password, :role, :token, NULL)'
        );
        $stmt->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password' => $hash,
            'role' => $role,
            'token' => $token,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Verifies email + password ONLY — does NOT check whether the email
     * has been confirmed yet. AuthController::login() checks
     * email_verified_at separately on the returned row, so it can show
     * a distinct "please verify your email" message instead of a
     * generic "wrong password" one.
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
     * Marks the account matching this token as verified (one-time use —
     * the token is cleared immediately after). Returns false if the
     * token doesn't match any account, or the account was already
     * verified (token already cleared) — both read as "invalid link" to
     * the caller, on purpose, since a spent/unknown token should not
     * leak which case it was.
     */
    public static function verifyEmailToken(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE email_verification_token = :token AND email_verified_at IS NULL'
        );
        $stmt->execute(['token' => $token]);
        $user = $stmt->fetch();

        if ($user === false) {
            return false;
        }

        $stmt2 = $pdo->prepare(
            'UPDATE users SET email_verified_at = NOW(), email_verification_token = NULL WHERE id = :id'
        );
        $stmt2->execute(['id' => $user['id']]);

        return true;
    }

    /**
     * Generates and stores a fresh verification token for an
     * already-registered, not-yet-verified account (the "resend
     * confirmation email" flow). Returns the new token so the caller
     * can email it right away.
     */
    public static function regenerateVerificationToken(int $userId): string
    {
        $pdo = Database::getConnection();
        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare('UPDATE users SET email_verification_token = :token WHERE id = :id');
        $stmt->execute(['token' => $token, 'id' => $userId]);
        return $token;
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

    public static function delete(int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public static function updateProfile(int $id, string $firstName, string $lastName): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE users SET first_name = :first_name, last_name = :last_name WHERE id = :id');
        $stmt->execute(['first_name' => $firstName, 'last_name' => $lastName, 'id' => $id]);
    }

    public static function updatePassword(int $id, string $newPassword): void
    {
        $pdo = Database::getConnection();
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
        $stmt->execute(['password' => $hash, 'id' => $id]);
    }

    /**
     * Every SME account, with how many DISTINCT courses (by code+name,
     * not raw assignment rows) they're assigned to and (if applicable)
     * the SME Directory name they claimed at registration — for the
     * admin "SME Accounts" list page. Counting distinct code+name
     * matches the convention used everywhere else in the app (SME
     * Assignments, SME Directory), so a course legitimately present in
     * several programme variants — or any leftover duplicate `courses`
     * rows — is never counted more than once.
     */
    public static function getSmeAccountsWithDetails(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT u.id, u.first_name, u.last_name, u.email,
                       (SELECT COUNT(DISTINCT CONCAT(COALESCE(c.course_code, ''), '||', c.name))
                        FROM sme_course_assignments sca
                        JOIN courses c ON sca.course_id = c.id
                        WHERE sca.user_id = u.id) AS assignment_count,
                       d.full_name AS directory_name
                FROM users u
                LEFT JOIN sme_directory d ON d.user_id = u.id
                WHERE u.role = 'sme'
                ORDER BY u.first_name";
        return $pdo->query($sql)->fetchAll();
    }
    /**
     * Every committee account, with the department(s) they're assigned
     * to review (comma-separated, or empty if unassigned) — for the
     * admin "Committee Accounts" list page.
     */
    public static function getCommitteeAccountsWithDetails(): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT u.id, u.first_name, u.last_name, u.email,
                       GROUP_CONCAT(DISTINCT d.name ORDER BY d.name SEPARATOR ', ') AS department_names
                FROM users u
                LEFT JOIN committee_department_assignments cda ON cda.user_id = u.id
                LEFT JOIN departments d ON cda.department_id = d.id
                WHERE u.role = 'committee'
                GROUP BY u.id
                ORDER BY u.first_name";
        return $pdo->query($sql)->fetchAll();
    }
}
