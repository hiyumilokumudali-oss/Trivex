<?php
// Temporary local connection test. Remove or protect before public deployment.
require_once __DIR__ . '/../config/database.php';
try {
    $db = getDatabaseConnection();
    $row = $db->query('SELECT DB_NAME() AS DatabaseName')->fetch();
    $ok = true;
    $message = 'Connected successfully to SQL Server.';
    $dbName = $row['DatabaseName'] ?? '';
} catch (Throwable $ex) {
    http_response_code(500);
    $ok = false;
    error_log($ex->getMessage());
    $message = 'Database connection failed. Please check the server configuration.';
    $dbName = '';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TRIVEX connection test</title><link rel="stylesheet" href="/assets/css/style.css"></head>
<body><main class="page-container"><section class="starter-note">
<h1>Azure SQL connection test</h1>
<p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php if ($ok): ?><p>Database: <strong><?= htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') ?></strong></p>
<?php else: ?><p>Check .env, pdo_sqlsrv, internet and the Azure SQL firewall rule.</p><?php endif; ?>
<a href="/index.php">Back to Home</a></section></main></body></html>
