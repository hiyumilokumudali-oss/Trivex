<?php
/** Shared auth starter. Member 01 coordinates the final session contract with Member 02. */
if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

function requireRole(string ...$roles): void
{
    requireLogin();
    $role = $_SESSION['role_name'] ?? '';
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        exit('You are not authorised to access this page.');
    }
}
