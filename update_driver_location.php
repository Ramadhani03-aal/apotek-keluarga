<?php
include "db.php";
session_start();

$driver_name = $_SESSION['employee']['name'] ?? 'Courier';

$lat = $_POST['lat'] ?? '';
$lng = $_POST['lng'] ?? '';

if($lat == '' || $lng == ''){
    exit;
}

$check = mysqli_query($conn,"
    SELECT id
    FROM driver_locations
    WHERE driver_name='$driver_name'
");

if(mysqli_num_rows($check) > 0){

    mysqli_query($conn,"
        UPDATE driver_locations
        SET
            latitude='$lat',
            longitude='$lng',
            updated_at=NOW()
        WHERE driver_name='$driver_name'
    ");

}else{

    mysqli_query($conn,"
        INSERT INTO driver_locations(
            driver_name,
            latitude,
            longitude
        )
        VALUES(
            '$driver_name',
            '$lat',
            '$lng'
        )
    ");
}

echo "success";
?>