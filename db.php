<?php
$host = "localhost";
$user = "root";
$password = ""; 
$database = "college_exam_system"; 

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
?>
