<?php
session_start();

unset($_SESSION['checkout_draft']);

header("Location: cart.php");
exit;
?>