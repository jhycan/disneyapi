<?php
// Secure database connection (change credentials)
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "disney_stories";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
