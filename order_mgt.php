<?php
session_start();
include "db.php";

if(!isset($_SESSION['employee'])){
    header("Location: login.php");
    exit;
}

$user = $_SESSION['employee'];

if($user['role'] != 'admin' && $user['role'] != 'driver'){
    header("Location: dashboardcust.php");
    exit;
}

$driver_id = $user['id'] ?? 0;
$selected_date = $_GET['date'] ?? date('Y-m-d');


/* ===============================
   FILTER
================================ */
$filter = $_GET['filter'] ?? 'pending';

if($filter == 'pending'){

    if($user['role'] == 'admin'){

        $where = "
            source='customer'
            AND driver_id IS NULL
            AND status='pending'
            AND payment_status='success'
        ";

    }else{

        $where = "
            source='customer'
            AND driver_id='$driver_id'
            AND status='pending'
            AND payment_status='success'
        ";
    }
}

elseif($filter == 'delivery'){

    if($user['role'] == 'admin'){
        $where = "
            source='customer'
            AND driver_id IS NOT NULL
            AND (status='delivery' OR status='process')
        ";
    } else {
        $where = "
            source='customer'
            AND driver_id='$driver_id'
            AND (status='delivery' OR status='process')
        ";
    }
}

elseif($filter == 'done'){

    if($user['role'] == 'admin'){
        $where = "
            source='customer'
            AND DATE(created_at)='$selected_date'
            AND (status='done' OR status='delivered')
        ";
    } else {
        $where = "
            source='customer'
            AND driver_id='$driver_id'
            AND DATE(created_at)='$selected_date'
            AND (status='done' OR status='delivered')
        ";
    }
}

else{
    $where = "driver_id IS NULL AND status='pending'";
}

