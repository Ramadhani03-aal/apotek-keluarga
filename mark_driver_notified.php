<?php
session_start();
include 'db.php';

$driver_id = $_SESSION['employee']['id'] ?? 0;

mysqli_query($conn,"
    UPDATE sales
    SET last_notified_at = NOW()
    WHERE source='customer'
    AND driver_id='$driver_id'
    AND status='pending'
    AND payment_status='success'
    AND (
        last_notified_at IS NULL
        OR last_notified_at <= NOW() - INTERVAL 10 MINUTE
    )
");
?>