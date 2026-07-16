<?php

require_once 'vendor/autoload.php';

\Midtrans\Config::$serverKey = '$serverKey = "YOUR_MIDTRANS_SERVER_KEY";';
\Midtrans\Config::$clientKey = '$serverKey = "YOUR_MIDTRANS_SERVER_KEY";';
\Midtrans\Config::$isProduction = false;

\Midtrans\Config::$isSanitized = true;

\Midtrans\Config::$is3ds = true;

?>