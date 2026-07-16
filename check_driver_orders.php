<?php
session_start();
include 'db.php';

$driver_id = $_SESSION['employee']['id'] ?? 0;

$q = mysqli_query($conn,"
    SELECT id, last_notified_at
    FROM sales
    WHERE source='customer'
    AND driver_id='$driver_id'
    AND status='pending'
    AND payment_status='success'
    AND (
        last_notified_at IS NULL
        OR last_notified_at <= NOW() - INTERVAL 10 MINUTE
    )
    ORDER BY created_at ASC
    LIMIT 1
");

if(mysqli_num_rows($q) == 0){
    echo json_encode([
        'show' => false
    ]);
    exit;
}

$order = mysqli_fetch_assoc($q);

$type = is_null($order['last_notified_at'])
    ? 'new'
    : 'reminder';

echo json_encode([
    'show' => true,
    'type' => $type,
    'order_id' => $order['id']
]);
?>