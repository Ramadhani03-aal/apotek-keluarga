<?php

include "db.php";

/* MONTH FILTER */

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$orderType = $_GET['order_type'] ?? 'all';

$sourceFilter = '';

if($orderType == 'online'){
    $sourceFilter = " AND s.source='customer'";
}
elseif($orderType == 'offline'){
    $sourceFilter = " AND s.source='pos'";
}

if($bulan != ''){

    $filter = "WHERE s.payment_status='success'
               AND MONTH(s.created_at)='$bulan'
               $sourceFilter";

}else{

    $filter = "WHERE s.payment_status='success'
               $sourceFilter";
}

    $query = "

    SELECT

        s.*,

        COALESCE(u.name, s.customer_name) AS final_name,
        GROUP_CONCAT(i.product_name SEPARATOR ', ') AS products,
        GROUP_CONCAT(od.qty SEPARATOR ', ') AS quantities

    FROM sales s
    LEFT JOIN users u ON s.user_id = u.id
    JOIN order_detail od ON s.id = od.sale_id
    JOIN inventory i ON od.product_id = i.id

    $filter
    GROUP BY s.id
    ORDER BY s.id DESC
    ";

    $sales = mysqli_query($conn, $query);


    $nama_bulan = [

        "01"=>"Januari","02"=>"Februari","03"=>"Maret",

        "04"=>"April","05"=>"Mei","06"=>"Juni",

        "07"=>"Juli","08"=>"Agustus","09"=>"September",

        "10"=>"Oktober","11"=>"November","12"=>"Desember"

    ];


$tahun = date('Y'); 

/* EXPORT EXCEL */

if(isset($_GET['export']) && $_GET['export'] == 'excel'){


    $getYear = mysqli_fetch_assoc(mysqli_query($conn, "

        SELECT YEAR(created_at) as tahun FROM sales 

        ".($bulan ? "WHERE MONTH(created_at)='$bulan'" : "")." 

        LIMIT 1

    "));


    $tahun = $getYear['tahun'] ?? date('Y');



    /* NAME FILE */

    if($bulan != '' && isset($nama_bulan[$bulan])){

        $namaFile = "monitoring_orders_" . $nama_bulan[$bulan] . "_" . $tahun;

    }else{

        $namaFile = "monitoring_orders_semua_bulan_" . $tahun;

    }

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=$namaFile.xls");

    echo "<table border='1'>

    <tr>
        <th>ID</th>
        <th>Customer</th>
        <th>Products</th>
        <th>Qty</th>
        <th>Payment</th>
        <th>Total</th>
        <th>Date</th>
        <th>Order Type</th>

    </tr>";

    while($row = mysqli_fetch_assoc($sales)){

        echo "<tr>

        <td>{$row['id']}</td>
        <td>{$row['name']}</td>
        <td>{$row['products']}</td>
        <td>{$row['quantities']}</td>
        <td>{$row['payment_method']}</td>
        <td>{$row['total']}</td>
        <td>{$row['created_at']}</td>
        <td>{$row['source']}</td>

        </tr>";

    }

    echo "</table>";

    exit;

}


$nama_bulan = [

    "01"=>"Januari","02"=>"Februari","03"=>"Maret",

    "04"=>"April","05"=>"Mei","06"=>"Juni",

    "07"=>"Juli","08"=>"Agustus","09"=>"September",

    "10"=>"Oktober","11"=>"November","12"=>"Desember"

];

?>

<!DOCTYPE html>

<html>

<head>

<title>Monitoring Orders</title>

<style>

html, body { height:100%; }

body {

    margin:0;

    font-family:'Segoe UI';

    color:#4b3b2a;

    background: url('image/bg.png') no-repeat center center;

    background-size: cover;

}

body::before {

    content:"";

    position:fixed;

    inset:0;

    background: rgba(255,255,255,0.25);

    z-index:0;

}

.topbar, .container { position:relative; z-index:1; }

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
    width:50px;   
    height:auto;
}

.header-print h2{
    margin:0;
    font-family:'Playfair Display', serif;
    font-size:22px;   
    font-weight:600;
    color:#4b3b2a;
}
.container { padding:20px; }

.card {
    background: rgba(230,216,195,0.75);
    padding:25px;
    border-radius:20px;

}

.header-row {
    display:flex;
    justify-content:space-between;
    align-items:center;

}

h3 {
    font-size:22px;
    margin-bottom:5px;
}

p {
    font-size:14px;
    color:#7a6a58;

}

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

}

