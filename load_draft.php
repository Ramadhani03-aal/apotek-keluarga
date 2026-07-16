<?php
session_start();

if(isset($_SESSION['checkout_draft'])){
    $_SESSION['cart_form'] = [
        'receiver_name' =>
            $_SESSION['checkout_draft']['receiver_name'] ?? '',
        'receiver_phone' =>
            $_SESSION['checkout_draft']['receiver_phone'] ?? '',
        'address' =>
            $_SESSION['checkout_draft']['address'] ?? '',
        'destination' =>
            $_SESSION['checkout_draft']['destination'] ?? ''
    ];
    $_SESSION['cart'] =
        $_SESSION['checkout_draft']['cart'] ?? [];
}
header("Location: cart.php");
exit;
?>