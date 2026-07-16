<?php
include "db.php";

$id = $_POST['id'] ?? 0;

if(!$id){
    die("NO ID");
}

$result = mysqli_query($conn, "
    UPDATE notifications
    SET is_read = 1
    WHERE id = '$id'
    OR (
        is_read = 0
        AND message LIKE 'New online order%'
    )
");

if(!$result){
    die(mysqli_error($conn));
}

echo "UPDATED";
?>