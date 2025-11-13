<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: storyPage.php");
    exit();
}
?>

<h1>Welcome to the dashboard!</h1>
<a href="logout.php">Logout</a>
