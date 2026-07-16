<?php
session_start();

unset($_SESSION['cart']);
unset($_SESSION['cart_form']);
unset($_SESSION['checkout_draft']);

header("Location: cart.php");
exit;
?>