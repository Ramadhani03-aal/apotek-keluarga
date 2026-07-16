<?php
include 'db.php';

$id = intval($_GET['id']);

mysqli_query($conn, "DELETE FROM inventory WHERE id=$id");

header("Location: inventory.php?success=delete");
exit();
?>