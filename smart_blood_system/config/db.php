<?php
$host = "127.0.0.1";
$user = "root";
$pass = "Student@123@"; // change if you set MySQL root password
$db   = "blood_system";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>