.back-btn {

    padding: 0 12px;

    height: 40px;

    font-size: 14px;

    border-radius: 12px;

    width: fit-content;

    min-width: 70px;

}

.dropdown { position:relative; }

.dropdown-btn {

    background:linear-gradient(90deg, #4b3b2a, #7a5a3a);

    color:white;

    height:40px;

    padding:0 15px;

    display:flex;

    align-items:center;

    justify-content:space-between;

    border-radius:12px;

    cursor:pointer;

    min-width:100px;

    justify-content:center;

    gap:8px;

}

.dropdown-content {

    display:none;

    position:absolute;

    top:45px;

    width:100%;

    background:#faf7f2;

    border-radius:12px;

    box-shadow:0 5px 15px rgba(0,0,0,0.15);

}

.dropdown-content div {

    padding:10px;

    cursor:pointer;

}

.dropdown-content div:hover {

    background:#a8895f;

    color:white;

}

.show { display:block; }

.action-group {

    display:flex;

    gap:10px;

    align-items:center;

}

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

    color:#fff;

    font-weight:600;

    padding:12px 15px;

    font-size:13px;

}

td {

    background:#fff;

    padding:16px;

}

tr {

    box-shadow:0 4px 10px rgba(0,0,0,0.05);

}

tr td:first-child {

    border-radius:14px 0 0 14px;

    border-left:5px solid #c8b79e;

    font-weight:600;

}

tr td:last-child {

    border-radius:0 14px 14px 0;

}

tr:hover td {

    background:#f9f6f1;

}


.payment {

    padding:6px 12px;

    border-radius:20px;

    font-size:12px;

    font-weight:600;

}

