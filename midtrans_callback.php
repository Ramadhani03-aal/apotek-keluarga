<?php

include "db.php";

include "midtrans_config.php";



$json = file_get_contents("php://input");
$data = json_decode($json, true);

if(!$data){

    exit("No data");

}



$order_id           = $data['order_id'] ?? '';

$transaction_id     = $data['transaction_id'] ?? '';

$transaction_status = $data['transaction_status'] ?? '';

$fraud_status       = $data['fraud_status'] ?? '';



$payment_method = $data['payment_type'] ?? '';



if($payment_method == 'bank_transfer'){

    if(isset($data['va_numbers'][0]['bank'])){

        $payment_method = strtoupper($data['va_numbers'][0]['bank']) . ' VA';

    } elseif(isset($data['permata_va_number'])){

        $payment_method = 'PERMATA VA';

    } else {

        $payment_method = 'Bank Transfer';

    }

}



if($payment_method == 'qris'){

    $payment_method = 'QRIS';

}



if($payment_method == 'gopay'){

    $payment_method = 'GoPay';

}



if($payment_method == 'shopeepay'){

    $payment_method = 'ShopeePay';

}



$q = mysqli_query($conn,"

    SELECT * FROM sales

    WHERE midtrans_order_id='$order_id'

");



$sale = mysqli_fetch_assoc($q);



if(!$sale){

    exit("Order not found");

}



$sale_id = $sale['id'];



$isSuccess =

    $transaction_status == 'settlement' ||

    $transaction_status == 'capture';



if($isSuccess){
    if($sale['payment_status'] == 'success'){
        exit("Already updated");

    }
    mysqli_query($conn,"
    UPDATE sales
    SET
        payment_status='success',
        transaction_id='$transaction_id',
        payment_method='$payment_method',
        order_status='waiting_confirmation'
    WHERE id='$sale_id'

");


  $customer_name = $sale['customer_name'];

if($sale['source'] == 'customer'){

    mysqli_query($conn,"
        INSERT INTO notifications (
            type,
            message,
            related_order_id
        )
        VALUES(
            'order',
            'New online order from $customer_name',
            '$sale_id'
        )
    ");

}



    $detail = mysqli_query($conn,"

        SELECT * FROM order_detail

        WHERE sale_id='$sale_id'

    ");



    while($row = mysqli_fetch_assoc($detail)){

        $pid = $row['product_id'];

        $qty = $row['qty'];



        mysqli_query($conn,"
            UPDATE inventory
            SET stock = stock - $qty
            WHERE id='$pid'

        ");

    }



    echo "SUCCESS UPDATED";

    exit;

}



if($transaction_status == 'pending'){

    mysqli_query($conn,"
        UPDATE sales
        SET
            payment_status='pending',
            payment_method='$payment_method'
        WHERE id='$sale_id'

    ");



    echo "PENDING";

    exit;

}



if(
    $transaction_status == 'deny' ||
    $transaction_status == 'expire' ||
    $transaction_status == 'cancel'

){
    mysqli_query($conn,"
        UPDATE sales
        SET
            payment_status='failed',
            payment_method='$payment_method'
        WHERE id='$sale_id'
    ");



    echo "FAILED";

    exit;

}



echo "DONE";

?>