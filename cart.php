<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "db.php";
include "midtrans_config.php";

if(!isset($_SESSION['customer'])){
    header("Location: login.php");
    exit;
}

$page = basename($_SERVER['PHP_SELF']);
/* ACTIVE ORDER */
$customerName = $_SESSION['customer']['name'];

$activeOrder = mysqli_query($conn,"
    SELECT midtrans_order_id
    FROM sales
    WHERE customer_name='$customerName'
    AND order_status != 'delivered'
    ORDER BY id DESC
    LIMIT 1
");

$order = mysqli_fetch_assoc($activeOrder);

/* ======================
   CUSTOMER SESSION
====================== */
$customer = [
    "receiver_name" => "",
    "address" => ""
];


$success = false;

if($_SERVER['REQUEST_METHOD'] == 'POST'
   && !isset($_POST['save_draft'])){

    $_SESSION['cart_form'] = [
        'receiver_name' =>
            $_POST['receiver_name']
            ?? ($_SESSION['cart_form']['receiver_name'] ?? ''),

        'receiver_phone' =>
            $_POST['receiver_phone']
            ?? ($_SESSION['cart_form']['receiver_phone'] ?? ''),

        'address' =>
            $_POST['address']
            ?? ($_SESSION['cart_form']['address'] ?? ''),

        'destination' =>
            $_POST['destination']
            ?? ($_SESSION['cart_form']['destination'] ?? '')
    ];
}

if(isset($_POST['save_draft'])){

    $_SESSION['cart_form'] = [
        'receiver_name' =>
            !empty($_POST['receiver_name'])
            ? $_POST['receiver_name']
            : ($_SESSION['cart_form']['receiver_name'] ?? ''),

        'receiver_phone' =>
            !empty($_POST['receiver_phone'])
            ? $_POST['receiver_phone']
            : ($_SESSION['cart_form']['receiver_phone'] ?? ''),

        'address' =>
            !empty($_POST['address'])
            ? $_POST['address']
            : ($_SESSION['cart_form']['address'] ?? ''),

        'destination' =>
            !empty($_POST['destination'])
            ? $_POST['destination']
            : ($_SESSION['cart_form']['destination'] ?? '')
    ];

    $_SESSION['checkout_draft'] = [
        'receiver_name' =>
            !empty($_POST['receiver_name'])
            ? $_POST['receiver_name']
            : ($_SESSION['checkout_draft']['receiver_name'] ?? ''),

        'receiver_phone' =>
            !empty($_POST['receiver_phone'])
            ? $_POST['receiver_phone']
            : ($_SESSION['checkout_draft']['receiver_phone'] ?? ''),

        'address' =>
            !empty($_POST['address'])
            ? $_POST['address']
            : ($_SESSION['checkout_draft']['address'] ?? ''),

        'destination' =>
            !empty($_POST['destination'])
            ? $_POST['destination']
            : ($_SESSION['checkout_draft']['destination'] ?? ''),

        'cart' =>
            !empty($_SESSION['cart'])
            ? $_SESSION['cart']
            : ($_SESSION['checkout_draft']['cart'] ?? [])
    ];

    unset($_SESSION['cart']);

    if(!empty($_POST['next_page'])){
        header("Location: " . $_POST['next_page']);
    } else {
        header("Location: cart.php");
    }

    exit;
}


/* ======================
   AMBIL PRODUK
====================== */
$products = [];

$cartData = $_SESSION['cart'] ?? [];

if(
    empty($cartData) &&
    isset($_SESSION['checkout_draft'])
){
    $cartData =
        $_SESSION['checkout_draft']['cart'] ?? [];
}

if(count($cartData) > 0){

    $ids = implode(",", array_keys($cartData));
    $query = "
    SELECT i.*, d.image 
    FROM inventory i
    LEFT JOIN product_details d 
    ON i.id = d.inventory_id
    WHERE i.id IN ($ids)
    ";

    $result = mysqli_query($conn, $query);

    while($row = mysqli_fetch_assoc($result)){
        $products[$row['id']] = $row;
    }
}

/* ======================
   ACTION CART
====================== */
if (isset($_GET['action'])) {
    $id = $_GET['id'];

    if ($_GET['action']=="plus") {

    $customerName = $_SESSION['customer']['name'];

    // cek kategori produk
    $qProd = mysqli_query($conn,"
        SELECT category
        FROM inventory
        WHERE id='$id'
    ");

    $prod = mysqli_fetch_assoc($qProd);
    $category = strtolower($prod['category']);

    $category = strtolower(trim($prod['category']));

    if(
        $category == 'suplemen' ||
        $category == 'non obat'
    ){

        $_SESSION['cart'][$id]++;

    } else {

        // total pembelian hari ini
        $qBought = mysqli_query($conn,"
            SELECT SUM(od.qty) as total_qty
            FROM order_detail od
            JOIN sales s ON od.sale_id = s.id
            WHERE s.customer_name='$customerName'
            AND od.product_id='$id'
            AND DATE(s.created_at)=CURDATE()
        ");

        $rBought = mysqli_fetch_assoc($qBought);

        $boughtToday = $rBought['total_qty'] ?? 0;

        $newQty = $_SESSION['cart'][$id] + 1 + $boughtToday;

        if($newQty <= 5){
            $_SESSION['cart'][$id]++;
        } else {
            $_SESSION['daily_limit'] = true;
        }
    }
}
    

    if ($_GET['action']=="minus") {
        $_SESSION['cart'][$id]--;
        if ($_SESSION['cart'][$id]<=0) unset($_SESSION['cart'][$id]);
    }

    if ($_GET['action']=="delete") {
        unset($_SESSION['cart'][$id]);
    }

    header("Location: cart.php");
    exit;
}

/* ======================
   HITUNG TOTAL
====================== */
$subtotal = 0;

$cartData = $_SESSION['cart'] ?? [];

if(
    empty($cartData) &&
    isset($_SESSION['checkout_draft'])
){
    $cartData =
        $_SESSION['checkout_draft']['cart'] ?? [];
}

foreach($cartData as $id => $qty){

    if(isset($products[$id])){
        $subtotal +=
            $products[$id]['price'] * $qty;
    }
}

/* ======================
   BINDERBYTE
====================== */
$api_key = "503f086aa947e6635243e0f615206720c4adf5e54a9cd606de917bc8fa1deac7";
$destination = strtolower(
    $_SESSION['cart_form']['destination'] ?? ''
);

$delivery = 0;
$delivery_message = "";

if(
    $destination == "sorowako" ||
    $destination == "nuha"
){
    $delivery = 5000;
}
elseif(
    $destination == "towuti" ||
    $destination == "wawondula"
){
    $delivery = 10000;
}
elseif($destination == "cikarang-test"){
    $delivery = 12000; 
}
elseif($destination != ""){
    $delivery = 0;
    $delivery_message = "Delivery unavailable for this area";
}
$total = $subtotal + $delivery;


/* ======================
   CHECKOUT
====================== */
if (isset($_POST['checkout'])) {

    $receiver_name = mysqli_real_escape_string($conn,$_POST['receiver_name']);
    $address       = mysqli_real_escape_string($conn,$_POST['address']);
    $receiver_phone = mysqli_real_escape_string($conn,$_POST['receiver_phone']);
    $payment       = $_POST['payment'] ?? 'Midtrans';
    $latitude  = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';

        if(empty($_SESSION['cart'])){
        echo "<script>alert('Cart kosong');</script>";
        exit;
    }

    if($receiver_name == "" || $address == "" || $receiver_phone == ""){
        echo "<script>alert('Semua data wajib diisi');</script>";
        exit;
    }

    $user_id = $_SESSION['customer']['id'];
    $customer_name = $_SESSION['customer']['name'];

    $midtrans_order_id = "ORDER-" . time();

mysqli_query($conn,"
    INSERT INTO sales(
        user_id,
        customer_name,
        receiver_name,
        receiver_phone,
        address,
        latitude,
        longitude,
        total,
        delivery_fee,
        payment_method,
        payment_status,
        source,
        created_at,
        midtrans_order_id,
        order_status
    )
    VALUES(
        '$user_id',
        '$customer_name',
        '$receiver_name',
        '$receiver_phone',
        '$address',
        '$latitude',
        '$longitude',
        '$total',
        '$delivery',
        '$payment',
        'pending',
        'customer',
        NOW(),
        '$midtrans_order_id',
        'pending'
    )
");

$sale_id = mysqli_insert_id($conn);

foreach($cartData as $id => $qty){

    if(!isset($products[$id])) continue;

    $price = $products[$id]['price'];

    mysqli_query($conn,"
        INSERT INTO order_detail(
            sale_id,
            product_id,
            qty,
            price
        ) VALUES (
            '$sale_id',
            '$id',
            '$qty',
            '$price'
        )
    ");

}
    $params = [
        'transaction_details' => [
            'order_id' => $midtrans_order_id,
            'gross_amount' => $total
        ],
        'customer_details' => [
            'first_name' => $customer_name,
            'email' => 'customer@gmail.com'
        ]
    ];

    $snapToken = \Midtrans\Snap::getSnapToken($params);

}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cart</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html, body{
    width:100%;
    overflow-x:hidden;
}
body {
    margin:0;
    font-family:'Segoe UI';
    background: url('image/bg.png') no-repeat center/cover;
    color:#4b3b2a;
}

body::before {
    content:"";
    position:fixed;
    inset:0;
    background: rgba(255,255,255,0.25);
    z-index:-1;
}

.popup-bg{
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.4);
    display:none;
    justify-content:center;
    align-items:center;
    z-index:9999;
}

.popup{
    background:#f5efe6;

    width:90%;
    max-width:480px;

    padding:24px 28px;

    border-radius:24px;

    text-align:center;

    box-shadow:0 15px 40px rgba(0,0,0,0.15);
}

@keyframes popupShow{
    from{
        transform:scale(0.95);
        opacity:0;
    }
    to{
        transform:scale(1);
        opacity:1;
    }
}

.popup h3{
    font-size:20px;
    font-weight:700;
    color:#4b3b2a;
    margin-bottom:8px;
}

.popup p{
    font-size:14px;
    color:#7a6a58;
    line-height:1.5;
    margin-bottom:8px;
}

.popup div{
    color:#4b3b2a;
    font-size:17px;
    font-weight:600;
}


.popup button{
    margin-top:15px;
    padding:8px 20px;
    border:none;
    border-radius:10px;
    background:linear-gradient(90deg, #4b3b2a, #7a5a3a);
    color:white;
    cursor:pointer;
}

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:10px 24px;
    background:#c8b79e;
    width:100%;
}

.brand{
    display:flex;
    align-items:center;
    gap:10px;
    margin-left:0;
}
.brand img{
    width:48px;
}
.brand h2{
    font-family:'Playfair Display', serif;
    font-size:18px;
    margin:0;
    font-weight:600;
    color:#4b3b2a;
}
.menu{
    display:flex;
    gap:20px;
    justify-content:flex-end;
    align-items:center;
    margin-left:auto;
}
.menu-item{
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-decoration:none;
    color:#4b3b2a;
    width:68px;
    height:68px;
    font-size:14px;
    gap:6px;
    border-radius:18px;
    transition:0.3s;
    position:relative;
}
.menu-item img{
    width:22px;
    object-fit:contain;
}
.menu-item:hover {
    background:#a89272;
}
.menu-item.active {
    background:#b8a589;
    border-radius:20px; 
    transform: none;    
}
.container { display:flex; gap:20px; padding:20px; }
.left { flex:2; }
.right { flex:1; }

.info-card {
    display: flex;
    align-items: center;
    gap: 13px;
    background: rgba(230,216,195,0.7);
    padding: 9px 14px; 
    border-radius: 12px;
    margin-bottom: 9px;
    height: auto; 
    overflow: visible;
}

.info-card input {
    height: 21px; 
    padding: 6px 10px;
    border-radius: 10px;
    border: 1px solid rgba(75,59,42,0.15);
    background: rgba(255,255,255,0.4);
    outline: none;
    transition: 0.2s;
    flex: 1;
    font-size: 15px;  
}

.info-card b {
    width: 123px; 
}

.product {
    position:relative;
    display:flex;
    align-items:center;
    justify-content:space-between;
    background: rgba(230,216,195,0.7);
    padding:15px;
    border-radius:20px;
    margin-bottom:15px;
}

.prod-left {
    display:flex;
    align-items:center;
    gap:10px;
    width:200px;
}

.qty {
    position:absolute;
    left:50%;
    transform:translateX(-50%);
    display:flex;
    align-items:center;
    gap:10px;
}

.prod-left img { width:69px; }

.prod-name {
    font-size: 16px;
    color: #4b3b2a;
}

.prod-price {
    font-size: 15px;
}

.price {
    font-size: 17px;
    font-weight: 600;
    color: #4b3b2a;
}

.qty a {
    width:34px;
    height:34px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:#b89c74;
    border-radius:50%;
    color:white;
    text-decoration:none;
}

.summary, .payment {
    background: rgba(230,216,195,0.7);
    padding: 23px 25px;
    border-radius: 20px;
    margin-bottom: 10px;
}

.row { display:flex; justify-content:space-between; margin:14px 0; }

.pay-row {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin:15px 0;
}

.logo-group { display:flex; gap:12px; align-items:center; }
.logo-group img { width:40px; }

.checkout {
    width:100%;
    padding:14px;
    border:none;
    border-radius:30px;
    background:linear-gradient(90deg, #4b3b2a, #7a5a3a);
    color:white;
    margin-top:15px;
    cursor:pointer;
}

.delete-btn {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);

    padding: 10px;
    border-radius: 50%;

    display: flex;
    align-items: center;
    justify-content: center;

    background: transparent; /* no box */
    border: 2px solid transparent; /* awalnya ga keliatan */

    transition: 0.2s;
}

.delete-btn img {
    width: 40px;
    height: 40px;
    opacity: 0.7;
    transition: 0.2s;
}

/* hover effect */
.delete-btn:hover img {
    transform: scale(1.15);
    opacity: 1;
}

/* klik effect (border muncul) */
.delete-btn:active {
    border: 2px solid #b89c74;
    background: rgba(184,156,116,0.15);
}

.delete-btn:active img {
    transform: scale(0.9);
}

.price {
    margin-right: 70px;
}

.popup-actions {
    margin-top:15px;
    display:flex;
    justify-content:center;
    gap:15px;
}


.dropdown-selected{
    width:100%;
    height:33px;

    padding:6px 14px;

    border-radius:10px;
    border:1px solid rgba(75,59,42,0.15);
    background:rgba(255,255,255,0.4);

    display:flex;
    align-items:center;
    justify-content:space-between;

    cursor:pointer;

    color:#7a7a7a;
    font-size:15px;
    font-family:'Segoe UI', sans-serif;

    box-sizing:border-box;
}

.custom-dropdown{
    position:relative;
    width:100%;
    flex:1;
}

.dropdown-options{
    display:none;
    position:absolute;
    top:45px;
    left:0;
    right:0;

    background:#f5efe6;
    border-radius:12px;

    max-height:190px !important;
    overflow-y:auto !important;
    overflow-x:hidden !important;

    padding-bottom:4px;

    box-shadow:0 8px 20px rgba(0,0,0,0.12);

    z-index:99999;
}
.dropdown-options::-webkit-scrollbar{
    width:7px;
}

.dropdown-options::-webkit-scrollbar-track{
    background:#f1ede7;
    border-radius:20px;
}

.dropdown-options::-webkit-scrollbar-thumb{
    background:#c8c1b7;
    border-radius:20px;
}

.dropdown-options::-webkit-scrollbar-thumb:hover{
    background:#b7aea3;
}

.dropdown-options div{
    padding:12px 14px;
    cursor:pointer;
    transition:0.2s;
}

.dropdown-options div:hover{
    background:#b89c74;
    color:white;
}

.show{
    display:block;
}
.cart-form{
    display:flex;
    width:100%;
    gap:20px;
}

/* =========================
   CHECKOUT DRAFT
========================= */

.draft-card{
    background: rgba(230,216,195,0.85);
    border-radius: 25px;
    padding: 16px 22px;
    margin-bottom: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.draft-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:12px;
    cursor:pointer;
}

.draft-title{
    display:flex;
    align-items:center;
    gap:12px;
}

.draft-title img{
    width:35px;
    height:35px;
    object-fit:contain;
}

.draft-title h3{
    font-size:17px;
    color:#4b3b2a;
    font-weight:700;
}

.draft-badge{
    background:#dff5e1;
    color:#2e7d32;
    padding:8px 14px;
    border-radius:20px;
    font-size:13px;
    font-weight:600;
}

.draft-content{
    display:flex;
    align-items:center;
    gap:28px;
    margin-top:8px;
    margin-bottom:10px;
}

.draft-item{
    display:flex;
    align-items:center;
    gap:10px;
    min-width:140px;
}

#draftBody{
    display:none;
}

.icon-circle{
    width:40px;
    height:40px;
    border-radius:50%;
    background:#efe4d4;

    display:flex;
    align-items:center;
    justify-content:center;

    flex-shrink:0;
}

.icon-circle img{
    width:26px;
    height:26px;
    object-fit:contain;
}

.draft-item small{
    display:block;
    color:#8a7b68;
    font-size:12px;
    margin-bottom:2px;
}

.draft-item p{
    font-size:14px;
    font-weight:650;
    color:#4b3b2a;
}

.draft-divider{
    width:1px;
    height:50px;
    background:#d8c7b5;
}

.draft-text{
    color:#7a6a58;
    font-size:14px;
    line-height:1.3;
}

.draft-actions{
    display:flex;
    align-items:center;
    gap:18px;
    margin-top:15px;
}

.draft-title h3{
    display:flex;
    align-items:center;
    gap:10px;

    font-size:18px;
    font-weight:700;
    color:#4b3b2a;
}

.draft-meta{
    font-size:18px;
    font-weight:700;
    color:#7a5a3a;
    margin-left:5px;
}

#draftArrow{
    font-size:20px;
    color:#7a5a3a;
    margin-left:3px;
}

.draft-total{
    font-size:14px;
    font-weight:500;
    color:#8a7b68;
}

.continue-draft{
    background:linear-gradient(90deg,#4b3b2a,#7a5a3a);
    color:white;
    text-decoration:none;

    padding:10px 20px;
    border-radius:14px;

    font-size:14px;
    font-weight:600;

    display:inline-flex;
    align-items:center;
    gap:6px;
}

.continue-draft:hover{
    transform:translateY(-2px);
    opacity:0.95;
}

.delete-draft{
    display:flex;
    align-items:center;
    gap:8px;

    color:#8a7b68;   
    text-decoration:none;

    font-size:14px;
    font-weight:500;

    transition:0.2s;
}

.delete-draft img{
    width:28px;
    height:26px;
    object-fit:contain;
    opacity:0.7;
}

.delete-draft:hover{
    color:#7a5a3a;   
}

.delete-draft:hover img{
    opacity:1;
    transform:scale(1.05);
}

/* ===== DELETE DRAFT POPUP ===== */

.delete-popup{
    width:350px;
    max-width:90%;

    padding:24px 28px;

    border-radius:20px;

    text-align:center;
}

.delete-title{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:10px;

    margin-bottom:10px;
}

.delete-icon{
    font-size:35px;
}

.delete-popup h3{
    margin:0;

    font-size:22px;
    font-weight:700;

    color:#4b3b2a;
}

.delete-popup p{
    font-size:14px;

    color:#7a6a58;

    line-height:1.5;

    margin-bottom:22px;
}

.popup-actions{
    display:flex;

    justify-content:center;

    gap:12px;
}

.popup-actions button{
    min-width:120px;

    height:44px;

    border:none;

    border-radius:14px;

    font-size:14px;

    font-weight:600;

    cursor:pointer;

    transition:.2s;
}

.popup-actions button:hover{
    transform:translateY(-2px);
}

.cancel-btn{
    background:#e5d7c4 !important;

    color:#4b3b2a !important;
}

.cancel-btn:hover{
    background:#d8c6af !important;
}

.delete-btn-popup{
    background:linear-gradient(
        90deg,
        #4b3b2a,
        #7a5a3a
    ) !important;

    color:white !important;
}


.clear-cart-btn{
    width:100%;
    height:46px;
    margin-top:14px;

    display:flex;
    justify-content:center;
    align-items:center;
    gap:10px;

    border:2px solid #c96c6c;
    border-radius:25px;

    background:rgba(255,255,255,0.45);

    text-decoration:none;
    color:#b24b4b;
    font-size:15px;
    font-weight:700;

    transition:all .2s ease;
}

.clear-cart-btn img{
    width:35px;
    height:35px;
    opacity:1;
}

.clear-cart-btn:hover{
    background:#fff1f1;
    border-color:#b24b4b;
    color:#9f3e3e;
    box-shadow:0 3px 12px rgba(178,75,75,0.18);
}

.clear-cart-btn:hover img{
    transform:scale(1.08);
}


@media screen and (max-width: 768px){

    *{
        box-sizing:border-box;
    }

    html, body{
        width:100%;
        overflow-x:hidden;
    }
.topbar{
    flex-direction:column;
    align-items:center;
    padding:10px;
    gap:10px;
}

.brand{
    flex-direction:row;
    justify-content:center;
    align-items:center;
    width:100%;
    gap:8px;
}
   .brand img{
    width:42px;
}

.brand h2{
    font-size:16px;
    margin:0;
}

  .menu{
    width:100%;
    display:flex;
    justify-content:space-between;
    gap:4px;
    flex-wrap:nowrap;
}
.menu-item{
    width:52px;
    height:52px;
    font-size:10px;
    gap:3px;
}
.menu-item img {
    width:16px;
    object-fit:contain;
}


    /* MAIN LAYOUT FIX */
    .container{
        width:100%;
        padding:12px;
    }

    .cart-form{
        display:block !important;
        width:100%;
    }

    .left{
        width:100%;
        display:block;
        margin-bottom:8px;
    }

    .right{
        width:100%;
        display:block;
        margin-top:15px;
    }

    /* FORM */
    .info-card{
    display:flex;
    flex-direction:row;
    align-items:center;
    gap:8px;
    padding:7px 10px;
    margin-bottom:5px;
}

    .info-card b{
        width:95px;
        font-size:13px;
        flex-shrink:0;
    }

    .location-note{
    font-size:11px;
    color:#7a6a58;
    margin:2px 0 6px 95px;
}

.info-card input{
    width:100%;
    font-size:13px;
    height:28px;
}
    .custom-dropdown,
    .dropdown-selected{
        width:100%;
        font-size:13px;
    }

    /* PRODUCT */
    .product{
        display:flex;
        flex-direction:column;
        align-items:flex-start;
        gap:12px;
        padding:14px;
    }

    .prod-left{
        width:100%;
    }

    .prod-left img{
        width:60px;
    }

    .qty{
        position:static;
        transform:none;
        width:100%;
        justify-content:center;
    }

    .price{
        width:100%;
        margin-right:0;
        text-align:right;
    }

    .delete-btn{
        top:10px;
        right:10px;
        transform:none;
    }

    .delete-btn img{
        width:28px;
        height:28px;
    }

    /* SUMMARY BAWAH */
    .summary,
    .payment{
        width:100%;
        display:block;
        margin-top:12px;
        padding:18px;
    }

    .checkout{
        width:100%;
    }
    
    /* ===== MOBILE DRAFT ===== */
.draft-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
}

.draft-right{
    display:flex;
    align-items:center;
    gap:6px;
    flex-shrink:0;
}

.draft-title h3{
    font-size:17px;
    line-height:1.2;
}

.draft-meta{
    font-size:13px;
    font-weight:700;
    white-space:nowrap;
    margin-left:8px;
}

.draft-badge{
    white-space:nowrap;
    font-size:9px;
    padding:4px 10px;
}

.draft-content{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
    margin:15px 0 10px;
}

.draft-item{
    display:flex;
    align-items:center;
    gap:10px;
}

.draft-item img{
    width:34px;
    height:34px;
    flex-shrink:0;
}

.draft-item span{
    font-size:11px;
    color:#9b8b7a;
    display:block;
}

.draft-item strong{
    font-size:14px;
    display:block;
    margin-top:2px;
}

.draft-divider{
    display:none;
}

.draft-text{
    font-size:13px;
    line-height:1.5;
    color:#7a6b5b;
    margin:10px 0 15px;
}

.draft-actions{
    display:flex;
    gap:10px;
    width:100%;
}

.continue-draft{
    flex:1;
    height:44px;
    border-radius:22px;
    font-size:13px;
}

.delete-draft{
    flex:1;

    display:flex;
    justify-content:center;
    align-items:center;

    height:44px;

    border-radius:22px;

    font-size:13px;

    border:1px solid #d9c8b5;
}

  .clear-cart-btn{
        height:44px;
        font-size:14px;
        border-radius:22px;
    }

    .clear-cart-btn img{
        width:20px;
        height:20px;
    }

}

@media screen and (max-width:380px){

    .draft-title h3{
        font-size:17px;
    }

    .draft-meta{
        font-size:14px;
    }

    .auto-save{
        font-size:9px;
        padding:4px 8px;
    }

    .draft-item strong{
        font-size:13px;
    }


     .popup{
        width:88%;
        max-width:360px;
        padding:32px 24px 24px;
        border-radius:28px;
        text-align:center;
    }

    .popup h3{
        font-size:22px;
        line-height:1.3;
        margin-bottom:12px;
        color:#4a3626;
    }

    .popup p{
        font-size:15px;
        line-height:1.6;
        color:#7c6c5a;
        max-width:240px;
        margin:0 auto 18px;
    }

    .popup-actions{
        display:flex;
        flex-direction:row;
        gap:10px;
        margin-top:0;
    }

    .popup-actions button{
        width:30%;
        height:41px;
        border-radius:8px;
        font-size:14px;
        font-weight:600;
    }
}

</style>
<script type="text/javascript"
src="https://app.sandbox.midtrans.com/snap/snap.js"
data-client-key="Mid-client-oCQsU_DS6xdsLiCZ">
</script>
</head>

<body>

<!-- POPUP ADDRESS -->
<div class="popup-bg" id="popup">
    <div class="popup">
        <div>Please add a shipping address before placing your order.</div>
        <button onclick="closePopup()">OK</button>
    </div>
</div>
<div class="popup-bg" id="dailyLimitPopup">
    <div class="popup">
        <div>
            Maximum purchase limit reached.
            You can only purchase up to 5 units of this medicine per day.
        </div>

        <button onclick="closeDailyPopup()">
            OK
        </button>
    </div>
</div>

<!-- POPUP SUCCESS -->
<div class="popup-bg" id="successPopup">
    <div class="popup">

        <div style="font-size:50px; color:#28a745; margin-bottom:10px;">
            ✔
        </div>
        
        <div style="color:#28a745; font-weight:600; font-size:18px;">
            Order created successfully
        </div>

        <button onclick="goToCatalog()">OK</button>
    </div>
</div>

<!-- 🔥 POPUP LIMIT -->
<div class="popup-bg" id="limitPopup">
    <div class="popup">
        <div>Maximum purchase is 5 items per product</div>
        <button onclick="closeLimitPopup()">OK</button>
    </div>
</div>

<div class="popup-bg" id="deliveryPopup">
    <div class="popup">
        <div style="color:red; font-size:18px;">
            ❌ Delivery is unavailable for this area
        </div>

        <button onclick="closeDeliveryPopup()">OK</button>
    </div>
</div>

<div class="popup-bg" id="deletePopup">
    <div class="popup">
        <div>Are you sure you want to delete this product?</div>

        <div class="popup-actions">
            <button class="btn-ok" onclick="confirmDelete()">OK</button>
            <button class="btn-cancel" onclick="closeDeletePopup()">Cancel</button>
        </div>
    </div>
</div>

<div class="popup-bg" id="draftPopup">
    <div class="popup">

        <h3>Save checkout as draft?</h3>

<p>
    Your shipping information will be saved
    for later checkout.
</p>

        <div class="popup-actions">

            <button onclick="closeDraftPopup()">
    Cancel & Edit
</button>

            <button onclick="saveDraftAndGo()">
    Save & Continue
</button>

        </div>

    </div>
</div>

<div class="popup-bg" id="deleteDraftPopup">

    <div class="popup delete-popup">

        <div class="delete-title">
    <span class="delete-icon">🗑️</span>
    <h3>Delete Draft?</h3>
    </div>

        <p>
            This draft checkout will be permanently removed.
        </p>

        <div class="popup-actions">

            <button class="cancel-btn"
                    onclick="closeDeleteDraftPopup()">
                Cancel
            </button>

            <button class="delete-btn-popup"
                    onclick="deleteDraft()">
                Delete
            </button>

        </div>

    </div>

</div>

<div class="popup-bg" id="clearCartPopup">

    <div class="popup delete-popup">

        <div class="delete-title">
            <span class="delete-icon">🗑️</span>
            <h3>Clear Cart?</h3>
        </div>

        <p>
            All items and checkout information will be removed.
        </p>

        <div class="popup-actions">

            <button class="cancel-btn"
                    onclick="closeClearCartPopup()">
                Cancel
            </button>

            <button class="delete-btn-popup"
                    onclick="clearCart()">
                Clear
            </button>

        </div>

    </div>

</div>

<div class="topbar">
    <div class="brand">
        <img src="icon/logo.png">
        <h2>Apotek Keluarga</h2>
    </div>

    <div class="menu">

    <a href="#"
onclick="openDraftPopup('dashboardcust.php')"
class="menu-item <?= ($page=='dashboardcust.php') ? 'active' : '' ?>">
    <img src="icon/dashboard.png">
    Dashboard
</a>

<a href="#"
onclick="openDraftPopup('catalog.php')"
   class="menu-item <?= ($page=='catalog.php') ? 'active' : '' ?>">
    <img src="icon/catalog.png">
    Catalog
</a>

<a href="cart.php" 
   class="menu-item <?= ($page=='cart.php') ? 'active' : '' ?>">
    <img src="icon/cart.png">
    Cart
</a>

<a href="#"
onclick="openDraftPopup('<?= $order ? 'my_orders.php?order_id='.$order['midtrans_order_id'] : 'my_orders.php' ?>')"
   class="menu-item <?= ($page=='my_orders.php') ? 'active' : '' ?>">
    <img src="icon/myorders.png">
    My Orders
</a>

<a href="#"
onclick="openDraftPopup('profilecust.php')"
   class="menu-item <?= ($page=='profilecust.php') ? 'active' : '' ?>">
    <img src="icon/profile.png">
    Profile
</a>

</div>
</div>


<div class="container">
<form method="POST" class="cart-form">

    <input type="hidden"
           name="next_page"
           id="nextPageInput">



<div class="left">
<?php if(
    isset($_SESSION['checkout_draft']) &&
    empty($_SESSION['cart'])
): ?>
<div class="draft-card">

    <div class="draft-header" onclick="toggleDraft()">

        <div class="draft-title">
            <img src="icon/checkout.png">

        <h3>
    Draft Checkout

    <span class="draft-meta">
        Rp <?= number_format($total) ?>
    </span>

    <span id="draftArrow">▼</span>
</h3>

        </div>

        <span class="draft-badge">
            ● Auto Saved
        </span>

    </div>
<div id="draftBody" style="display:none;">
    <div class="draft-content">

        <div class="draft-item">

    <div class="icon-circle">
        <img src="icon/profile.png">
    </div>

    <div>
        <small>Receiver</small>
        <p><?= $_SESSION['checkout_draft']['receiver_name'] ?></p>
    </div>

</div>

<div class="draft-divider"></div>

<div class="draft-item">

    <div class="icon-circle">
        <img src="icon/address.png">
    </div>

    <div>
        <small>Delivery Area</small>
        <p><?= ucfirst($_SESSION['checkout_draft']['destination']) ?></p>
    </div>

</div>

    <div class="draft-text">
    Your checkout details are saved.
    <br>
    Continue where you left off.
</div>

    </div>

    <div class="draft-actions">

        <a href="load_draft.php"
           class="continue-draft">
            Continue Checkout →
        </a>

    <a href="#"
   class="delete-draft"
   onclick="openDeleteDraftPopup(); return false;">

    <img src="icon/trash.png">
    Delete Draft
</a>

</div> 

</div> 

</div> 

<?php endif; ?>

<div class="info-card">
    <b>Account Name :</b>
    <input type="text" value="<?= $_SESSION['customer']['name'] ?? '' ?>" readonly>
</div>

<div class="info-card">
    <b>Receiver Name :</b> 
    <input type="text"
       name="receiver_name"
       placeholder="Receiver Name"
       value="<?= $_SESSION['cart_form']['receiver_name'] ?? $_SESSION['customer']['name'] ?>">
</div>

<div class="info-card">
    <b>Receiver Phone:</b>
    <input type="text"
       name="receiver_phone"
       placeholder="08xxxx"
       value="<?= $_SESSION['cart_form']['receiver_phone'] ?? $_SESSION['customer']['phone'] ?>">
</div>

<div class="info-card">
    <b>Address :</b> 
    <input type="text"
           id="address"
           name="address"
           value="<?= $_SESSION['cart_form']['address'] ?? $_SESSION['customer']['address'] ?>">
</div>



<div style="
    font-size:13px;
    font-weight:700;
    color:#4b3b2a;
    margin:-4px 0 10px 135px;
    line-height:1.4;">
    ⚠ If ordering for someone else, please provide a complete recipient address.
</div>

<input type="hidden" name="latitude" id="latitude">
<input type="hidden" name="longitude" id="longitude">

<div class="info-card">

    <b>Location :</b>

    <div id="locationStatus"
         style="
         flex:1;
         color:#7a6a58;
         font-size:14px;">
        📍 Location not captured
    </div>

    <button
        type="button"
        onclick="getLocation()"
        style="
        padding:8px 14px;
        border:none;
        border-radius:10px;
        background:#b89c74;
        color:white;
        cursor:pointer;">
        Capture
    </button>

</div>

<div style="
    font-size:13px;
    font-weight:700;
    color:#5a4938;
    margin:-4px 0 10px 135px;">
    Optional. For deliveries to your current location only.
</div>

<div class="info-card">

    <b>Delivery Area :</b>

    <div class="custom-dropdown">

        <div class="dropdown-selected" onclick="toggleAreaDropdown()">

            <?= !empty($_SESSION['cart_form']['destination']) 
            ? ucfirst($_SESSION['cart_form']['destination']) 
            : 'Select Area' ?>

            <span>▾</span>

        </div>

        <div class="dropdown-options" id="areaDropdown">

            <div onclick="selectArea('sorowako')">
                Sorowako
            </div>

            <div onclick="selectArea('nuha')">
                Nuha
            </div>

            <div onclick="selectArea('towuti')">
                Towuti
            </div>

            <div onclick="selectArea('wawondula')">
                Wawondula
            </div>

            <div onclick="selectArea('cikarang-test')">
                Cikarang-test
            </div>

        </div>

        <input 
            type="hidden" 
            name="destination" 
            id="destinationInput"
            value="<?= $_SESSION['cart_form']['destination'] ?? '' ?>">

    </div>

</div>


<?php if(!empty($_SESSION['cart'])): ?>
<?php foreach ($_SESSION['cart'] as $id=>$qty): ?>
<?php if(isset($products[$id])): ?>


<div class="product">
    <a href="#" 
    class="delete-btn"
    onclick="openDeletePopup(<?= $id ?>)">
    <img src="icon/trash.png">
</a>
    <div class="prod-left">
    <img src="image/<?= $products[$id]['image'] ?>">

    <div class="prod-info">
        <div class="prod-name">
        <strong><?= $products[$id]['product_name'] ?></strong>
</div>
        <div class="prod-price">Rp <?= number_format($products[$id]['price']) ?></div>
    </div>
</div>


    <div class="qty">
        <a href="?action=minus&id=<?= $id ?>">-</a>
        <span><?= $qty ?></span>
        <a href="?action=plus&id=<?= $id ?>">+</a>
    </div>


    <div class="price">
    Rp <?= number_format($products[$id]['price'] * $qty) ?>
    </div>
   
</div>
<?php endif; ?>
<?php endforeach; ?>
<?php endif; ?>


</div>


<div class="right">


<div class="summary">
    <h3>Cart Summary</h3>


    <div class="row">
        <span>Subtotal</span>
        <span>Rp <?= number_format($subtotal) ?></span>
    </div>

    <div class="row">
        <span>Delivery</span>
        <span>Rp <?= number_format($delivery) ?></span>
    </div>

    <hr>

    <div class="row">
        <b>Total</b>
        <b>Rp <?= number_format($total) ?></b>
    </div>
</div>

<div class="payment">

    <h3>Payment Method</h3>

    <button class="checkout"
            name="checkout"
            id="checkoutBtn">
        CHECKOUT
    </button>

    <button type="submit"
        class="checkout"
        id="saveDraftBtn"
        name="save_draft"
        style="margin-top:10px;
               background:#b8a589;">
    SAVE AS DRAFT
</button>

<?php if (!empty($_SESSION['cart'])): ?>
<a href="#"
   class="clear-cart-btn"
   onclick="openClearCartPopup(); return false;">
    <img src="icon/trash.png">
    <span>CLEAR CART</span>
</a>
<?php endif; ?>

</div>

</form>
</div>


<script>
document.getElementById("checkoutBtn").addEventListener("click", function(e){
    let address = document.getElementById("address").value.trim();


    if(address === ""){
        e.preventDefault();
        document.getElementById("popup").style.display = "flex";
    }
});

function closePopup(){
    document.getElementById("popup").style.display = "none";
}
function closeLimitPopup(){
    document.getElementById("limitPopup").style.display = "none";
}
function closeDailyPopup(){
    document.getElementById("dailyLimitPopup").style.display = "none";
}

function closeDeliveryPopup(){
    document.getElementById("deliveryPopup").style.display = "none";
}

function goToCatalog(){
    window.location = "catalog.php";
}

</script>

<script>
let deleteId = null;

function openDeletePopup(id){
    deleteId = id;
    document.getElementById("deletePopup").style.display = "flex";
}

function closeDeletePopup(){
    document.getElementById("deletePopup").style.display = "none";
}

function confirmDelete(){
    window.location = "?action=delete&id=" + deleteId;
}

function toggleAreaDropdown(){

    let dd = document.getElementById("areaDropdown");

    dd.classList.toggle("show");

    console.log(dd.innerHTML);

}

function selectArea(val){

    document.getElementById("destinationInput").value = val;

    document.forms[0].submit();
}

function deleteDraft(){
    window.location = "clear_draft.php";
}

function openClearCartPopup(){
    document.getElementById(
        "clearCartPopup"
    ).style.display = "flex";
}

function closeClearCartPopup(){
    document.getElementById(
        "clearCartPopup"
    ).style.display = "none";
}

function clearCart(){
    window.location = "clear_checkout.php";
}

window.addEventListener("click", function(e){

    if(!e.target.closest(".custom-dropdown")){

        document.getElementById("areaDropdown")
        .classList.remove("show");
    }
});
</script>



<?php if(isset($_SESSION['daily_limit'])): ?>
<script>
document.getElementById("dailyLimitPopup").style.display = "flex";
</script>
<?php unset($_SESSION['daily_limit']); ?>
<?php endif; ?>


<?php if(isset($_SESSION['limit'])): ?>
<script>
document.getElementById("limitPopup").style.display = "flex";
</script>
<?php unset($_SESSION['limit']); ?>
<?php endif; ?>

<?php if(isset($snapToken)): ?>
<script>
snap.pay('<?= $snapToken ?>', {

    onSuccess: function(result){

    Promise.all([
    fetch('clear_cart.php'),
    fetch('clear_draft.php')
]).then(() => {
    window.location =
        'receipt.php?order_id=<?= $midtrans_order_id ?>';
});

    },

    onPending: function(result){
        alert("Menunggu pembayaran");
    },

    onError: function(result){
        alert("Pembayaran gagal");
    },

    onClose: function(){
        alert("Popup ditutup");
    }

});
</script>
<?php endif; ?>

<?php if($delivery_message != ""): ?>
<script>
document.getElementById("deliveryPopup").style.display = "flex";
</script>
<?php endif; ?>

<script>
<?php
$cartCount = count($_SESSION['cart'] ?? []);

if(
    $cartCount == 0 &&
    isset($_SESSION['checkout_draft'])
){
    $cartCount = count(
        $_SESSION['checkout_draft']['cart'] ?? []
    );
}

?>

let cartCount = <?= $cartCount ?>;
let nextPage = "";

function openDraftPopup(url){

    if(cartCount === 0){
        window.location = url;
        return;
    }

    nextPage = url;

    document.getElementById("draftPopup")
        .style.display = "flex";
}

function closeDraftPopup(){
    document.getElementById("draftPopup")
        .style.display = "none";
}

function saveDraftAndGo(){

    document.getElementById("nextPageInput").value = nextPage;

    document.forms[0].requestSubmit(
        document.getElementById("saveDraftBtn")
    );
}

function openDeleteDraftPopup(){

    document.getElementById(
        "deleteDraftPopup"
    ).style.display = "flex";
}

function closeDeleteDraftPopup(){

    document.getElementById(
        "deleteDraftPopup"
    ).style.display = "none";
}

window.onclick = function(e){

    if(e.target.id == "deleteDraftPopup"){
        closeDeleteDraftPopup();
    }

    if(e.target.id == "draftPopup"){
        closeDraftPopup();
    }
}

if(e.target.id == "clearCartPopup"){
    closeClearCartPopup();
}

</script>

<script>
function toggleDraft(){

    const body = document.getElementById("draftBody");
    const arrow = document.getElementById("draftArrow");

    if(getComputedStyle(body).display === "none"){

        body.style.display = "block";
        arrow.innerHTML = "▲";

    }else{

        body.style.display = "none";
        arrow.innerHTML = "▼";

    }
}
</script>

<script>

function getLocation(){

    if(!navigator.geolocation){
        alert("GPS not supported");
        return;}

    navigator.geolocation.getCurrentPosition(

        function(position){

            let lat = position.coords.latitude;
            let lng = position.coords.longitude;

            document.getElementById("latitude").value = lat;
            document.getElementById("longitude").value = lng;

            fetch(
                `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`
            )
            .then(res => res.json())
            .then(data => {

                if(data.display_name){

                    document.getElementById("address").value =
                        data.display_name;

                    document.getElementById("locationStatus")
                        .innerHTML = "✅ Location Captured";
                }

            });

        },

        function(error){

            document.getElementById("locationStatus")
                .innerHTML = "❌ Failed to capture location";

        }

    );

}

</script>
</body>

</html>