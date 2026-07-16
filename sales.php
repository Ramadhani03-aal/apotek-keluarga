<?php
session_start();
include 'driver_block.php';
include "db.php";
include "midtrans_config.php";

if(!isset($_SESSION['employee'])){
    header("Location: login.php");
    exit;
}

$user = $_SESSION['employee'];

$page = basename($_SERVER['PHP_SELF']);


date_default_timezone_set('Asia/Jakarta');

$method = $_POST['method'] ?? 'Cash';
$products = [];
$query = @mysqli_query($conn, "SELECT id, product_name AS name, price, stock FROM inventory");
if($query){
    while($row = mysqli_fetch_assoc($query)){
        $products[] = $row;
    }
}


$receipt = null;
$snapToken = null;
if(isset($_POST['payment'])){

    $cashier = $_SESSION['employee']['name'] ?? 'Admin';
    $customer = !empty($_POST['customer']) ? $_POST['customer'] : 'Umum';
    $method = $_POST['method'] ?? 'Cash';

    $product_names = $_POST['product_name'] ?? [];
    $prices = $_POST['price'] ?? [];
    $quantities = $_POST['quantity'] ?? [];

    // ================= HITUNG TOTAL =================
    $total = 0;
    $details = [];

    foreach($product_names as $i => $name){
        $q = (int)$quantities[$i];
        $p = (int)$prices[$i];

        if($q > 0 && $p > 0){
            $subtotal = $p * $q;
            $total += $subtotal;

            $details[] = [
                "name"=>$name,
                "qty"=>$q,
                "price"=>$p
            ];
        }
    }
    foreach($details as $d){

    $name = $d['name'];
    $qty = $d['qty'];

    $check = mysqli_query($conn,"
        SELECT stock FROM inventory
        WHERE product_name='$name'
    ");

    $item = mysqli_fetch_assoc($check);

    if(!$item || $item['stock'] < $qty){
        echo "<script>alert('Stock for $name is not enough!'); window.history.back();</script>";
        exit;
    }
}

    // ================= VALIDASI CASH =================
    $amount_paid = ($method == 'Cash') ? ($_POST['amount_paid'] ?? 0) : 0;

    if($method == 'Cash' && $amount_paid < $total){
        echo "<script>alert('Uang tidak cukup!'); window.history.back();</script>";
        exit;
    }

    // ================= ORDER ID =================
    $midtrans_order_id = "POS-" . time();

    // ================= INSERT SALES =================
    mysqli_query($conn,"
        INSERT INTO sales (
            customer_name,
            total,
            payment_method,
            payment_status,
            source,
            midtrans_order_id,
            created_at
        ) VALUES (
            '$customer',
            '$total',
            '$method',
            '".($method=='Cash'?'success':'pending')."',
            'pos',
            '$midtrans_order_id',
            NOW()
        )
    ");

    $sale_id = mysqli_insert_id($conn);

    // ================= DETAIL + STOCK =================
    foreach($details as $d){

        $name = $d['name'];
        $qty  = $d['qty'];
        $price = $d['price'];

        $get = mysqli_query($conn,"SELECT id FROM inventory WHERE product_name='$name'");
        $prod = mysqli_fetch_assoc($get);

        if(!$prod) continue;

        $pid = $prod['id'];

        mysqli_query($conn,"
            INSERT INTO order_detail (sale_id, product_id, qty, price)
            VALUES ('$sale_id','$pid','$qty','$price')
        ");

        if($method == 'Cash'){
            mysqli_query($conn,"
                UPDATE inventory
                SET stock = stock - $qty
                WHERE id='$pid' AND stock >= $qty
            ");
        }
    }

    // ================= MIDTRANS =================
    if($method != 'Cash'){

        $params = [
            'transaction_details' => [
                'order_id' => $midtrans_order_id,
                'gross_amount' => $total
            ],
            'customer_details' => [
                'first_name' => $customer
            ]
        ];

        $snapToken = \Midtrans\Snap::getSnapToken($params);
    }

    // ================= CASH RECEIPT =================
    if($method == 'Cash'){
        $receipt = [
            "id"=>$sale_id,
            "customer"=>$customer,
            "details"=>$details,
            "total"=>$total,
            "method"=>$method,
            "paid"=>$amount_paid,
            "change"=>$amount_paid - $total,
            "date"=>date("Y-m-d"),
            "cashier"=>$cashier
        ];
    }
    
}
if(isset($_GET['success']) && isset($_GET['order_id'])){

    $order_id = $_GET['order_id'];

    $q = mysqli_query($conn,"
        SELECT * FROM sales
        WHERE midtrans_order_id='$order_id'
    ");

    $data = mysqli_fetch_assoc($q);

    if($data){

        $sale_id = $data['id'];

        // ambil detail
        $qd = mysqli_query($conn,"
            SELECT od.*, i.product_name 
            FROM order_detail od
            JOIN inventory i ON od.product_id = i.id
            WHERE od.sale_id='$sale_id'
        ");

        $details = [];
        while($d = mysqli_fetch_assoc($qd)){
            $details[] = [
                "name"=>$d['product_name'],
                "qty"=>$d['qty'],
                "price"=>$d['price']
            ];
        }

        // update status jadi success
        mysqli_query($conn,"
            UPDATE sales SET payment_status='success'
            WHERE id='$sale_id'
        ");

        // 🔥 ini bikin tampil seperti CASH
        $receipt = [
            "id"=>$sale_id,
            "customer"=>$data['customer_name'],
            "details"=>$details,
            "total"=>$data['total'],
            "method"=>$data['payment_method'],
            "paid"=>$data['total'],
            "change"=>0,
            "date"=>date("Y-m-d"),
            "cashier"=>$_SESSION['employee']['name'] ?? 'Admin'
        ];
    }
}
?>


<!DOCTYPE html>
<html>
<head><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>sales</title>

<script src="https://app.sandbox.midtrans.com/snap/snap.js"
data-client-key="Mid-client-oCQsU_DS6xdsLiCZ"></script>
<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}


/* ===== GLOBAL ===== */
body {
    font-family:'Segoe UI';
    background: url('image/bg.png') no-repeat center/cover;
    color:#4b3b2a;
    font-size: 14px;
}


body::before {
    content:"";
    position:fixed;
    inset:0;
    background: rgba(255,255,255,0.25);
    z-index:-1;
}


.topbar, .container { position:relative; z-index:1; }
.topbar{    display:flex;    justify-content:space-between;    align-items:center;    padding:10px 24px;    background:#c8b79e;    width:100%;}.brand{    display:flex;    align-items:center;    gap:10px;    margin-left:0;}
.brand img{    width:48px;}.brand h2{    margin:0;    font-family:'Playfair Display', serif;    font-size:18px;    font-weight:600;    color:#4b3b2a;}

.menu{    display:flex;    gap:20px;    justify-content:flex-end;    align-items:center;    margin-left:auto;}

.menu-item{    display:flex;    flex-direction:column;    align-items:center;    justify-content:center;    text-decoration:none;    color:#4b3b2a;    width:68px;    height:68px;    font-size:14px;    gap:6px;    border-radius:18px;    transition:0.3s;    padding:0;}
.menu-item img{    width:22px;    height:22px;    object-fit:contain;}
.menu-item:hover{    background:#a89272;}.menu-item.active{    background:#b8a589;    border-radius:20px;}


/* ===== LAYOUT ===== */
.container{
    display:flex;
    gap:10px;
    padding:15px;
    align-items:flex-start;
}

.left { flex:1.7; }
.right { flex:1; }
.card {
    background: rgba(232,220,202,0.9);
    padding:18px 20px;
    border-radius:18px;
    margin-bottom:12px;
    box-shadow:0 4px 12px rgba(75,59,42,0.05);
}

.right h3{
    margin-bottom:18px;
}
.right label{
    display:block;
    margin-top:12px;
    margin-bottom:8px;
}

.right select{
    margin-bottom:10px;
}
.right .btn{
    margin-top:10px;
}

.btn:disabled{
    background: #a99983 !important;
    color: rgba(255,255,255,0.8);
    opacity: 1;
    cursor: not-allowed;
}

/* ===== FORM ===== */
h3 {
    font-size:22px;
    margin-bottom:15px;
}
.selected-title {
    font-size:18px !important;
    margin-top:30px !important;
    margin-bottom:15px !important;
}


label {
    margin-top:8px;
    margin-bottom:3px;
    font-size:16px;
}


input, select {
    width:100%;
    height:40px;
    padding:0 12px;
    border-radius:12px;
    border:1px solid rgba(75,59,42,0.2);
    background: rgba(255,255,255,0.4);
    margin-bottom:4px;
}


/* ===== GRID ===== */
.row-custom {
    display:flex;
    gap:12px;
    margin-bottom:12px;
    flex-wrap:wrap;
}


.row-input{
    display:flex;
    gap:12px;
    align-items:flex-end;
    margin-top:10px;
}


.row-input .field{
    flex:1;
    display:flex;
    flex-direction:column;
}


/* OPTIONAL BIAR PROPORSI BAGUS */
.row-input .field:nth-child(1){
    flex:1;
}
.row-input .field:nth-child(2){
    flex:0.7;
}
.row-input .field:nth-child(3){
    flex:1.2;
}


.left-field { flex:1; }
.right-field { flex:2; }


/* ===== BUTTON ===== */
.btn {
    width:100%;
    padding:12px;
    border:none;
    border-radius:20px;
    background:linear-gradient(90deg,#4b3b2a,#7a5a3a);
    color:white;
    font-weight:600;
}


.btn-add-small{
    min-width:45px;
    height:40px;
    border:none;
    border-radius:12px;
    background:#8a6745;
    color:white;
    font-size:18px;
    transition:0.2s;
}


.btn-add-small:hover{
    background:#a07a54;
}

.remove-btn{
    background:#b05a5a;
    color:#fff;
    border:none;
    padding:12px 24px;
    border-radius:14px;
    cursor:pointer;
    margin-top:8px;
    margin-bottom:28px;
    transition:all .2s ease;
}

.remove-btn:hover{
    background:#974b4b;
    transform:translateY(-1px);
}

.cart-table{
    margin-top:10px;
    background: rgba(255,255,255,0.4);
    border-radius:10px;
    padding:5px 10px;
}


.cart-row {
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:12px 8px;
    border-bottom:1px solid rgba(0,0,0,0.08);
}


.cart-name{
    flex:2;
    font-weight:600;
    font-size:18px;
    color:#4b3b2a;
}


.qty-box {
    flex:1;
    display:flex;
    justify-content:center;
    align-items:center;
    gap:8px;
}


.cart-subtotal{
    flex:1;
    text-align:right;
    font-weight:700;
    font-size:16px;
    color:#4b3b2a;
}


.delete-btn {
    width:30px;
    text-align:center;
    cursor:pointer;
}


.cart-row:last-child{
    border-bottom:none;
}


.empty{
    text-align:center;
    padding:60px 20px;
    margin-top:10px;
}


/* ===== FOOTER ===== */
.cart-footer{
    margin-top:24px;
    margin-bottom:0;
    padding:18px 24px;
    background: linear-gradient(135deg, #a98a67, #e0d2bf);
    color:#4b3b2a;
    border-radius:20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    font-size:20px;
    min-height:70px;
}

#footerTotal{
    font-size:28px;
    font-weight:700;
}

#footerItems{
    font-size:20px;
}


/* ===== TOTAL ===== */
#grandTotal{
    display:block;
    margin-top:10px;
    font-size:20px;
    font-weight:bold;
}


.autocomplete {
    position: relative;
    z-index: 1000;
}


.dropdown{
    position:absolute;
    top:100%;
    left:0;
    right:0;
    background:#fff;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
    z-index:2000;
    max-height:180px;
    overflow-y:auto;
}


.dropdown-item{
    padding:10px;
    cursor:pointer;
    font-size:14px;
}


.dropdown-item:hover{
    background:#f3eee8;
}


.nota{
    background:#ffffff;
    width:320px;
    margin:20px auto;
    padding:20px;
    border-radius:8px;
    box-shadow:0 4px 12px rgba(0,0,0,0.15);
    color:#000;
    font-family:Courier New, monospace;
    line-height:1.5;
}


.nota hr{
    border:none;
    border-top:1px dashed #999;
    margin:10px 0;
}


.nota .row{
    display:flex;
    justify-content:space-between;
    margin:4px 0;
}


.nota img{
    width:55px;
    margin-bottom:8px;
}


.nota small{
    color:#555;
}


.nota .btn{
    margin-top:15px;
}


/* ===== BUTTON PLUS MINUS QTY ===== */
.qty-btn{
    width:28px;
    height:28px;
    border:none;
    border-radius:50%;
    background:linear-gradient(145deg,#9b7653,#b88b63);
    color:white;
    font-size:17px;
    font-weight:bold;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
    transition:0.2s ease;
    box-shadow:0 3px 8px rgba(75,59,42,0.12);
}


.qty-btn:hover{
    background:linear-gradient(145deg,#b88b63,#c99a72);
    transform:translateY(-1px);
}


.qty-btn:active{
    transform:scale(0.93);
}


.qty-box span{
    min-width:28px;
    text-align:center;
    font-weight:600;
    font-size:16px;
    color:#4b3b2a;
}


@media print {
    body{
        background:#fff !important;
    }


    body *{
        visibility:hidden;
    }

    .nota, .nota *{
        visibility:visible;
    }
    .nota{
        position:absolute;
        left:0;
        top:0;
        width:300px;
        box-shadow:none;
        border-radius:0;
        margin:0;
    }


    .btn{
        display:none !important;
    }
}


/* ================= FIX DROPDOWN ================= */
.container,
.left,
.right,
.card {
    overflow: visible !important;
}


.dropdown{
    z-index: 99999 !important;
}


.dropdown,
.dropdown * {
    pointer-events: auto;
}


.autocomplete{
    position: relative;
    z-index: 99999;
}


.delete-item-btn{
    background:#7a5a3a;
    color:white;
    border:none;
    padding:8px 14px;
    border-radius:10px;
    cursor:pointer;
}


.delete-item-btn:hover{
    background:#5d4228;
}


/* popup */
.popup-box{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.45);
    z-index:9999;
    justify-content:center;
    align-items:center;
}
.popup-content{
    background:#f4efe7;
    padding:35px;
    width:420px;
    border-radius:22px;
    text-align:center;
}
.popup-content h2{
    color:#4b3b2a;
    margin-bottom:25px;
}
.popup-buttons{
    display:flex;
    justify-content:center;
    gap:15px;
}
.popup-buttons button{
    background:#7a5a3a;
    color:white;
    border:none;
    padding:12px 28px;
    border-radius:14px;
    cursor:pointer;
}
.trash-icon{
    width:38px;
    height:38px;
    cursor:pointer;
    object-fit:contain;
    transition:0.2s;
    margin-left:8px;
}


.trash-icon:hover{
    transform:scale(1.15);
}
.mobile-bottom-nav{
    display:none;
}

.qty-input-wrapper{
    display:flex;
    align-items:center;
    gap:8px;
}

.qty-input-wrapper .qty-input{
    flex:1;
    text-align:center;
    margin:0;
}

.qty-btn{
    width:40px;
    height:40px;
    border:none;
    border-radius:10px;
    background:#8a6745;
    color:white;
    font-size:20px;
    font-weight:bold;
    cursor:pointer;
}

.qty-btn:hover{
    background:#a07a54;
}

#changeBox{
    display:none;
}

@media screen and (max-width:768px){

    html, body{
        width:100%;
        overflow-x:hidden;
    }

body{
    padding-top:86px;
    padding-bottom:88px;
}

.topbar{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    z-index:9999;

    height:86px;
    display:flex;
    flex-direction:row;
    align-items:center;
    justify-content:center;
    padding:14px 18px;
    background:#c8b79e;
}

.brand{
    width:100%;
    justify-content:center;
    gap:10px;
}


.brand img{
    width:42px;
}

.brand h2{
    font-size:15px;
    text-align:center;
}

.menu{
    display:none;
}

    .menu-item{
        width:100%;
        height:58px;
        min-width:unset;
        border-radius:16px;
        gap:3px;
        font-size:9px;
    }

    .menu-item img{
        width:15px;
        height:15px;
    }

    .menu-item span,
    .menu-item p{
        font-size:9px;
        line-height:1.1;
        text-align:center;
    }

    .menu-item:hover{
        transform:none;
    }

    /* LAYOUT */
    .container{
        flex-direction:column;
        padding:12px;
        gap:14px;
    }

    .left,
    .right{
        width:100%;
        flex:none;
    }

    .left{ order:1; }
    .right{ order:2; }

    .card{
        padding:16px;
        border-radius:18px;
    }

    h3{
        font-size:20px;
        margin-bottom:14px;
    }

    label{
        font-size:13px;
        margin-bottom:6px;
    }

    input,
    select{
        height:44px;
        font-size:13px;
        border-radius:12px;
    }

    /* FORM ROWS */
    .row-custom{
    display:flex;
    flex-direction:row;
    gap:10px;
    margin-bottom:12px;
    flex-wrap:nowrap;
    align-items:flex-end;
}
    .row-input{
        flex-direction:column;
        gap:10px;
        margin-top:10px;
    }

    .row-input .field{
        width:100%;
        flex:none;
    }

    input[type="date"]{
    width:100% !important;
    height:48px !important;
    padding:0 14px !important;
    border-radius:14px !important;
    border:1px solid rgba(139,101,67,0.12) !important;
    background:rgba(255,255,255,0.4) !important;
    font-size:13px !important;
    color:#4b3b2a !important;
    appearance:none;
    -webkit-appearance:none;
    box-shadow:inset 0 1px 3px rgba(0,0,0,0.03);
}

    /* PRODUCT INPUT */
    .right-field > div{
        display:flex !important;
        gap:8px !important;
        align-items:center;
    }

    .autocomplete{
        flex:1;
    }

    .btn-add-small{
        width:44px;
        height:44px;
        min-width:44px;
        border-radius:12px;
        font-size:20px;
    }

    /* CART */
    .cart-table{
        padding:8px;
    }

    .cart-row{
        flex-direction:column;
        align-items:flex-start;
        gap:10px;
        padding:12px 6px;
    }

    .cart-name{
        width:100%;
        font-size:14px;
    }

    .qty-box{
        justify-content:flex-start;
    }

    .cart-subtotal{
        width:100%;
        text-align:left;
        font-size:14px;
    }

    .trash-icon{
        width:28px;
        height:28px;
    }

    .cart-footer{
        flex-direction:column;
        align-items:flex-start;
        gap:8px;
        font-size:14px;
        padding:14px;
    }

    /* PAYMENT */
    .right .card{
        padding:16px;
    }

    .btn{
        height:46px;
        font-size:14px;
        border-radius:14px;
    }

    /* RECEIPT */
    .nota{
        width:100%;
        max-width:100%;
        padding:16px;
    }

    /* POPUP */
    .popup-content{
        width:90%;
        padding:20px;
        border-radius:18px;
    }
.mobile-bottom-nav{
    display:grid;
    grid-template-columns:repeat(6,1fr);
    align-items:center;
    position:fixed;
    left:0;
    right:0;
    bottom:0;
    height:88px;
    padding:8px 6px 12px;
    background:#c8b79e;
    z-index:9999;
    box-shadow:0 -4px 18px rgba(75,59,42,0.08);
}

.mobile-bottom-item{
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:5px;
    text-decoration:none;
    color:#4b3b2a;
    font-size:10px;
    border-radius:16px;
    padding:6px 2px;
}

.mobile-bottom-item img{
    width:22px;
    height:22px;
}

.mobile-bottom-item.active{
    background:#a57b48;
    color:white;
}

.mobile-bottom-item.active img{
    filter:brightness(0) invert(1);
}
}


</style>
</head>
<body>

<?php
$page = basename($_SERVER['PHP_SELF']);
?>


<div class="topbar">


    <div class="brand">
        <img src="icon/logo.png" class="logo">
        <h2>Apotek Keluarga</h2>
    </div>


    <div class="menu">


        <a href="dashboard.php" class="menu-item <?= $page=='dashboard.php' ? 'active' : '' ?>">
            <img src="icon/dashboard.png">
            <span>Dashboard</span>
        </a>


        <a href="inventory.php" class="menu-item <?= $page=='inventory.php' ? 'active' : '' ?>">
            <img src="icon/file.png">
            <span>Inventory</span>
        </a>


        <a href="sales.php" class="menu-item <?= $page=='sales.php' ? 'active' : '' ?>">
            <img src="icon/cart.png">
            <span>Sales</span>
        </a>


        <a href="dashboard_po.php" class="menu-item <?= $page=='dashboard_po.php' ? 'active' : '' ?>">
            <img src="icon/purchase.png">
            <span>Purchase</span>
        </a>

         <a href="order_mgt.php" class="menu-item <?= ($page=='order_mgt.php') ? 'active' : '' ?>">
            <img src="icon/Delivery.png">
            <p>Delivery</p>
        </a>

        <a href="profile.php" class="menu-item <?= $page=='profile.php' ? 'active' : '' ?>">
            <img src="icon/profile.png">
            <span>Profile</span>
        </a>


    </div>


</div>


<div class="container">


<div class="left">
<form method="POST">


<div class="card">
<h3>Product Input</h3>


<!-- ROW 1 -->
<div class="row-custom">
    <div class="left-field">
        <label>Cashier</label>
        <input type="text" value="<?= $_SESSION['employee']['name'] ?? 'Admin' ?>" readonly>
    </div>


    <div class="right-field">
        <label>Customer</label>
        <input type="text" name="customer" placeholder="Enter customer name">
    </div>
</div>


<!-- ROW 2 -->
<div class="row-custom">
    <div class="left-field">
        <label>Date</label>
        <input type="date"
            name="date"
            value="<?= date('Y-m-d') ?>"
            required>
    </div>


    <div class="right-field">
        <label>Product Name</label>


        <div style="display:flex; gap:10px;">
           
            <div class="autocomplete" style="flex:1;">
                <input type="text" class="product-input" placeholder="Enter product">
                <div class="dropdown"></div>
            </div>


            <button type="button" class="btn-add-small" onclick="addItem()">+</button>
        </div>
    </div>
</div>


<div id="items">
<div class="item">


<div class="row-input">
    <div class="field">
        <label>Price</label>
        <input type="number" class="price-input" placeholder="Price" readonly>
    </div>


    <div class="field">
    <label>Quantity</label>

    <div class="qty-input-wrapper">
        <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>

        <input type="text"
               class="qty-input"
               value="1"
               readonly>

        <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
    </div>
</div>


    <div class="field">
        <label>Subtotal</label>
        <input type="text" class="subtotal" readonly>
    </div>
</div>

<button type="button" class="remove-btn" onclick="clearInput()">
    Clear Input
</button>
<hr>


</div>


</div>


<h3 class="selected-title">
    Selected Items (<span id="totalItems">0</span>)
</h3>


<div class="cart-table">


    <div id="cartList"></div>


    <div id="emptyState" class="empty">
        <div style="font-size:40px;">🛒</div>
        <p>No items yet</p>
        <small>Add product to start transaction</small>
    </div>


</div>

<div class="cart-footer">
    <span>Total Items: <b id="footerItems">0</b></span>
    <span>Total: <b id="footerTotal">Rp 0</b></span>
</div>

<input type="hidden" id="grandTotalValue" value="0">


<div id="hiddenItems"></div>
</div>
</div>


<div id="deletePopup" class="popup-box">
    <div class="popup-content">
        <h2>Are you sure to delete this product?</h2>


        <div class="popup-buttons">
            <button type="button" onclick="closePopup()">Cancel</button>
            <button type="button" onclick="deleteNow()">OK</button>
        </div>
    </div>
</div>


<div class="right">


<div class="card">
<h3>Payment</h3>


<label>Amount Paid</label>
<input type="text" name="amount_paid" id="amountPaid" required>

<div id="changeBox">
    <label>Change</label>
    <input type="text" id="changeAmount" value="Rp 0" readonly>
</div>

<label>Payment Method</label>
<select name="method" id="paymentMethod">
    <option value="Cash">CASH</option>
    <option value="Bank Transfer">OTHER</option>
</select>


<button class="btn" id="payBtn" name="payment">
    PAY
</button>


</div>


</form>


<?php if($receipt && count($receipt['details']) > 0): ?>
<div id="receiptBox" class="nota" style="text-align:center;">


<div style="text-align:right;">
<?= date("d/m/Y, H:i") ?>
</div>


<img src="icon/logo.png" style="width:60px;"><br>
<b>Apotek Keluarga</b><br>
<small>Your Trusted Health Partner</small>


<hr>


<?php
$invoice = "INV-" . date('Ymd') . "-" . str_pad($receipt['id'], 4, "0", STR_PAD_LEFT);
?>

<div class="row">
    <span>Invoice</span>
    <span><?= $invoice ?></span>
</div>
<div class="row"><span>Date</span><span><?= $receipt['date'] ?></span></div>
<div class="row"><span>Cashier</span><span><?= $receipt['cashier'] ?></span></div>
<div class="row">
    <span>Customer</span>
    <span><?= $receipt['customer'] ?></span>
</div>
<div class="row">
    <span>Payment</span>
    <span><?= $receipt['method'] ?></span>
</div>


<hr>


<?php foreach($receipt['details'] as $d): ?>
<div style="text-align:left;">
<?= htmlspecialchars($d['name']) ?><br>
<?= $d['qty'] ?> x Rp <?= number_format($d['price'],0,',','.') ?>
<span style="float:right;">
Rp <?= number_format($d['qty'] * $d['price'],0,',','.') ?>
</span>
</div>
<?php endforeach; ?>


<hr>


<div class="row"><b>Total</b><b>Rp <?= number_format($receipt['total'],0,',','.') ?></b></div>
<?php if($receipt['method'] == 'Cash'): ?>
<div class="row"><span>Paid</span><span>Rp <?= number_format($receipt['paid'],0,',','.') ?></span></div>
<div class="row"><span>Change</span><span>Rp <?= number_format($receipt['change'],0,',','.') ?></span></div>
<?php endif; ?>


<hr>


<p><b>Thank you for your purchase!</b></p>
<p>Get well soon 💊</p>


<div style="display:flex; gap:10px; margin-top:15px;">
    <button onclick="window.print()" class="btn">
        PRINT
    </button>

    <button onclick="closeReceipt()" class="btn"
        style="background:#8f8f8f;">
        CLOSE
    </button>
</div>


</div>
<?php endif; ?>


</div>
</div>


<script>
const productList = <?= json_encode($products); ?>;
let cart = [];


// ambil input utama
const productInput = document.querySelector('.product-input');
const priceInput   = document.querySelector('.price-input');
const qtyInput     = document.querySelector('.qty-input');
const subtotalBox  = document.querySelector('.subtotal');
const dropdown     = document.querySelector('.dropdown');


// ================= AUTOCOMPLETE =================
productInput.addEventListener('input', function(){

    let keyword = this.value.toLowerCase();
    dropdown.innerHTML = '';

    if(keyword.length < 1) return;

    let filtered = productList.filter(p =>
        p.name.toLowerCase().includes(keyword) &&
        parseInt(p.stock) > 0
    );

    if(filtered.length === 0){
        dropdown.innerHTML = `
            <div class="dropdown-item" style="
                color:red;
                cursor:default;
                font-weight:600;
            ">
                Product out of stock
            </div>
        `;
        return;
    }

    filtered.forEach(product => {

        let item = document.createElement('div');
        item.className = 'dropdown-item';
        item.innerText =
        product.name +
        ' | Stock: ' + product.stock +
        ' | Rp ' + product.price.toLocaleString('id-ID');

        item.onmousedown = function(e){

            e.preventDefault(); 

            productInput.value = product.name;
            priceInput.value = product.price;

            calculateSubtotal();
            dropdown.innerHTML = '';

            productInput.focus();
        };

        dropdown.appendChild(item);
    });
});


// ================= HITUNG SUBTOTAL =================
qtyInput.addEventListener('input', calculateSubtotal);

document.addEventListener('mousedown', function(e){

    const autocomplete =
        document.querySelector('.autocomplete');

    if(!autocomplete.contains(e.target)){
        dropdown.innerHTML = '';
    }

});

productInput.addEventListener('keydown', function(e){

    if(e.key === 'Escape'){
        dropdown.innerHTML = '';
    }

    if(e.key === 'Enter'){

        e.preventDefault();

        if(priceInput.value == ''){
            return;
        }

        addItem();
    }

});


function calculateSubtotal(){


    let price = parseInt(priceInput.value) || 0;
    let qty   = parseInt(qtyInput.value) || 0;


    let subtotal = price * qty;


    subtotalBox.value = "Rp " + subtotal.toLocaleString('id-ID');
}


function clearInput(){
    productInput.value = '';
    priceInput.value = '';
    qtyInput.value = 1;
    subtotalBox.value = '';
    dropdown.innerHTML = '';
    productInput.focus();
}

// ================= ADD ITEM =================
function addItem(){


    let name  = productInput.value.trim();
    let price = parseInt(priceInput.value) || 0;
    let qty   = parseInt(qtyInput.value) || 0;


    if(name == '' || price == 0 || qty == 0){
        alert('Pilih produk dulu!');
        return;
    }


    let exist = cart.find(x => x.name === name);


    if(exist){
        exist.qty += qty;
        exist.subtotal = exist.qty * exist.price;
    }else{
        let prod = productList.find(p => p.name === name);

        cart.push({
            name:name,
            price:price,
            qty:qty,
            stock: prod.stock,
            subtotal:price*qty
        });
    }


    renderCart();
    syncToForm();


    // reset
    productInput.value = '';
    priceInput.value = '';
    qtyInput.value = 1;
    subtotalBox.value = '';

    productInput.focus();
}


function renderCart(){


    let list = document.getElementById('cartList');
    let empty = document.getElementById('emptyState');


    list.innerHTML = '';


    let total = 0;
    let qtyTotal = 0;


    if(cart.length == 0){
        empty.style.display = 'block';
    }else{
        empty.style.display = 'none';
    }


    cart.forEach((item,index)=>{


        total += item.subtotal;
        qtyTotal += item.qty;


        list.innerHTML += `
        <div class="cart-row">
            <div class="cart-name">${item.name}</div>
            <div class="qty-box">
                <button type="button" class="qty-btn"
        onclick="minusQty(${index})">−</button>

<span>${item.qty}x</span>

<button type="button" class="qty-btn"
        onclick="plusQty(${index})">+</button>


</div>
            <div class="cart-subtotal">Rp ${item.subtotal.toLocaleString('id-ID')}</div>


            <img src="icon/trash.png" class="trash-icon"
            onclick="confirmDelete(${index})">
        </div>
        `;
    });


    document.getElementById('totalItems').innerText = cart.length;
    document.getElementById('footerItems').innerText = qtyTotal;
    document.getElementById('footerTotal').innerText =
        'Rp ' + total.toLocaleString('id-ID');

    document.getElementById('grandTotalValue').value = total;

    document.getElementById('payBtn').disabled =
        cart.length === 0;

    calculateChange();
    }

// ================= DELETE =================
function deleteItem(index){
    cart.splice(index,1);
    renderCart();
    syncToForm();
}


// ================= HIDDEN INPUT =================
function syncToForm(){


    let hidden = document.getElementById('hiddenItems');
    hidden.innerHTML = '';


    cart.forEach(item=>{


        hidden.innerHTML += `
        <input type="hidden" name="product_name[]" value="${item.name}">
        <input type="hidden" name="price[]" value="${item.price}">
        <input type="hidden" name="quantity[]" value="${item.qty}">
        `;
    });
}
let deleteIndex = null;


function confirmDelete(index){
    deleteIndex = index;
    document.getElementById('deletePopup').style.display = 'flex';
}

function closePopup(){
    document.getElementById('deletePopup').style.display = 'none';
    deleteIndex = null;
}


function closeReceipt(){
    document.getElementById('receiptBox').style.display = 'none';
}
</script>
<script>

function deleteNow(){


    if(deleteIndex !== null){
        cart.splice(deleteIndex,1);
        renderCart();
        syncToForm();
    }


    closePopup();
}
function plusQty(index){

    if(cart[index].qty >= cart[index].stock){
        alert("Stock not enough");
        return;
    }

    cart[index].qty++;
    cart[index].subtotal = cart[index].qty * cart[index].price;

    renderCart();
    syncToForm();
}

function minusQty(index){
    if(cart[index].qty > 1){
        cart[index].qty--;
        cart[index].subtotal = cart[index].qty * cart[index].price;
    }else{
        cart.splice(index,1);
    }
    renderCart();
    syncToForm();
}

function changeQty(value){

    let qty = parseInt(qtyInput.value) || 1;

    qty += value;

    if(qty < 1){
        qty = 1;
    }

    qtyInput.value = qty;

    calculateSubtotal();
}

function calculateChange(){

    let totalText = document
        .getElementById('footerTotal')
        .innerText
        .replace(/[^\d]/g,'');

    let total = parseInt(totalText) || 0;

    let paid = parseInt(
        amountInput.value.replace(/\D/g,'')
    ) || 0;

    let change = paid - total;

    document.getElementById('changeAmount').value =
        'Rp ' + Math.max(change,0).toLocaleString('id-ID');
}

renderCart();
</script>
<?php if(!empty($snapToken)): ?>
<script>
snap.pay('<?= $snapToken ?>', {

    onSuccess: function(result){
    window.location = "sales.php?success=1&order_id=<?= $midtrans_order_id ?>";
},

    onPending: function(result){
        alert("Waiting Payement..");
    },

    onError: function(result){
        alert("Payment Failed");
    }

});

</script>


<?php endif; ?>
<script>
const methodSelect = document.querySelector('select[name="method"]');
const amountInput  = document.getElementById('amountPaid');

function toggleAmount(){

    const changeBox = document.getElementById('changeBox');

    if(methodSelect.value == "Cash"){

        amountInput.disabled = false;
        amountInput.required = true;
        amountInput.placeholder = "Customer Payment";

        changeBox.style.display = "block";

        calculateChange();

    }else{

        amountInput.disabled = true;
        amountInput.required = false;

        amountInput.value = "";
        amountInput.placeholder = "No need for non-cash payments";

        document.getElementById('changeAmount').value = "Rp 0";

        changeBox.style.display = "none";
    }
}

methodSelect.addEventListener('change', toggleAmount);
amountInput.addEventListener('input', calculateChange);

// run pertama
toggleAmount();

</script>
<nav class="mobile-bottom-nav">

    <a href="dashboard.php" class="mobile-bottom-item">
        <img src="icon/dashboard.png">
        <span>Dashboard</span>
    </a>

    <a href="inventory.php" class="mobile-bottom-item">
        <img src="icon/file.png">
        <span>Inventory</span>
    </a>

    <a href="sales.php" class="mobile-bottom-item active">
        <img src="icon/cart.png">
        <span>Sales</span>
    </a>

    <a href="dashboard_po.php" class="mobile-bottom-item">
        <img src="icon/purchase.png">
        <span>Purchase</span>
    </a>

    <a href="order_mgt.php" class="mobile-bottom-item">
        <img src="icon/Delivery.png">
        <span>Delivery</span>
    </a>

    <a href="profile.php" class="mobile-bottom-item">
        <img src="icon/profile.png">
        <span>Profile</span>
    </a>

</nav>

</body>
</html>