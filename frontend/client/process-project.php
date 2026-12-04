<?php
// 1. Connect to the Database
$env = parse_ini_file('../../.env');
$serverName = $env['DB_SERVER'];
$connectionOptions = array(
    "Database" => $env['DB_NAME'],
    "Uid" => $env['DB_USER'],
    "PWD" => $env['DB_PASSWORD'],
    "Encrypt" => true,
    "TrustServerCertificate" => false
);
$conn = sqlsrv_connect($serverName, $connectionOptions);

if (!$conn) {
    die("Database connection failed. Please check your .env file and Azure firewall.");
}

// 2. Get the data from the form
$title = $_POST['title'];
$category = $_POST['category'];
$skills = $_POST['skills']; // Note: In a real app, you'd save this to a ProjectSkills table
$budget = $_POST['budget'];
$deadline = $_POST['deadline'];
$description = $_POST['description'];

// ** IMPORTANT: I am assuming your database has a ClientID of 1 for testing. 
// Member 02 or 01 will need to provide the actual logged-in ClientID **
$clientID = 1; 
$status = 'Open';

// 3. Insert into the Projects table
$sql = "INSERT INTO Projects (Title, Description, Budget, Deadline, Status, ClientID) 
        VALUES (?, ?, ?, ?, ?, ?)";
        
$params = array($title, $description, $budget, $deadline, $status, $clientID);
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
} else {
    // Success! Redirect back to the My Projects page
    header("Location: my-projects.php");
    exit();
}
?>