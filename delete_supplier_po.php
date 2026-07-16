<?php

include "db.php";

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $check = mysqli_query($conn, "SELECT id FROM purchase_orders WHERE supplier_id = $id LIMIT 1");
    if (mysqli_num_rows($check) > 0) {
        header("Location: suppliers_po.php?error=has_po");
        exit;

    } else {
        mysqli_query($conn, "DELETE FROM suppliers WHERE id = $id");
        header("Location: suppliers_po.php?deleted=1");
        exit;
    }
}
?>