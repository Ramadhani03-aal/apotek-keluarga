<?php

include "db.php";

$mode = $_GET['mode'] ?? 'customer';

$order_id = $_GET['order_id'] ?? '';



if($order_id == ''){

    die("Order tidak ditemukan");

}



$q = mysqli_query($conn,"

    SELECT * FROM sales

    WHERE midtrans_order_id='$order_id'

");



$data = mysqli_fetch_assoc($q);



if(!$data){

    die("Data tidak ditemukan");

}



$sale_id = $data['id'];



$detail = mysqli_query($conn,"

    SELECT od.*, i.product_name

    FROM order_detail od

    JOIN inventory i ON od.product_id = i.id

    WHERE od.sale_id='$sale_id'

");

?>



<!DOCTYPE html>

<html>

<head>

<title>Receipt</title>

<style>

body{

    margin:0;

    font-family:'Segoe UI';

    background:#f6f1e8;

    color:#4b3b2a;

}



.container{

    max-width:850px;

    margin:40px auto;

    background:white;

    border-radius:25px;

    padding:35px;

    box-shadow:0 15px 40px rgba(0,0,0,0.08);

}



.top{

    display:flex;

    justify-content:space-between;

    align-items:center;

    border-bottom:2px dashed #d8c7aa;

    padding-bottom:20px;

    margin-bottom:25px;

}



.brand{

    display:flex;

    align-items:center;

    gap:15px;

}



.brand img{

    width:70px;

}



.brand h2{

    margin:0;

}



.status{

    background:#4caf50;

    color:white;

    padding:10px 18px;

    border-radius:20px;

    font-size:14px;

}



.info{

    display:grid;

    grid-template-columns:1fr 1fr;

    gap:15px;

    margin-bottom:25px;

}



.box{

    background:#f8f3ea;

    padding:15px;

    border-radius:15px;

}



table{

    width:100%;

    border-collapse:collapse;

}



th,td{

    padding:14px;

    text-align:left;

}



th{

    background:#c8b79e;

}



tr:nth-child(even){

    background:#faf7f1;

}



.total{

    margin-top:25px;

    text-align:right;

    font-size:22px;

    font-weight:bold;

}



.price-summary{

    margin-top:25px;

    width:360px;

    margin-left:auto;

}



.sum-row{

    display:flex;

    justify-content:space-between;

    margin:10px 0;

    font-size:18px;

    color:#6b5843;

}



.price-summary hr{

    border:none;

    border-top:2px dashed #d8c7aa;

    margin:15px 0;

}



.grand-total{

    text-align:right;

    font-size:22px;

    font-weight:bold;

    color:#4b3b2a;

}



.btn-group{

    margin-top:30px;

    display:flex;

    justify-content:center;

    gap:15px;

    flex-wrap:wrap;

}



.btn{

    padding:14px 30px;

    border:none;

    border-radius:30px;

    background:linear-gradient(90deg,#4b3b2a,#7a5a3a);

    color:white;

    cursor:pointer;

    font-size:15px;

    text-decoration:none;

}



.btn:hover{

    opacity:0.9;

}

</style>

</head>



<body>



<div class="container">



<div class="top">

    <div class="brand">

        <img src="icon/logo.png">

        <div>

            <h2>Apotek Keluarga</h2>

            <small>Payment Receipt</small>

        </div>

    </div>



    <div class="status">SUCCESS</div>

</div>



<div class="info">



<div class="box">

<b>Order ID:</b><br>

<?= $data['midtrans_order_id'] ?>

</div>



<div class="box">

<b>Date:</b><br>

<?= $data['created_at'] ?>

</div>



<div class="box">

<b>Customer:</b><br>

<?= $data['customer_name'] ?>

</div>



<div class="box">

<b>Receiver:</b><br>

<?= $data['receiver_name'] ?>

</div>



<div class="box">

<b>No Telp receiver :</b><br>

<?= $data['receiver_phone'] ?>

</div>



<div class="box">

<b>Payment Method:</b><br>

<?= $data['payment_method'] ?? '-' ?>

</div>



<div class="box" style="grid-column:span 2;">

<b>Address:</b><br>

<?= $data['address'] ?>

</div>



</div>



<table>



<tr>

<th>Product</th>

<th>Qty</th>

<th>Price</th>

<th>Total</th>

</tr>



<?php

while($r = mysqli_fetch_assoc($detail)):

$sub = $r['qty'] * $r['price'];

?>



<tr>

<td><?= $r['product_name'] ?></td>

<td><?= $r['qty'] ?></td>

<td>Rp <?= number_format($r['price']) ?></td>

<td>Rp <?= number_format($sub) ?></td>

</tr>



<?php endwhile; ?>



</table>



<div class="price-summary">



    <div class="sum-row">

        <span>Subtotal Product</span>

        <span>

            Rp <?= number_format($data['total'] - ($data['delivery_fee'] ?? 0)) ?>

        </span>

    </div>



    <div class="sum-row">

        <span>Shipping Fee</span>

        <span>

            Rp <?= number_format($data['delivery_fee'] ?? 0) ?>

        </span>

    </div>



    <hr>



    <div class="grand-total">

        Grand Total : Rp <?= number_format($data['total']) ?>

    </div>



</div>



<div class="btn-group">



<?php if($mode == 'admin'): ?>



    <a href="payment_history.php" class="btn">⬅ Track My Order</a>

    <button onclick="window.print()" class="btn">🖨 Print Receipt</button>



<?php else: ?>



    <a href="my_orders.php?order_id=<?= $data['midtrans_order_id'] ?>" class="btn">

        📦 Track My Order

    </a>



    <button onclick="downloadPDF()" class="btn">⬇ Download Receipt</button>



<?php endif; ?>



</div>



</div>



<script>

function downloadPDF(){

    window.print();

}

</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>



<script>



function downloadPDF(){



    const buttons = document.querySelector('.btn-group');

    buttons.style.display = 'none';



    const element = document.querySelector('.container');



    const opt = {

        margin: 0.3,

        filename: 'Receipt_<?php echo $data["midtrans_order_id"]; ?>.pdf',

        image: { type: 'jpeg', quality: 1 },

        html2canvas: { scale: 3 },

        jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }

    };



    html2pdf()

    .set(opt)

    .from(element)

    .save()

    .then(() => {

        buttons.style.display = 'flex';

    });



}

</script>

</script>

</body>

</html>