<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('Manager');

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');

$dashboardLinks = [
    ['url' => 'dashboard.php', 'label' => 'Dashboard'],
];

function managerConnect(?string &$dbError = null): ?PDO
{
    try {
        return getDatabaseConnection();
    } catch (Throwable $e) {
        $dbError = 'Unable to connect to Azure SQL. Check your .env file and pdo_sqlsrv driver.';
        return null;
    }
}