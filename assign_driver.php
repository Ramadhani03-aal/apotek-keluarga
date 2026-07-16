<?php
include "db.php";

$order_id = $_POST['order_id'] ?? 0;
$driver_id = $_POST['driver_id'] ?? 0;
$driver_name = $_POST['driver_name'] ?? '';

if(!$order_id || !$driver_id){
    die("Invalid data");
}

mysqli_query($conn,"
    UPDATE sales
    SET
        driver_id='$driver_id',
        driver_name='$driver_name'
    WHERE id='$order_id'
");

echo "success";
?>