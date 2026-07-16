<?php
include "db.php";

$driver = $_GET['driver'] ?? '';

$q = mysqli_query($conn,"
SELECT *
FROM driver_locations
WHERE driver_name='$driver'
LIMIT 1
");

$data = mysqli_fetch_assoc($q);

header('Content-Type: application/json');

echo json_encode($data);