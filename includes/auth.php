
<?php
/**
 * Shared TRIVEX authentication and session management.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check whether a user is logged in.
 */
function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Check whether the logged-in user has an allowed role.
 */
function requireRole(string ...$roles): void
{
    requireLogin();

    $userRole = $_SESSION['role_name'] ?? '';

    if (!in_array($userRole, $roles, true)) {
        http_response_code(403);
        exit('You are not authorised to access this page.');
    }
}

/**
 * Redirect authenticated users to their role-specific dashboard.
 */
function redirectToDashboard(string $role): void
{
    switch ($role) {

        case 'Client':
            // TODO: REPLACE WITH CLIENT DASHBOARD FILE PATH
            $dashboardPath = '/REPLACE_CLIENT_DASHBOARD_PATH';
            break;

        case 'Freelancer':
            // TODO: REPLACE WITH FREELANCER DASHBOARD FILE PATH
            $dashboardPath = '/REPLACE_FREELANCER_DASHBOARD_PATH';
            break;

        default:
            http_response_code(403);
            exit('This account cannot access the public dashboard.');
    }

    header('Location: ' . $dashboardPath);
    exit;
}
