<?php
include "db.php";

$order_id = $_GET['order_id'] ?? '';

$q = mysqli_query($conn,"
    SELECT order_status
    FROM sales
    WHERE midtrans_order_id='$order_id'
    LIMIT 1
");

$data = mysqli_fetch_assoc($q);

echo json_encode($data);