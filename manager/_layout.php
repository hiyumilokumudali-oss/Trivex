<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireRole('Manager');

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');

$dashboardLinks = [
    ['url' => '/manager/dashboard.php',            'label' => 'Dashboard'],
    ['url' => '/manager/project-analytics.php',    'label' => 'Project Analytics'],
    ['url' => '/manager/freelancer-analytics.php', 'label' => 'Freelancer Analytics'],
    ['url' => '/manager/client-analytics.php',     'label' => 'Client Analytics'],
    ['url' => '/manager/service-analytics.php',    'label' => 'AI Service Analytics'],
    ['url' => '/manager/revenue-analytics.php',    'label' => 'Revenue Analytics'],
    ['url' => '/manager/reports.php',              'label' => 'Reports'],
    ['url' => '/manager/activity-monitoring.php',  'label' => 'Activity Monitoring'],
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
