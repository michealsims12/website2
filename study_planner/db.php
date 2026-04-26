<?php
// db.php
// Database connection for study_planner
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'study_planner';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
?>
