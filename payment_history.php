<?php

include "db.php";



$data = mysqli_query($conn, "

SELECT s.*, COALESCE(u.name, s.customer_name) AS final_name

FROM sales s

LEFT JOIN users u ON s.user_id = u.id

WHERE s.source='customer'

ORDER BY s.id DESC

");

?>



<!DOCTYPE html>

<html>

<head>

<title>Payment History</title>



<style>

body {

    margin:0;

    font-family:'Segoe UI';

    color:#4b3b2a;

    background:#f5efe6;

}



/* TOPBAR SAMA KAYA MONITORING */

.topbar{
    display:flex;
    align-items:center;
    padding:16px 28px;
    background:#c8b79e;
    width:100%;
}

.header-print{
    display:flex;
    align-items:center;
    gap:16px;
}

.logo{
    width:50px;   /* sebelumnya 48px */
    height:auto;
}

.header-print h2{
    margin:0;
    font-family:'Playfair Display', serif;
    font-size:22px;   /* sebelumnya 18px */
    font-weight:600;
    color:#4b3b2a;
}



/* CONTAINER */

.container {

    padding:20px;

}



.card {

    background: rgba(230,216,195,0.75);

    padding:25px;

    border-radius:20px;

}



/* BUTTON SAMA KAYA MONITORING */

.btn {

    background:linear-gradient(90deg, #4b3b2a, #7a5a3a);

    color:white;

    padding:0 20px;

    height:40px;

    border:none;

    border-radius:12px;

    cursor:pointer;

    display:flex;

    align-items:center;

    text-decoration:none;

    width:fit-content;

    font-weight:500;

}



.summary {

    margin-top:18px;

    font-size:14px;

    color:#7a6a58;

    font-weight:600;

}



/* TABLE */

table {

    width:100%;

    border-collapse:separate;

    border-spacing:0 10px;

    margin-top:20px;

    font-size:14px;

}



th {

    text-align:left;

    background:#8b6b4a;

    color:white;

    font-weight:600;

    padding:12px 15px;

    font-size:13px;

}



th:first-child {

    border-radius:14px 0 0 14px;

}



th:last-child {

    border-radius:0 14px 14px 0;

}



td {

    background:white;

    padding:14px;

    box-shadow:0 4px 10px rgba(0,0,0,0.03);

}



tr td:first-child {

    border-radius:14px 0 0 14px;

    font-weight:600;

    border-left:5px solid #c8b79e;

}



tr td:last-child {

    border-radius:0 14px 14px 0;

}



tr:hover td {

    background:#f9f6f1;

}



/* BADGES */

.badge {

    padding:6px 12px;

    border-radius:20px;

    font-size:12px;

    font-weight:600;

}



.qris {

    background:#e3f2fd;

    color:#1565c0;

}



.cash {

    background:#fbe9e7;

    color:#d84315;

}



.pending {

    background:#fff3cd;

    color:#856404;

}



.success {

    background:#e8f5e9;

    color:#2e7d32;

}



.failed {

    background:#ffd8dc;

    color:#b42318;

}



.amount {

    font-weight:700;

    font-size:15px;

}



/* RECEIPT BTN */

.receipt-btn {

    background:linear-gradient(90deg, #4b3b2a, #7a5a3a);

    color:white;

    padding:9px 16px;

    border-radius:10px;

    text-decoration:none;

    font-size:12px;

    font-weight:600;

}



.empty {

    text-align:center;

    padding:30px;

    color:#999;

}
@media screen and (max-width:768px){

    .topbar{
        height:86px;
        display:flex;
        justify-content:center;
        align-items:center;
        padding:14px 18px;
    }

    .logo{
        width:50px;
    }

    .header-print h2{
        font-size:17px;
        text-align:center;
        line-height:1.2;
    }

    .container{
        padding:15px;
    }
}

</style>

</head>



<body>



<!-- TOPBAR -->

<div class="topbar">

    <div class="header-print">

        <img src="icon/logo.png" class="logo">

        <h2>Apotek Keluarga - Admin</h2>

    </div>

</div>



<div class="container">

<div class="card">



<a href="monitoringOrders.php" class="btn">← Back</a>



<div class="summary">

    Total transaksi: <?= mysqli_num_rows($data) ?>

</div>



<table>

<tr>

    <th>ID</th>

    <th>Customer Name</th>

    <th>Payment</th>

    <th>Total</th>

    <th>Status</th>

    <th>Date</th>

    <th>Action</th>

</tr>



<?php if(mysqli_num_rows($data) > 0): ?>

<?php while($row = mysqli_fetch_assoc($data)): ?>



<?php

$status = strtolower($row['payment_status']);



if($status == 'success'){

    $statusClass = 'success';

}elseif($status == 'failed'){

    $statusClass = 'failed';

}else{

    $statusClass = 'pending';

}



$payment = strtolower($row['payment_method']);



if($payment == 'qris'){

    $paymentClass = 'qris';

}else{

    $paymentClass = 'cash';

}

?>



<tr>

    <td>#<?= $row['id'] ?></td>

    <td><?= $row['final_name'] ?></td>



    <td>

        <span class="badge <?= $paymentClass ?>">

            <?= strtoupper($row['payment_method']) ?>

        </span>

    </td>



    <td class="amount">

        Rp <?= number_format($row['total'],0,',','.') ?>

    </td>



    <td>

        <span class="badge <?= $statusClass ?>">

            <?= strtoupper($status) ?>

        </span>

    </td>



    <td><?= date("d/m/Y H:i", strtotime($row['created_at'])) ?></td>



    <td>

        <a href="receipt.php?order_id=<?= $row['midtrans_order_id'] ?>&mode=admin"

           class="receipt-btn"

           target="_blank">

           Receipt

        </a>

    </td>

</tr>



<?php endwhile; ?>

<?php else: ?>

<tr>

    <td colspan="7" class="empty">No payment history found</td>

</tr>

<?php endif; ?>



</table>



</div>

</div>



</body>

</html>