<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../models/SmeAssignment.php';

class ProfileController
{
    public function show(): void
    {
        requireRole(['student', 'admin', 'committee', 'sme']);
        $userId = currentUser()['id'];
        $role = currentUser()['role'];
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $message = $this->handleUpdate($userId, $role, $_POST);
        }

        $user = User::findById($userId);
        $student = $role === 'student' ? Student::getByUserId($userId) : null;
        $myCourses = $role === 'sme' ? SmeAssignment::getCoursesForUser($userId) : [];

        require __DIR__ . '/../views/profile.php';
    }

    private function handleUpdate(int $userId, string $role, array $post): array
    {
        $firstName = trim($post['first_name'] ?? '');
        $lastName = trim($post['last_name'] ?? '');

        if ($firstName === '') {
            return ['type' => 'error', 'text' => 'Name is required.'];
        }

        User::updateProfile($userId, $firstName, $lastName);
        $_SESSION['user_name'] = $firstName . ' ' . $lastName;

        if ($role === 'student') {
            $nationality = trim($post['nationality'] ?? '');
            $icNumber = trim($post['ic_number'] ?? '');
            $student = Student::getByUserId($userId);
            if ($student !== null) {
                Student::updateProfile($student['id'], $nationality, $icNumber);
            }
        }

        $currentPassword = $post['current_password'] ?? '';
        $newPassword = $post['new_password'] ?? '';

        if ($newPassword !== '') {
            $user = User::findById($userId);
            if (!password_verify($currentPassword, $user['password'])) {
                return ['type' => 'error', 'text' => 'Profile info saved, but current password was incorrect — password NOT changed.'];
            }
            if (strlen($newPassword) < 6) {
                return ['type' => 'error', 'text' => 'Profile info saved, but new password must be at least 6 characters — password NOT changed.'];
            }
            User::updatePassword($userId, $newPassword);
        }

        return ['type' => 'success', 'text' => 'Profile updated.'];
    }
}
