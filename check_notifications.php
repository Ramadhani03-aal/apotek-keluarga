<?php
session_start();
include "db.php";

if(
    !isset($_SESSION['employee']) ||
    !is_array($_SESSION['employee']) ||
    $_SESSION['employee']['role'] != 'admin'
){
    echo json_encode([]);
    exit;
}

$q = mysqli_query($conn, "
    SELECT *
    FROM notifications
    WHERE is_read = 0
    AND message LIKE 'New online order%'
    ORDER BY id DESC
    LIMIT 1
");

$data = mysqli_fetch_assoc($q);

echo json_encode($data ?: []);
?>