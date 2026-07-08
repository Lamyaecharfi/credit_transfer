<?php
/**
 * User session handling.
 * Must be included first in index.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Checks whether a user is currently logged in
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Returns the logged-in user's info (or null)
 */
function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['user_role'],
    ];
}

/**
 * Blocks access if the current user doesn't have an allowed role.
 * Example: requireRole('admin') or requireRole(['admin', 'committee'])
 */
function requireRole($allowedRoles): void
{
    if (!isLoggedIn()) {
        header('Location: index.php?action=login');
        exit;
    }

    $allowedRoles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];

    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        die('Access denied: you do not have the required permissions.');
    }
}
