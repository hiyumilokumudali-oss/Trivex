<?php
$env = parse_ini_file(__DIR__ . '/../../.env');

if (!$env) {
    die("❌ Could not find .env file. Did you create it in the main Trivex folder?");
}

$serverName = $env['DB_SERVER'];
$connectionOptions = array(
    "Database" => $env['DB_NAME'],
    "Uid" => $env['DB_USER'],
    "PWD" => $env['DB_PASSWORD'],
    "Encrypt" => true,
    "TrustServerCertificate" => false
);

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn) {
    echo "<h1 style='color: green;'>✅ SUCCESS! Connected to Azure SQL Database!</h1>";
} else {
    echo "<h1 style='color: red;'>❌ Connection failed.</h1>";
    die(print_r(sqlsrv_errors(), true));
}
?>