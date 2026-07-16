<?php
session_start();
include "db.php";

if (!isset($_SESSION['customer'])) {
    exit;
}

$id = intval($_POST['id'] ?? 0);

mysqli_query($conn,"
    UPDATE notifications
    SET is_read = 1
    WHERE id = '$id'
");

echo "success";
?>