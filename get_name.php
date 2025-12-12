<?php
include '../db.php'; // adjust path if needed

if(isset($_POST['regno'])) {
    $regno = $_POST['regno'];

    $stmt = $conn->prepare("SELECT name FROM students WHERE regno = ?");
    $stmt->bind_param("s", $regno);
    $stmt->execute();
    $stmt->bind_result($name);
    if($stmt->fetch()) {
        echo $name;
    } else {
        echo "";
    }
    $stmt->close();
    $conn->close();
}
?>