.pay-ewallet { background:#e6f4ea; color:#2e7d32; }

.pay-qris { background:#e3f2fd; color:#1565c0; }

.pay-bank { background:#fbe9e7; color:#d84315; }
.pay-cash {background:#fff3cd; color:#856404;
}

.total {

    font-weight:700;

    font-size:15px;

}

.badge {

    padding:5px 12px;

    border-radius:20px;

    font-size:12px;

    background:#4b3b2a;

    color:white;

}

.print-header { display:none; }

.report-select{
    height:40px;
    padding:0 20px;
    border:none;
    border-radius:12px;
    background:linear-gradient(90deg, #4b3b2a, #7a5a3a);
    color:white;
    font-weight:600;
    cursor:pointer;
    min-width:180px;
    appearance:none;
    -webkit-appearance:none;
}

.report-select option{
    background:white;
    color:#4b3b2a;
}

.driver-popup{
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.45);
    display:none;
    justify-content:center;
    align-items:center;
    z-index:999999;
    padding:20px;
}

.driver-modal{
    width:700px;
    max-width:100%;
    background:#fffdf9;
    border-radius:26px;
    padding:30px;
    box-sizing:border-box;
    box-shadow:0 20px 45px rgba(0,0,0,.18);
    animation:popupFade .25s ease;
}

.driver-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.driver-header h2{
    margin:0;
    color:#4b3b2a;
    font-size:28px;
    font-weight:700;
}

.driver-header span{
    font-size:30px;
    cursor:pointer;
    color:#7a6a58;
}

@keyframes popupFade{
    from{
        opacity:0;
        transform:translateY(20px);
    }
    to{
        opacity:1;
        transform:translateY(0);
    }
}

.assign-driver-btn{
    border:none;
    background:linear-gradient(135deg,#b94a48,#9f3e3c);
    color:#fff;
    height:34px;
    padding:0 16px;
    border-radius:10px;
    cursor:pointer;
    font-size:12px;
    font-weight:600;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    white-space:nowrap;
    transition:.2s;
    box-shadow:0 3px 10px rgba(159,62,60,.18);
}

.assign-driver-btn:hover{
    background:linear-gradient(135deg,#c75452,#a74644);
    transform:translateY(-1px);
    box-shadow:0 6px 14px rgba(159,62,60,.25);
}

.assign-driver-btn:active{
    transform:scale(.98);
}

.driver-header h2{
    margin:0;
    color:#4b3b2a;
    font-size:25px;
    font-weight:700;
    display:flex;
    align-items:center;
    gap:16px;
    letter-spacing:-0.5px;
}

.delivery-icon{
    width:50px;
    height:50px;
    object-fit:contain;
    background:#f5ede3;
    padding:12px;
    border-radius:50%;
    box-shadow:
        0 4px 14px rgba(139,107,74,.12),
        inset 0 1px 1px rgba(255,255,255,.8);
}

.driver-card{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:20px;
    border:1px solid #eee;
    border-radius:18px;
    margin-bottom:15px;
    background:#fff;
    transition:.2s;
}

.driver-card:hover{
    box-shadow:0 8px 20px rgba(0,0,0,.08);
}

.driver-info h3{
    margin:0 0 8px;
    color:#4b3b2a;
    font-size:19px;
}

.driver-info p{
    margin:0;
    color:#7a6a58;
    font-size:14px;
}

.assign-btn{
    border:none;
    background:linear-gradient(135deg,#9b3f48,#7e3138);
    color:#fff;
    height:38px;
    padding:0 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:13px;
    font-weight:600;
    transition:.2s;
}

.assign-btn:hover{
    transform:translateY(-1px);
}

/* PRINT MODE */

@media print {


    .header-row {

        display:none !important;

    }

    body {

        background:white !important;

        color:black;

        font-size:16px; 

    }

    body::before { display:none; }

    .topbar,

    .btn,

    .dropdown { display:none !important; }

    .card {

        background:white !important;

        box-shadow:none !important;

        padding:0 !important;

    }

    .container { padding:0 !important; }

    .print-header {

        display:block !important;

        text-align:center;

        margin-bottom:20px;

    }

    table {

        border-collapse:collapse !important;

        width:100%;

        font-size:14px; 

    }

    th, td {

        border:1px solid #000 !important;

        padding:6px !important;

        background:white !important;

        color:black !important;

    }

    .badge,

    .payment {

        background:none !important;

        color:black !important;

        padding:0 !important;

    }

}

@page {

    size: auto;

    margin: 10mm;

}


</style>

</head>

<body>

<div class="topbar">

    <div class="header-print">

        <img src="icon/logo.png" class="logo">

        <h2>Apotek Keluarga - Admin</h2>

    </div>

</div>


    <div class="container">

    <div class="card">

    <div class="header-row">

    <div class="header-left">

        <a href="dashboard.php" class="btn back-btn">← Back</a>

        <h3>Monitoring Orders</h3>

    </div>

    <div class="action-group">

         <a href="payment_history.php" class="btn">Payment History</a>
       <div class="dropdown">
    <div class="dropdown-btn" onclick="toggleOrderDropdown()">
        <?=
            $orderType=='online' ? 'Online Orders' :
            ($orderType=='offline' ? 'Offline Orders' : 'All Orders')
        ?> ▾
    </div>

    <div class="dropdown-content" id="orderDropdown">
        <div onclick="selectOrder('all')">All Orders</div>
        <div onclick="selectOrder('online')">Online Orders</div>
        <div onclick="selectOrder('offline')">Offline Orders</div>
    </div>
</div>

        <form method="GET">

            <div class="dropdown">

                <div class="dropdown-btn" onclick="toggleDropdown()">

                    <?= $bulan ? $nama_bulan[$bulan] : 'Semua Bulan' ?> ▾

                </div>

                <div class="dropdown-content" id="dropdownMenu">

                    <div onclick="selectBulan('')">Semua Bulan</div>

                    <?php foreach($nama_bulan as $k=>$v): ?>

                        <div onclick="selectBulan('<?= $k ?>')"><?= $v ?></div>

                    <?php endforeach; ?>

                </div>

                <input type="hidden" name="bulan" id="bulanInput" value="<?= $bulan ?>">

            </div>

        </form>

        <button class="btn" onclick="window.print()">Print</button>
        <a href="?export=excel&bulan=<?= $bulan ?>" class="btn">Excel</a>

    </div>

</div>

<p>Total transaksi: <?= mysqli_num_rows($sales) ?></p>

<div class="print-header">

    <h2>Laporan Monitoring Orders</h2>

    <p>Periode: <?= $bulan ? $nama_bulan[$bulan] : 'Semua Bulan' ?></p>

</div>

<table>

<tr>

    <th>ID</th>

    <th>Customer Name</th>

    <th>Products</th>

    <th>Qty</th>

    <th>Payment</th>

    <th>Total</th>

    <th>Date</th>

    <th>Order Type</th>

    <th>Action</th>

</tr>

<?php while($row = mysqli_fetch_assoc($sales)): ?>

    <?php
    $products = explode(', ', $row['products']);
    $qtys = explode(', ', $row['quantities']);

    ?>

<tr>

<td>#<?= $row['id'] ?></td>

<td><?= $row['final_name'] ?></td>


<td>

<?php if(count($products) == 1): ?>

    <?= $products[0] ?> (<?= $qtys[0] ?>)

<?php else: ?>

    <?php for($i=0;$i<count($products);$i++): ?>

        • <?= $products[$i] ?> (<?= $qtys[$i] ?>)<br>

    <?php endfor; ?>

<?php endif; ?>

</td>


<td><?= array_sum($qtys) ?></td>

<td>

<?php

$pay = strtolower($row['payment_method']);

$class = 'pay-bank';

if($pay == 'e-wallet') $class = 'pay-ewallet';

elseif($pay == 'qris') $class = 'pay-qris';
elseif($pay == 'cash') $class = 'pay-cash';


?>

<span class="payment <?= $class ?>">

<?= $row['payment_method'] ?>

</span>

</td>


<td class="total">

Rp <?= number_format($row['total'],0,',','.') ?>

</td>


<td><?= date("d/m/Y H:i", strtotime($row['created_at'])) ?></td>


<td>

<?php

$src = strtolower($row['source'] ?? '');

if($src == 'pos'){
    $label = 'Walk-in Customer';
    $color = 'background:#fff3cd; color:#856404;';
}else{
    $label = 'Online Order';
    $color = 'background:#e8f5e9; color:#2e7d32;';
}

?>

<span class="badge" style="<?= $color ?>">

    <?= $label ?>

</span>

</td>

<td>

<?php if(
    $src == 'customer'
    && empty($row['driver_id'])
): ?>

    <button
        class="assign-driver-btn"
        onclick="openDriverPopup(<?= $row['id'] ?>)">
        Assign Driver
    </button>

<?php elseif(!empty($row['driver_name'])): ?>

    <span style="
        color:#2e7d32;
        font-weight:600;
        font-size:13px;
    ">
        Assigned to <?= htmlspecialchars($row['driver_name']) ?>
    </span>

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>


</table>

</div>

</div>


<script>

function toggleDropdown(){

document.getElementById("dropdownMenu").classList.toggle("show");

}


function selectBulan(val){

document.getElementById("bulanInput").value=val;

document.forms[0].submit();

}


window.onclick = function(e){

    if(!e.target.closest('.dropdown')){
        document
            .querySelectorAll('.dropdown-content')
            .forEach(el => el.classList.remove('show'));
    }

}
function toggleOrderDropdown(){
    document.getElementById("orderDropdown")
            .classList.toggle("show");
}

function selectOrder(val){
    const bulan =
        document.getElementById("bulanInput").value;

    window.location =
        '?bulan=' + bulan +
        '&order_type=' + val;
}

let currentOrderId = 0;

function openDriverPopup(orderId){

    currentOrderId = orderId;

    document.getElementById('driverPopup')
        .style.display = 'flex';

    document.getElementById('driverList')
        .innerHTML = 'Loading drivers...';

    fetch('get_available_drivers.php')
    .then(res => res.text())
    .then(data => {
        document.getElementById('driverList')
            .innerHTML = data;
    });
}

function closeDriverPopup(){

    document.getElementById('driverPopup')
        .style.display = 'none';
}

function assignDriver(driverId, driverName){

    fetch('assign_driver.php',{

        method:'POST',

        headers:{
            'Content-Type':
            'application/x-www-form-urlencoded'
        },

        body:
            'order_id=' +
            encodeURIComponent(currentOrderId) +
            '&driver_id=' +
            encodeURIComponent(driverId) +
            '&driver_name=' +
            encodeURIComponent(driverName)

    })
    .then(res => res.text())
    .then(data => {

        if(data.trim() == 'success'){

            closeDriverPopup();

            location.reload();
        }
        else{
            alert(data);
        }

    })
    .catch(err => {
        console.log(err);
        alert('Failed to assign driver.');
    });
}

</script>

<div id="driverPopup" class="driver-popup">

    <div class="driver-modal">

        <div class="driver-header">

            <h2>
                <img src="icon/Delivery.png" class="delivery-icon">
                Available Drivers
            </h2>

            <span onclick="closeDriverPopup()">
                ✕
            </span>

        </div>

        <div id="driverList">

            Coming soon...

        </div>

    </div>

</div>

</body>

</html>