/* ===============================
   TAKE ORDER
================================ */
if(isset($_GET['take_order'])){

    if($user['role'] != 'driver'){
        echo "
        <script>
            window.onload = function(){
                showAccessPopup();
            }
        </script>
        ";
    } else {

        $id = (int)$_GET['id'];

        $driver_name = $user['name'] ?? 'Courier';

        mysqli_query($conn, "
            UPDATE sales
            SET
                driver_id='$driver_id',
                driver_name='$driver_name',
                status='process',
                order_status='confirmed',
                confirmed_at = NOW()
            WHERE id='$id'
        ");

        header("Location: driver_orders.php?id=$id");
        exit;
    }
}

/* ===============================
   GET DATA
================================ */
$orders = mysqli_query($conn, "
    SELECT * FROM sales
    WHERE $where
    ORDER BY id DESC
");


if($user['role'] == 'admin'){

    $earningQuery = "
    SELECT SUM(total) as total
    FROM sales
    WHERE source='customer'
    AND DATE(created_at)='$selected_date'
    AND (status='done' OR status='delivered')
";

    $earningTitle = "Revenue";
    $earningDesc = "Total pharmacy sales";
}
else{

    $earningQuery = "
        SELECT SUM(delivery_fee) as total
        FROM sales
        WHERE source='customer'
        AND driver_id='$driver_id'
        AND DATE(created_at)='$selected_date'
        AND (status='done' OR status='delivered')
    ";

    $earningTitle = "Earnings";
    $earningDesc = "Delivery fees earned";
}


$earningData = mysqli_fetch_assoc(
    mysqli_query($conn, $earningQuery)
);


if($user['role'] == 'admin'){
    $doneTodayQuery = "
        SELECT *
        FROM sales
        WHERE source='customer'
        AND DATE(created_at)='$selected_date'
        AND (status='done' OR status='delivered')
    ";
}
else{
    $doneTodayQuery = "
        SELECT *
        FROM sales
        WHERE source='customer'
        AND driver_id='$driver_id'
        AND DATE(created_at)='$selected_date'
        AND (status='done' OR status='delivered')
    ";
}

if($user['role'] == 'admin'){
    $deliveryCount = mysqli_num_rows(mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE source='customer'
        AND driver_id IS NOT NULL
        AND (status='delivery' OR status='process')
    "));
}else{
    $deliveryCount = mysqli_num_rows(mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE source='customer'
        AND driver_id='$driver_id'
        AND (status='delivery' OR status='process')
    "));
}

?>


<!DOCTYPE html>
<html>
<head>
<title>Order Management</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<style>

/* BODY */
body{
    margin:0;
    font-family:'Inter','Segoe UI',sans-serif;
    background:url('image/bg.png') no-repeat center/cover;
    color:#4b3b2a;
    min-height:100vh;
}


body::before{
    content:"";
    position:fixed;
    inset:0;
    background:rgba(255,255,255,0.5);
    backdrop-filter:blur(6px);
    z-index:-1;
}

/* TOPBAR */
.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:10px 24px;
    background:#c8b79e;
    width:100%;
    box-sizing:border-box;
}

.brand{
    display:flex;
    align-items:center;
    gap:10px;
}

.brand img{
    width:48px;
}

.top-left{
    font-family:'Playfair Display', serif;
    font-size:18px;
    font-weight:600;
    color:#4b3b2a;
    white-space:nowrap;
}

.driver-greeting{
    display:flex;
    align-items:center;
    gap:12px;
    text-align:right;
    text-decoration:none;
    cursor:pointer;
    margin-left:auto;
}

.driver-text{
    display:flex;
    flex-direction:column;
    align-items:flex-end;
}

.greet-title{
    font-size:18px;
    font-weight:700;
    color:#4b3b2a;
    margin:0;
}

.greet-sub{
    font-size:14px;
    color:#6f604f;
    margin-top:2px;
    font-weight:500;
}

.profile-avatar{
    width:68px;
    height:68px;
    border-radius:50%;
    background:#b8a589;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:24px;
    color:white;
    box-shadow:none;
    transition:0.3s;
    margin-left:4px;
    flex-shrink:0;
}

.driver-greeting:hover .profile-avatar{
    background:#a89272;
    transform:translateY(-1px);
}


/* SEARCH */
.search-wrapper{
    padding:20px 40px 6px;
}


.search-bar{
    background:rgba(255,255,255,0.65);
    border-radius:20px;
    padding:3px;
    box-shadow:0 4px 12px rgba(0,0,0,0.04);
}


.search-bar input{
    width:100%;
    padding:12px 18px;
    border:none;
    outline:none;
    border-radius:20px;
    background:transparent;
    font-size:14px;
    color:#4b3b2a;
}


.search-bar:focus-within{
    box-shadow:0 0 0 2px rgba(75,59,42,0.12);
}


/* FILTER */
.filter-bar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:10px 40px 0;
}

.date-filter-wrap{
    position:relative;
    display:inline-flex;
    align-items:center;
    width:165px;
    height:34px;
    background:linear-gradient(145deg,#ffffff,#f8f2ea);
    border:1px solid rgba(255,255,255,0.85);
    border-radius:999px;
    box-shadow:
        0 4px 10px rgba(139,101,67,0.08),
        inset 0 1px 0 rgba(255,255,255,0.9);
    overflow:visible;
    transition:.25s ease;
}

.date-filter-wrap:hover{
    transform:translateY(-1px);
    box-shadow:
        0 8px 18px rgba(139,101,67,0.12),
        inset 0 1px 0 rgba(255,255,255,1);
}

.date-icon{
    font-size:14px;
    padding-left:10px;
    flex-shrink:0;
}

#dateFilter{
    border:none;
    outline:none;
    background:transparent;
    width:95px;
    height:100%;
    padding:0 6px;
    font-size:13px;
    font-weight:700;
    color:#4b3b2a;
    cursor:pointer;
    font-family:'Segoe UI', sans-serif;
    flex:none;
    letter-spacing:0.2px;
}

.date-arrow{
    width:28px;
    height:100%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:8px;
    font-weight:700;
    color:#8b6543;
    border-left:1px solid rgba(139,101,67,0.10);
    flex-shrink:0;
    pointer-events:auto;
    cursor:pointer;
}

.numInputWrapper span{
    display:none !important;
}

.stats-row{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:14px;
    padding:14px 40px 8px;
}


.stat-card{
    background:rgba(255,255,255,0.95);
    border-radius:16px;
    padding:16px 28px;
    display:flex;
    align-items:center;
    gap:16px;
    text-decoration:none;
    color:#4b3b2a;
    box-shadow:0 4px 12px rgba(0,0,0,0.04);
    transition:.2s;
    min-height:110px;
}


.stat-card:hover{
    transform:translateY(-2px);
}


.active-stat{
    border:1.5px solid #8b6543;
    box-shadow:0 6px 16px rgba(139,101,67,0.12);
}


.stat-icon{
    width:65px;
    height:62px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:30px;
    flex-shrink:0;
}


.pending-icon{
    background:#ffe7a8;
}


.pending-card .stat-number{
    color:#c88600;
}


.delivery-icon{
    background:#c8e2ff;
}


.delivery-card .stat-number{
    color:#2f78d1;
}


.done-icon{
    background:#d6f5df;
}


.done-card .stat-number{
    color:#22b35a;
}


.earning-icon{
    background:#ffe7cf;
}


.earning-card .stat-number{
    color:#c97a2b;
}


.stat-title{
    font-size:18px;
    color:#7a6857;
    font-weight:600;
    margin-bottom:10px;
}


.stat-number{
    font-size:25px;
    font-weight:800;
    margin-bottom:10px;
    line-height:1;
}


.stat-desc{
    font-size:15px;
    color:#9a8a78;
    margin-top:6px;
}


/* CONTAINER */
.container{
    padding:16px 40px 30px;
}


/* CARD */
.order-card{
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:rgba(255,255,255,0.92);
    padding:18px 20px;
    border-radius:24px;
    margin-bottom:10px;
    border-left:5px solid #b89c74;
    box-shadow:0 6px 18px rgba(0,0,0,0.05);
    transition:0.2s;
    cursor:pointer;
}


.order-card:hover{
    transform:translateY(-2px);
    box-shadow:0 10px 24px rgba(0,0,0,0.08);
}


/* LEFT */
.order-left{
    display:flex;
    flex-direction:column;
    gap:8px;
}


.order-title{
    font-size:16px;
    font-weight:700;
    color:#a28f78;
}


.name{
    font-size:18px;
    font-weight:700;
    color:#2f2f2f;
}


.address{
    display:flex;
    align-items:flex-start;
    gap:7px;
    font-size:15px;
    color:#5f5244;
    line-height:1.4;
    margin-top:2px;
}


.address::before{
    content:"📍";
    font-size:15px;
}


/* INFO */
.info-row{
    display:flex;
    gap:14px;
    flex-wrap:wrap;


    font-size:13px;


    color:#7b6b58;


    margin-top:4px;
}


.info-item{
    display:flex;
    align-items:center;
    gap:5px;
}

.area-badge{
    background:#f5efe6;
    color:#8b6543;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
    border:1px solid #e7dccf;
}

/* DATE */
.date{
    font-size:13px;
    color:#8b7a68;
    margin-top:3px;
}


/* RIGHT */
.order-right{
    display:flex;
    flex-direction:column;
    align-items:flex-end;
    gap:10px;
}


/* PRICE */
.price{
    font-size:18px;
    font-weight:700;
    color:#2f2f2f;
}


/* BADGE */
.badge{
    height:38px;
    padding:0 22px;
    border-radius:999px;
    font-size:13px;
    font-weight:700;
    display:flex;
    align-items:center;
    justify-content:center;
    min-width:90px;
    margin-top:8px;
}


.pending{
    background:#f6df97;
    color:#8a5d00;
}


.delivery{
    background:#d9ecff;
    color:#0077cc;
}


.done{
    background:#dff4e5;
    color:#1f9d55;
}


/* BUTTON */
.btn{
    background:#8b6543;
    color:white;
    border:none;
    height:38px;
    padding:0 22px;
    border-radius:999px;
    font-size:13px;
    font-weight:700;
    display:flex;
    align-items:center;
    justify-content:center;
    min-width:90px;
    text-decoration:none;
    transition:0.2s;
}


.btn:hover{
    background:#4a3626;
}


/* EMPTY */
.empty{
    text-align:center;
    margin-top:100px;
    font-size:16px;
    color:#6b5a45;
}

.access-popup{
    position:fixed;
    inset:0;
    background:rgba(32,24,18,0.45);
    backdrop-filter:blur(8px);
    display:none;
    align-items:center;
    justify-content:center;
    z-index:99999;
    animation:fadeIn .3s ease;
}

.popup-box{
    width:460px;
    max-width:90%;
    background:linear-gradient(145deg,#ffffff,#f8f2ea);
    border-radius:30px;
    padding:38px 34px;
    text-align:center;
    box-shadow:0 25px 60px rgba(0,0,0,0.18);
    border:1px solid rgba(255,255,255,0.8);
    animation:popUp .35s ease;
}

.popup-icon{
    width:82px;
    height:82px;
    margin:0 auto 20px;
    border-radius:50%;
    background:linear-gradient(135deg,#ffdfdf,#ffd0d0);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:38px;
    box-shadow:0 10px 25px rgba(255,120,120,0.25);
}

.popup-box h2{
    margin:0;
    font-size:30px;
    font-weight:800;
    color:#4b3b2a;
}

.popup-box p{
    margin:16px 0 28px;
    font-size:16px;
    line-height:1.7;
    color:#7b6b58;
}

.popup-box button{
    border:none;
    background:linear-gradient(135deg,#8b6543,#6d4d31);
    color:white;
    padding:14px 34px;
    border-radius:999px;
    font-size:15px;
    font-weight:700;
    cursor:pointer;
    transition:.2s;
    box-shadow:0 8px 20px rgba(139,101,67,0.22);
}

.popup-box button:hover{
    transform:translateY(-2px);
}

@keyframes fadeIn{
    from{opacity:0;}
    to{opacity:1;}
}

@keyframes popUp{
    from{
        opacity:0;
        transform:scale(.85) translateY(20px);
    }
    to{
        opacity:1;
        transform:scale(1) translateY(0);
    }
}

.driver-toast{
    position:fixed;
    top:95px;
    right:30px;
    width:360px;
    background:rgba(255,255,255,0.96);
    border-left:6px solid #8b6543;
    border-radius:20px;
    padding:18px 18px 18px 20px;
    box-shadow:0 14px 35px rgba(0,0,0,0.14);
    display:none;
    z-index:99999;
    animation:slideIn .35s ease;
}

.toast-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:8px;
}

.toast-title{
    font-size:18px;
    font-weight:800;
    color:#4b3b2a;
}

.toast-close{
    background:none;
    border:none;
    font-size:22px;
    cursor:pointer;
    color:#7b6b58;
    font-weight:700;
}

.toast-close:hover{
    color:#4b3b2a;
}

.toast-msg{
    font-size:14px;
    color:#6d5f52;
    line-height:1.5;
}

@keyframes slideIn{
    from{
        opacity:0;
        transform:translateX(40px);
    }
    to{
        opacity:1;
        transform:translateX(0);
    }
}

.back-btn{
    background:#8b6543;
    color:white;
    text-decoration:none;
    padding:12px 22px;
    border-radius:999px;
    font-size:15px;
    font-weight:600;
    transition:.2s;
    box-shadow:0 4px 12px rgba(139,101,67,0.18);
}

.back-btn:hover{
    background:#6d4d31;
    transform:translateY(-2px);
}

/* DESKTOP FLATPICKR MODERN */
.flatpickr-calendar{
    width:320px !important;
    border:none !important;
    border-radius:22px !important;
    background:rgba(255,255,255,0.96) !important;
    backdrop-filter:blur(18px);
    box-shadow:
        0 20px 50px rgba(75,59,42,0.16),
        0 4px 14px rgba(139,101,67,0.08) !important;
    padding:14px !important;
    font-family:'Inter','Segoe UI',sans-serif !important;
}

.flatpickr-months{
    padding:4px 2px 14px !important;
    align-items:center;
}

.flatpickr-current-month{
    font-size:18px !important;
    font-weight:700 !important;
    color:#4b3b2a !important;
}

.flatpickr-current-month .flatpickr-monthDropdown-months,
.flatpickr-current-month input.cur-year{
    font-size:18px !important;
    font-weight:700 !important;
    color:#4b3b2a !important;
    border:none !important;
    background:transparent !important;
}

.flatpickr-prev-month,
.flatpickr-next-month{
    width:28px !important;
    height:28px !important;
    z-index:999 !important;
    pointer-events:auto !important;
    cursor:pointer !important;
    border-radius:8px !important;
    background:transparent !important;
    display:flex !important;
    align-items:center;
    justify-content:center;
    transition:.15s ease;
    top:14px !important;
}

.flatpickr-prev-month:hover,
.flatpickr-next-month:hover{
    background:transparent !important;
}

.flatpickr-prev-month svg,
.flatpickr-next-month svg{
    width:8px !important;
    height:8px !important;
    fill:#6d4d31 !important;
}

.flatpickr-weekdays{
    margin-bottom:10px !important;
}

.flatpickr-weekday{
    font-size:12px !important;
    font-weight:700 !important;
    color:#9a8570 !important;
}

.flatpickr-days{
    width:100% !important;
}

.flatpickr-day{
    width:40px !important;
    height:40px !important;
    line-height:40px !important;
    border-radius:14px !important;
    font-size:14px !important;
    font-weight:600 !important;
    color:#4b3b2a !important;
    transition:.2s ease;
}

.flatpickr-day:hover{
    background:#f3ebe2 !important;
    transform:scale(1.05);
}

.flatpickr-day.today{
    border:1.5px solid #b89c74 !important;
}

.flatpickr-day.selected{
    background:linear-gradient(135deg,#8b6543,#6d4d31) !important;
    border:none !important;
    color:white !important;
    box-shadow:0 6px 16px rgba(139,101,67,0.28);
}

.flatpickr-current-month input.cur-year{
    border:none !important;
    background:transparent !important;
    font-size:18px !important;
    font-weight:700 !important;
    color:#4b3b2a !important;
    width:58px !important;
    text-align:center !important;
    outline:none !important;
    box-shadow:none !important;
}

.year-picker-popup{
    position:absolute;
    top:58px;
    left:50%;
    transform:translateX(-50%);
    width:230px;
    max-height:220px;
    overflow-y:auto;
    background:rgba(255,255,255,0.98);
    backdrop-filter:blur(12px);
    border-radius:18px;
    box-shadow:0 16px 35px rgba(75,59,42,0.18);
    padding:14px;
    display:none;
    z-index:999999;
    scrollbar-width:thin;
    scrollbar-color:#b89c74 transparent;
}

.year-picker-popup::-webkit-scrollbar{
    width:6px;
}

.year-picker-popup::-webkit-scrollbar-track{
    background:transparent;
}

.year-picker-popup::-webkit-scrollbar-thumb{
    background:#b89c74;
    border-radius:999px;
}

.year-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:10px;
}

.year-item{
    padding:10px 0;
    border-radius:12px;
    text-align:center;
    font-size:14px;
    font-weight:700;
    color:#4b3b2a;
    cursor:pointer;
    transition:.2s ease;
    background:#f8f2ea;
}

.year-item:hover{
    background:#8b6543;
    color:white;
    transform:translateY(-2px);
}

.driver-text{
    min-width:auto;
}

.priority-badge{
    display:inline-flex;
    align-items:center;

    margin-left:8px;
    padding:3px 10px;

    border-radius:999px;
    font-size:11px;
    font-weight:700;
}

.priority-badge.high{
    background:#fff4e5;
    color:#d97706;
    border:1px solid #ffd8a8;
}

.priority-badge.urgent{
    background:#ffe5e5;
    color:#dc2626;
    border:1px solid #fecaca;
}

@media only screen and (max-width:768px){

html,
body{
    min-height:100dvh !important;
    overflow-x:hidden !important;
}

body{
    padding-bottom:30px !important;
}

/* background blur layer extend sampe bawah */
body::before{
    content:"" !important;
    position:fixed !important;
    top:0 !important;
    left:0 !important;
    right:0 !important;
    bottom:-120px !important;
    background:rgba(255,255,255,0.5) !important;
    backdrop-filter:blur(6px) !important;
    z-index:-1 !important;
}

.container{
    min-height:calc(100dvh - 86px) !important;
    padding-bottom:40px !important;
}

/* TOPBAR */
.topbar{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    z-index:9999;
    height:82px !important;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:10px 12px !important;
    background:#c8b79e;
    box-sizing:border-box;
}

.brand{
    display:flex;
    align-items:center;
    gap:8px;
    width:auto;
    flex:1;
    min-width:0;
}

.brand img{
    width:30px !important;
    height:30px !important;
    margin-left:2px;
}

.brand h2{
    font-size:16px;
    text-align:center;
}

.top-left{
    font-size:13px !important;
    font-weight:700 !important;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

/* greeting kanan */
  .driver-greeting{
        position:absolute !important;
        right:12px !important;
        top:45% !important;
        transform:translateY(-50%) !important;

        display:flex !important;
        flex-direction:column !important;
        align-items:center !important;
    }

/* PROFILE PALING ATAS */
.profile-avatar{
    width:34px !important;
    height:34px !important;
    font-size:13px !important;
    border-radius:50% !important;
    margin-bottom: 3px;
    display:flex !important;
    align-items:center !important;
    justify-content:center !important;
    background:#b8a589 !important;
    order:1 !important;
}

/* TEXT DI BAWAH PROFILE */
.driver-text{
    display:flex !important;
    flex-direction:column !important;
    align-items:center !important;
    text-align:center !important;
    line-height:1 !important;
    order:2 !important;
    margin :-4px !important;
}

/* HI */
.greet-title{
    font-size:9px !important;
    font-weight:700 !important;
    color:#4b3b2a !important;
}

/* NAMA */
.greet-sub{
    display:none !important;
}

/* SEARCH */
.search-wrapper{
    padding:100px 14px 8px !important;
}

.search-bar input{
    height:30px !important;
    padding:0 12px !important;
    font-size:11px !important;
}

/* FILTER */
.filter-bar{
    padding:0 12px 14px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
}

.date-filter-wrap{
    width:125px;
    height:34px;
    border-radius:999px;
    box-shadow:none;
}

.date-icon{
    font-size:10px;
}

#dateFilter{
    width:72px;
    font-size:10px;
}

.date-arrow{
    width:18px;
    font-size:6px;
}

.back-btn{
    height:28px;
    padding:0 11px;
    font-size:8.5px;
    font-weight:600;
    border-radius:999px;
    white-space:nowrap;

    display:flex;
    align-items:center;
    justify-content:center;

    background:#8b6543;
    box-shadow:0 2px 6px rgba(139,101,67,0.15);
}

/* STATS */
.stats-row{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:10px;
    padding:0 12px 14px;
}

.stat-card{
    min-height:82px !important;
    padding:8px 6px !important;
    border-radius:14px !important;
    display:flex !important;
    flex-direction:column !important;
    justify-content:center !important;
    align-items:center !important;
    text-align:center !important;
    gap:2px !important;
}

.stat-icon{
    width:26px !important;
    height:26px !important;
    font-size:13px !important;
    margin-bottom:3px !important;
}

.stat-title{
    font-size:12px !important;
    margin-bottom:3px !important;
    line-height:1.3 !important;
    letter-spacing:0.3px !important;
}

.stat-number{
    font-size:14px !important;
    line-height:1.2 !important;
    letter-spacing:0.2px !important;
    margin-bottom:3px !important;
}

.stat-desc{
    font-size:8px !important;
    margin-bottom:3px !important;
    line-height:1.4 !important;
    letter-spacing:0.2px !important;
}

/* ORDER LIST */
.container{
    padding:0 10px 16px !important;
}

.order-card{
    padding:10px 12px !important;
    border-radius:16px !important;

    display:flex !important;
    flex-direction:row !important;
    justify-content:space-between !important;
    align-items:flex-start !important;
    gap:10px !important;

    overflow:hidden !important;
    transition:.2s ease !important;
}

.order-card:hover{
    background:rgba(255,255,255,0.98) !important;
    transform:translateY(-2px);
    box-shadow:0 8px 18px rgba(0,0,0,0.08) !important;
}

/* LEFT */
.order-left{
    flex:1 !important;
    gap:4px !important;
}

.order-title{
    font-size:10px !important;
    margin:0 !important;
    color:#9b8a78 !important;
}

.name{
    font-size:14px !important;
    margin:0 !important;
    line-height:1.2 !important;
}

.address{
    font-size:10px !important;
    line-height:1.3 !important;
    gap:4px !important;
    margin:0 !important;
}

.address::before{
    font-size:10px !important;
}

.info-row{
    gap:6px !important;
    flex-wrap:wrap !important;
    font-size:9px !important;
    margin-top:2px !important;
}

.date{
    font-size:8px !important;
    margin-top:2px !important;
    color:#8b7a68 !important;
}

/* RIGHT */
.order-right{
    width:auto !important;
    align-items:flex-end !important;
    gap:6px !important;
    flex-shrink:0 !important;
}

.price{
    font-size:14px !important;
    font-weight:700 !important;
    text-align:right !important;
    white-space:nowrap !important;
}

/* STATUS */
.badge{
    width:90px !important;
    height:26px !important;
    min-width:unset !important;
    border-radius:999px !important;
    font-size:9px !important;
    padding:0 !important;
}

/* BUTTON */
.btn{
    width:90px !important;
    height:28px !important;
    min-width:unset !important;
    border-radius:999px !important;
    font-size:9px !important;
    padding:0 !important;
}

.empty{
    margin-top:50px !important;
    font-size:12px !important;
} 

/* CALENDAR */
.flatpickr-calendar{
    width:250px !important;
    max-width:250px !important;
}

.flatpickr-day{
    width:30px !important;
    height:30px !important;
    line-height:30px !important;
    font-size:10px !important;
}

.access-popup{
    padding:16px !important;
}

.popup-box{
    width:280px !important;
    max-width:90% !important;
    padding:24px 20px !important;
    border-radius:22px !important;
}

.popup-icon{
    width:56px !important;
    height:56px !important;
    font-size:26px !important;
    margin:0 auto 14px !important;
}

.popup-box h2{
    font-size:18px !important;
    margin:0 0 10px 0 !important;
}

.popup-box p{
    font-size:12px !important;
    line-height:1.6 !important;
    margin:0 0 18px 0 !important;
}

.popup-box button{
    padding:10px 20px !important;
    font-size:12px !important;
    border-radius:999px !important;
}

.driver-toast{
    width:260px !important;
    max-width:90% !important;
    left:50% !important;
    transform:translateX(-50%) !important;
    top:90px !important;
    padding:12px 14px !important;
    border-radius:14px !important;
    border-left:4px solid #8b6543 !important;
}

.toast-header{
    margin-bottom:3px !important;
}

.toast-title{
    font-size:13px !important;
    font-weight:700 !important;
}

.toast-msg{
    font-size:10px !important;
    line-height:1.3 !important;
    color:#7b6b58 !important;
}

.toast-close{
    font-size:15px !important;
}

.priority-badge{
    font-size:7px !important;
    padding:2px 6px !important;
    margin-left:3px !important;
}
}

</style>
</head>

<body>

<div class="topbar">

    <div class="brand">
        <img src="icon/logo.png">


        <div class="top-left">
            Apotek Keluarga - Admin
        </div>
    </div>

    <a href="profile.php" class="driver-greeting">

    <div class="driver-text">
    <div class="greet-title">
        Hi, <?= $user['name'] ?? 'Driver' ?>
    </div>

    <div class="greet-sub">
        <?= $user['role'] == 'admin'
            ? "Manage Delivery Orders 💊"
            : "Ready for today's deliveries 🚚" ?>
    </div>
</div>

    <div class="profile-avatar">
        👤
    </div>

</a>

</div>
<!-- SEARCH -->
<div class="search-wrapper">
    <div class="search-bar">
        <input type="text" id="searchInput" placeholder="Search customer or address...">
    </div>
</div>


<!-- FILTER -->
<div class="filter-bar">
    <div class="date-filter-wrap">
    <span class="date-icon">📅</span>
    <input type="text" id="dateFilter" value="<?= $selected_date ?>"readonly>
    <span class="date-arrow">▼</span>
</div>

    <?php if($user['role'] == 'admin'): ?>
    <a href="dashboard.php" class="back-btn">
        ← Back
    </a>
<?php endif; ?>

</div>

<div class="stats-row">

    <a href="?filter=pending" class="stat-card pending-card <?= ($filter=='pending') ? 'active-stat' : '' ?>">
        <div class="stat-icon pending-icon">📋</div>
        <div>
            <div class="stat-title">Pending Orders</div>
            <div class="stat-number">
     

   <?php
if($user['role'] == 'admin'){
    $pendingCount = mysqli_num_rows(mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE source='customer'
        AND driver_id IS NULL
        AND status='pending'
        AND payment_status='success'
    "));
}else{
    $pendingCount = mysqli_num_rows(mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE source='customer'
        AND driver_id='$driver_id'
        AND status='pending'
        AND payment_status='success'
    "));
}
?>

<?= $pendingCount ?>


    </div>
        <div class="stat-desc">Need to take</div>
    </div>
    </a>


    <a href="?filter=delivery" class="stat-card delivery-card <?= ($filter=='delivery') ? 'active-stat' : '' ?>">
        <div class="stat-icon delivery-icon">🚚</div>
        <div>
            <div class="stat-title">On Delivery</div>
            <div class="stat-number">
    <?= $deliveryCount ?>
</div>
        <div class="stat-desc">In progress</div>
    </div>
    </a>


    <a href="?filter=done" class="stat-card done-card <?= ($filter=='done') ? 'active-stat' : '' ?>">
    <div class="stat-icon done-icon">✅</div>
    <div>
        <div class="stat-title">Completed Orders</div>
        <div class="stat-number">
            <?= mysqli_num_rows(mysqli_query($conn, $doneTodayQuery)) ?>
        </div>
            <div class="stat-desc">Orders done</div>
    </div>
</a>


    <div class="stat-card earning-card">
        <div class="stat-icon earning-icon">💰</div>
        <div>
            <div class="stat-title"><?= $earningTitle ?></div>
            <div class="stat-number">
                Rp <?= number_format($earningData['total'] ?? 0) ?>
            </div>
            <div class="stat-desc">
                <?= $earningDesc ?>
            </div>
        </div>
    </div>


</div>


<!-- CONTENT -->
<div class="container">


<?php if(mysqli_num_rows($orders) == 0): ?>


    <div class="empty">
        No available orders
    </div>


<?php endif; ?>


<?php while($row = mysqli_fetch_assoc($orders)): ?>


<?php
$distance = "-";
$time = "-";

$driverLat = null;
$driverLng = null;

if(!empty($row['driver_name'])){

    $loc = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT latitude, longitude
        FROM driver_locations
        WHERE driver_name='".mysqli_real_escape_string($conn,$row['driver_name'])."'
        LIMIT 1
    "));

    if($loc){
        $driverLat = $loc['latitude'];
        $driverLng = $loc['longitude'];
    }
}

$customerLat = $row['latitude'];
$customerLng = $row['longitude'];

if(
    $driverLat &&
    $driverLng &&
    $customerLat &&
    $customerLng
){

    $url =
    "https://router.project-osrm.org/route/v1/driving/" .
    $driverLng . "," . $driverLat . ";" .
    $customerLng . "," . $customerLat .
    "?overview=false";

    $json = @file_get_contents($url);

    if($json){

        $route = json_decode($json,true);

        if(isset($route['routes'][0])){

            $distance =
                round($route['routes'][0]['distance']/1000,1) . " km";

            $time =
                ceil($route['routes'][0]['duration']/60) . " min";

        }

    }

}
?>

<?php
$status = $row['status'] ?? 'pending';

$order_minutes = floor(
    (time() - strtotime($row['created_at'])) / 60
);

$order_date = date('Y-m-d', strtotime($row['created_at']));
$today = date('Y-m-d');

$priority = '';

if($status == 'pending'){

    // beda hari otomatis urgent
    if($order_date != $today){
        $priority = 'urgent';
    }

    // >40 menit = urgent
    elseif($order_minutes >= 40){
        $priority = 'urgent';
    }

    // 20–39 menit = high priority
    elseif($order_minutes >= 20){
        $priority = 'high';
    }

}
?>

<?php if($status == 'process' || $status == 'delivery'): ?>
<div class="order-card"
     onclick="<?= $user['role'] == 'driver'
        ? "window.location.href='driver_orders.php?id={$row['id']}'"
        : "showAccessPopup()" ?>"
     data-name="<?= strtolower($row['customer_name']) ?>"
     data-address="<?= strtolower($row['address']) ?>">

<?php elseif($status == 'done' || $status == 'delivered'): ?>
<div class="order-card"
     onclick="window.location.href='driver_orders.php?id=<?= $row['id'] ?>'"
     data-name="<?= strtolower($row['customer_name']) ?>"
     data-address="<?= strtolower($row['address']) ?>">

<?php else: ?>
<div class="order-card"
     data-name="<?= strtolower($row['customer_name']) ?>"
     data-address="<?= strtolower($row['address']) ?>">
<?php endif; ?>

    <!-- LEFT -->
    <div class="order-left">


        <div class="order-title">
    Order #<?= $row['id'] ?>

    <?php if($priority == 'high'): ?>
        <span class="priority-badge high">
            High Priority
        </span>

    <?php elseif($priority == 'urgent'): ?>
        <span class="priority-badge urgent">
            Urgent
        </span>

    <?php endif; ?>
</div>


        <div class="name">
            <?= $row['customer_name'] ?>
        </div>


        <div class="address">
            <?= $row['address'] ?>
        </div>

        <?php
        if(
            $user['role'] == 'admin' &&
            !empty($row['driver_name']) &&
            ($status == 'process' || $status == 'delivery')
        ):
        ?>
        <div class="driver-badge">
            🚚 Driver: <?= htmlspecialchars($row['driver_name']) ?>
        </div>
        <?php endif; ?>

        <div class="info-row">

        <div class="info-item">
            🚚 <?= $distance ?> • <?= $time ?>
        </div>

        <div class="info-item">
            💰 <?= $row['payment_method'] ?? 'Cash' ?>
        </div>

        <?php if(!empty($row['destination'])): ?>
        <div class="info-item area-badge">
    📍 <?= $row['destination'] ?? 'KOSONG' ?>
</div>
        <?php endif; ?>

    </div>

        <div class="date">
            <?= date('d M Y, H:i', strtotime($row['created_at'])) ?>
        </div>

    </div>


    <!-- RIGHT -->
    <div class="order-right">

        <div class="price">
            Rp <?= number_format($row['total']) ?>
        </div>

        <?php
        if($status == 'pending'){
            echo "<div class='badge pending'>Pending</div>";
        }
        elseif($status == 'delivery' || $status == 'process'){
            echo "<div class='badge delivery'>On Delivery</div>";
        }
        elseif($status == 'done' || $status == 'delivered'){
            echo "<div class='badge done'>Completed</div>";
        }
        ?>

        <?php if($status == 'pending'): ?>
            <a href="?take_order=1&id=<?= $row['id'] ?>" class="btn">
                Take Order
            </a>
        <?php endif; ?>
    </div>
</div>

<?php endwhile; ?>

<?php if($user['role'] == 'driver'): ?>
<div id="driverToast" class="driver-toast">
    
    <div class="toast-header">
        <div class="toast-title">🚚 New Delivery Request</div>
        <button class="toast-close" onclick="closeDriverToast()">✕</button>
    </div>

    <div class="toast-msg">
        A new customer order is ready for delivery pickup.
    </div>

</div>
<?php endif; ?>

</div>

<script>


/* SEARCH */
const searchInput = document.getElementById("searchInput");


searchInput.addEventListener("keyup", function(){


    let keyword = this.value.toLowerCase();


    let cards = document.querySelectorAll(".order-card");


    cards.forEach(card => {


        let name = card.getAttribute("data-name");


        let address = card.getAttribute("data-address");


        card.style.display =
            name.includes(keyword) || address.includes(keyword)
            ? "flex"
            : "none";
    });


});

/* DATE FILTER */
const cards = document.querySelectorAll(".order-card");

const fp = flatpickr("#dateFilter", {
    dateFormat: "Y-m-d",
    defaultDate: "<?= $selected_date ?>",
    clickOpens: true,
    allowInput: false,

    onReady: function(selectedDates, dateStr, instance){

    const yearWrapper = instance.calendarContainer.querySelector(".numInputWrapper");

    const popup = document.createElement("div");
    popup.className = "year-picker-popup";

    const grid = document.createElement("div");
    grid.className = "year-grid";

    const years = [];

    for(let y = 2035; y >= 2015; y--){
        years.push(y);
    }

    years.forEach(y => {
        const item = document.createElement("div");
        item.className = "year-item";
        item.textContent = y;

        item.addEventListener("click", function(e){
            e.stopPropagation();
            instance.changeYear(y);
            popup.style.display = "none";
        });

        grid.appendChild(item);
    });

    popup.appendChild(grid);
    instance.calendarContainer.appendChild(popup);

    yearWrapper.addEventListener("click", function(e){
        e.stopPropagation();
        popup.style.display =
            popup.style.display === "block"
            ? "none"
            : "block";
    });

    document.addEventListener("click", function(){
        popup.style.display = "none";
    });
},

    onChange: function(selectedDates, dateStr) {

    window.location.href =
        "order_mgt.php?filter=<?= $filter ?>&date=" + dateStr;

}
});

document.querySelector(".date-filter-wrap").addEventListener("click", function(){
    fp.open();
});

document.querySelector(".date-arrow").addEventListener("click", function(e){
    e.stopPropagation();
    fp.open();
});
</script>

<div id="accessPopup" class="access-popup">
    <div class="popup-box">
        <div class="popup-icon">🚫</div>
        <h2>Access Restricted</h2>
        <p>
            Only delivery drivers are allowed to take customer orders.
            Admin accounts can monitor and manage orders only.
        </p>
        <button onclick="closePopup()">Got it</button>
    </div>
</div>

<script>
function showAccessPopup(){
    document.getElementById("accessPopup").style.display = "flex";
}

function closePopup(){
    document.getElementById("accessPopup").style.display = "none";
    window.history.replaceState({}, document.title, "order_mgt.php");
}
</script>

<?php if($user['role'] == 'driver'): ?>
<script>

let toastClosed = false;

function checkNewOrders(){

  if(toastClosed) return;

    fetch('check_driver_orders.php')

    .then(res => res.json())
    .then(data => {

        if(!data.show) return;

        const title = document.querySelector('.toast-title');
        const msg = document.querySelector('.toast-msg');

        if(data.type == 'new'){

            title.innerHTML =
                `🚚 New Order #${data.order_id}`;

            msg.innerHTML =
                'A customer order is waiting for a driver.';

        }else{

            title.innerHTML =
                `⏰ Reminder: Order #${data.order_id}`;

            msg.innerHTML =
                'This order is still waiting for pickup.';

        }

        document.getElementById('driverToast').style.display = 'block';

        fetch('mark_driver_notified.php');

    });

}

function closeDriverToast(){
    toastClosed = true;
    document.getElementById('driverToast').style.display = 'none';

    fetch('mark_driver_notified.php');
}

checkNewOrders();
setInterval(checkNewOrders, 10000);

</script>
<?php endif; ?>

</body>
</html>
