
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

function admin_require_access(): void
{
    requireRole('Admin');
}

function admin_db(): PDO
{
    return getDatabaseConnection();
}

function admin_h(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function admin_csrf(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf'];
}

function admin_verify_csrf(): void
{
    $submittedToken = (string)($_POST['_csrf'] ?? '');

    if (!hash_equals(admin_csrf(), $submittedToken)) {
        http_response_code(419);
        exit('Your session token expired. Refresh and try again.');
    }
}

function admin_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function admin_log(string $action, string $description = ''): void
{
    try {
        $statement = admin_db()->prepare(
            'INSERT INTO ActivityLogs (UserID, Action, Description)
             VALUES (?, ?, ?)'
        );

        $statement->execute([
            (int)$_SESSION['user_id'],
            $action,
            substr($description, 0, 1000)
        ]);
    } catch (Throwable $error) {
        error_log('TRIVEX admin audit log: ' . $error->getMessage());
    }
}

function admin_redirect(string $page = 'dashboard'): never
{
    header(
        'Location: /admin/dashboard.php?page=' . rawurlencode($page)
    );
    exit;
}

function admin_rows(string $sql, array $params = []): array
{
    $statement = admin_db()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function admin_scalar(string $sql, array $params = []): int|float|string|null
{
    $statement = admin_db()->prepare($sql);
    $statement->execute($params);

    $result = $statement->fetchColumn();

    return $result === false ? null : $result;
}
