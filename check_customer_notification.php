<?php
session_start();
include "db.php";

if (!isset($_SESSION['customer'])) {
    echo json_encode([]);
    exit;
}

$customer_id = $_SESSION['customer']['id'];

$q = mysqli_query($conn,"
    SELECT *
    FROM notifications
    WHERE customer_id = '$customer_id'
    AND is_read = 0
    ORDER BY id DESC
    LIMIT 1
");

$data = mysqli_fetch_assoc($q);

echo json_encode($data ?: []);
?>