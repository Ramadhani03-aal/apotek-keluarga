<?php
/* Compatibility redirect. The payment feature now uses payment_po.php only. */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    header('Location: payment_po.php?id=' . $id);
} else {
    header('Location: payment_po.php');
}

exit;
?>