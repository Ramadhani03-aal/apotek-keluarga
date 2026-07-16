<?php
include "db.php";
session_start();

if(!isset($_SESSION['customer'])){
    header("Location: login.php");
    exit;
}

$order_id = $_GET['order_id'] ?? '';
$customer_name = $_SESSION['customer']['name'];
$showNoOrderPopup = false;
$data = null;

if($order_id != ''){

    $q = mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE midtrans_order_id='$order_id'
        AND customer_name='$customer_name'
        LIMIT 1
    ");

    $data = mysqli_fetch_assoc($q);

} else {

    $q = mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE customer_name='$customer_name'
        AND order_status != 'delivered'
        ORDER BY created_at DESC
        LIMIT 1
    ");

    $data = mysqli_fetch_assoc($q);
}

if(!$data){
    $showNoOrderPopup = true;
    $status = '';
} else {
    $status = $data['order_status'];
}

function isDone($current, $step){
    $steps = [
    'waiting_confirmation',
    'confirmed',
    'out_for_delivery',
    'delivered'
];

    return array_search($current, $steps)
        >= array_search($step, $steps);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<title>My Orders</title>
<link rel="stylesheet"
href="https://unpkg.com/leaflet/dist/leaflet.css"/>

<script
src="https://unpkg.com/leaflet/dist/leaflet.js">
</script>

<style>
body{
    margin:0;
    font-family:'Segoe UI', sans-serif;
    background:linear-gradient(135deg,#e9dfd2,#ddd0bf);
    color:#4b3b2a;
}

/* TOPBAR */
.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:15px 30px;
    background:#c8b79e;
}

.logo-area{
    display:flex;
    align-items:center;
    gap:18px;
}

.logo-area img{
    width:78px;
}

.greeting h1{
    margin:0;
    font-family:'Playfair Display', serif;
    font-size:24px;
    font-weight:700;
}

.top-back{
    border:none;
    background:linear-gradient(135deg, #7b5432 0%, #a77443 100%);
    color:white;
    padding:12px 20px;
    border-radius:16px;
    font-weight:600;
    cursor:pointer;
    font-size:13px;
    transition:.3s ease;
    box-shadow:0 8px 20px rgba(139,101,67,0.28);
    display:flex;
    align-items:center;
    gap:8px;
}

.top-back:hover{
    background:linear-gradient(135deg, #6a472a 0%, #8d6138 100%);
    transform:translateY(-2px);
}

/* MAIN */
.wrapper{
    width:90%;
    margin:25px auto 40px;
}
   

.page-title h2{
    margin:0;
    font-size:31px;
    font-family:'Playfair Display', serif;
    font-weight:700;
}

.page-title p{
    font-family:'Dancing Script', cursive;
    color:#6b523f;
    font-size:21px;
    font-weight:700;
    margin-top:4px;
    margin-bottom:18px;
    letter-spacing:.2px;
    line-height:1.2;
}

.content{
    display:grid;
    grid-template-columns:2fr 1fr;
    gap:30px;
    margin-top:20px;
    margin-buttom:20px;
}

.left-side{
    display:flex;
    flex-direction:column;
    gap:28px;
}

.right-side{
    display:flex;
    flex-direction:column;
}

.card,
.summary-card{
    background:rgba(255,255,255,0.92);
    border-radius:28px;
    padding:30px;
    box-shadow:0 12px 30px rgba(0,0,0,0.06);
    transition:.3s ease;
}

.card:hover,
.summary-card:hover{
    transform:translateY(-3px);
}

/* ORDER TOP */
.order-top{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    margin-bottom:20px;
}

.order-label{
    font-size:15px;
    font-weight:700;
    color:#7a6857;
    margin-bottom:8px;
    letter-spacing:1px;
}

.order-id{
    font-size:27px;
    font-weight:800;
}

.status-badge{
    background:#a77443;
    color:white;
    padding:10px 22px;
    border-radius:999px;
    font-size:14px;
    font-weight:700;
}

/* PROGRESS */
.progress-line{
    width:100%;
    height:10px;
    background:#ebe2d7;
    border-radius:999px;
    overflow:hidden;
    margin:25px 0 10px;
}

.progress-fill{
    height:100%;
    background:linear-gradient(90deg,#9a6d43,#b78652);
    border-radius:999px;
}

.progress-steps{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:45px;
    position:relative;
}

.progress-steps::before{
    content:'';
    position:absolute;
    top:32px;
    left:12%;
    right:12%;
    height:3px;
    background:#ddd;
    z-index:0;
}

.step{
    width:33%;
    text-align:center;
    position:relative;
    z-index:1;
}

.step-circle{
    width:64px;
    height:64px;
    border-radius:50%;
    margin:auto;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    background:white;
    border:2px solid #ddd;
    transition:.3s;
}

.done{
    background:#8b6543;
    color:white;
    border:none;
    box-shadow:0 0 20px rgba(139,101,67,.25);
}

.pending{
    color:#999;
}

.step-text{
    margin-top:15px;
    font-size:17px;
    font-weight:700;
}

/* TIMELINE*/
.timeline{
    position: relative;
    overflow: hidden;
    min-height: 380px;
    padding: 30px;
    border-radius: 28px;
    background:
        radial-gradient(
            circle at top right,
            rgba(224,193,149,0.45) 0%,
            rgba(243,232,215,0.25) 25%,
            transparent 55%
        ),
        linear-gradient(
            100deg,
            #ffffff 0%,
            #faf7f2 45%,
            #f7efe3 75%,
            #eddcc5 100%
        );
}

.timeline::before{
    display:none;
}

/* glow gradient kanan */
.timeline::after{
    content:'';
    position:absolute;
    top:0;
    right:0;
    width:45%;
    height:100%;
    background: radial-gradient(
        circle at top right,
        rgba(255,230,190,0.28),
        transparent 70%
    );
    z-index:0;
}

.timeline h3{
    margin:0 0 26px;
    font-size:26px;
    font-family:'Playfair Display', serif;
    color:#3f3024;
    position:relative;
    z-index:2;
}

.timeline-list{
    position:relative;
    z-index:2;
    width:100%;
    max-width:none;
}

.timeline-item{
    display:flex;
    gap:18px;
    position:relative;
    padding-bottom:26px;
}

.timeline-item:not(:last-child)::after{
    content:'';
    position:absolute;
    left:21px;
    top:46px;
    width:3px;
    height:100%;
    background:#d9ccbc;
    border-radius:999px;
}

.timeline-dot{
    width:44px;
    height:44px;
    border-radius:50%;
    background:linear-gradient(135deg,#9b6b3f,#b8824f);
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    font-size:15px;
    box-shadow:0 8px 18px rgba(139,101,67,.18);
}

.timeline-content{
    background:rgba(249,243,235,0.92);
    backdrop-filter: blur(8px);
    padding:18px 20px;
    border-radius:20px;
    width:100%;
    max-width:520px;
    box-shadow:0 8px 22px rgba(75,59,42,.06);
    border:1px solid rgba(255,255,255,.5);
}

.timeline-content h4{
    margin:0;
    font-size:17px;
    font-weight:700;
    color:#3f3024;
}

.timeline-content p{
    margin:8px 0;
    color:#7a6857;
    font-size:15px;
    line-height:1.5;
}

.timeline-time{
    font-size:14px;
    font-weight:700;
    color:#8b6543;
}

.delivery-proof-inline{
    margin-top:18px;
    display:flex;
    align-items:center;
    gap:20px;
    background:rgba(255,255,255,0.65);
    border-radius:18px;
    padding:18px;
    border:1px solid rgba(255,255,255,.6);
}

.delivery-proof-inline-img{
    width:250px;
    height:180px;
    object-fit:cover;
    border-radius:16px;
    box-shadow:0 8px 18px rgba(0,0,0,0.12);
    flex-shrink:0;
}

.delivery-proof-inline-text{
    display:flex;
    flex-direction:column;
    gap:6px;
}

.delivery-proof-inline-text strong{
    color:#3f3024;
    font-size:15px;
}

.delivery-proof-inline-text span{
    color:#7a6857;
    font-size:13px;
}

.proof-actions{
    display:flex;
    gap:10px;
    margin-top:12px;
    flex-wrap:wrap;
}

.proof-btn{
    border:none;
    text-decoration:none;
    background:#8b6543;
    color:white;
    padding:10px 16px;
    border-radius:12px;
    font-size:13px;
    font-weight:700;
    cursor:pointer;
    transition:.2s;
    display:inline-flex;
    align-items:center;
    justify-content:center;
}

.proof-btn:hover{
    background:#6d4d31;
    transform:translateY(-2px);
}

.download-btn{
    background:#b88a5b;
}

.delivery-proof-inline-img{
    cursor:pointer;
    transition:.2s;
}

.delivery-proof-inline-img:hover{
    transform:scale(1.03);
}

.proof-modal{
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.75);
    display:none;
    justify-content:center;
    align-items:center;
    z-index:99999;
    backdrop-filter:blur(6px);
}

.proof-modal-content{
    position:relative;
    max-width:90%;
    max-height:90%;
}

.proof-modal-content img{
    max-width:100%;
    max-height:85vh;
    border-radius:20px;
    box-shadow:0 20px 50px rgba(0,0,0,0.35);
}

.proof-close{
    position:absolute;
    top:-18px;
    right:-18px;
    width:44px;
    height:44px;
    border:none;
    border-radius:50%;
    background:#8b6543;
    color:white;
    font-size:20px;
    cursor:pointer;
    font-weight:700;
    box-shadow:0 8px 20px rgba(0,0,0,0.25);
}

.proof-close:hover{
    background:#6d4d31;
}

/* SUMMARY */
.summary-title{
    font-size:26px;
    font-family:'Playfair Display', serif;
    font-weight:700;
    margin-bottom:30px;
}

.info-block{
     margin-bottom:18px;
}

.info-title{
    font-size:14px;
    font-weight:700;
    color:#7a6857;
    margin-bottom:10px;
    letter-spacing:1px;
}

.driver-box{
    background:#f8f2ea;
    border-radius:18px;
    padding:18px;
}

.info-value{
    font-size:16px;
    line-height:1.6;
    font-weight:500;
}

.payment-method{
    font-size:24px;
    font-weight:800;
}

.total-box{
     background:linear-gradient(135deg, #7b5432 0%, #a77443 45%, #d1a06b 100%);
    color:white;
    padding:28px;
    border-radius:22px;
    margin-top:15px;
    box-shadow:0 12px 24px rgba(154,109,67,.25);
}

.total-box small{
    display:block;
    font-size:14px;
    margin-bottom:10px;
}

.total-price{
    font-size:40px;
    font-weight:800;
}

/* HIDE OLD BUTTON */
.back-btn{
    display:none;
}

.no-order-popup{
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.45);
    display:flex;
    justify-content:center;
    align-items:center;
    z-index:99999;
    backdrop-filter:blur(4px);
    padding:20px;
}

.no-order-box{
    background:#fffdf9;
    width:100%;
    max-width:430px;
    padding:34px 28px;
    border-radius:28px;
    text-align:center;
    box-shadow:0 25px 60px rgba(0,0,0,0.18);
    border:1px solid rgba(255,255,255,0.7);
    animation:popupFade .25s ease;
}

.no-order-icon{
    width:78px;
    height:78px;
    margin:0 auto 20px;
    border-radius:50%;
    background:#f5e8d8;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:34px;
}

.no-order-title{
    margin:0;
    font-family:'Segoe UI', sans-serif;
    color:#3f3024;
    font-size:24px;
    font-weight:700;
}

.no-order-text{
    color:#7a6857;
    margin:14px 0 28px;
    line-height:1.6;
    font-size:14px;
}

.no-order-btn{
    width:100%;
    border:none;
    background:linear-gradient(135deg,#8b6543,#b07a47);
    color:white;
    padding:16px;
    border-radius:18px;
    font-weight:700;
    font-size:16px;
    cursor:pointer;
    transition:.25s ease;
    box-shadow:0 10px 25px rgba(139,101,67,0.28);
}

.no-order-btn:hover{
    transform:translateY(-2px);
}


@keyframes popupFade{
    from{
        opacity:0;
        transform:translateY(20px) scale(.96);
    }
    to{
        opacity:1;
        transform:translateY(0) scale(1);
    }
}

/* RESPONSIVE */
@media(max-width:900px){
    .content{
        grid-template-columns:1fr;
    }

    .page-title h2{
        font-size:38px;
    }

    .summary-title{
        font-size:30px;
    }

    .order-id{
        font-size:24px;
    }

    .step-text{
        font-size:14px;
    }

    .topbar{
        padding:15px 20px;
    }

    .logo-area img{
        width:50px;
    }

    .greeting h1{
        font-size:18px;
    }

    .top-back{
        padding:10px 16px;
        font-size:12px;
    }
}

/* MOBILE */
@media screen and (max-width:768px){

    *{
        box-sizing:border-box;
    }

    html, body{
        width:100%;
        overflow-x:hidden;
    }

    /* TOPBAR MOBILE ONLY (samain cart) */
    /* TOPBAR MOBILE ONLY */
.topbar{
    display:flex;
    flex-direction:row;
    justify-content:space-between;
    align-items:center;
    padding:12px 14px;
    gap:10px;
}

.logo-area{
    width:auto;
    justify-content:flex-start;
    gap:8px;
}

.logo-area img{
    width:46px;
    height:auto;
}

.greeting h1{
    font-size:16px;
    font-weight:700;
}

.top-back{
    width:auto;
    justify-content:center;
    padding:8px 14px;
    font-size:12px;
    border-radius:20px;
    flex-shrink:0;
}

    /* CONTENT */
    .wrapper{
        width:100%;
        padding:12px;
        margin:15px auto 30px;
    }

    .page-title h2{
        font-size:26px;
    }

    .page-title p{
        font-size:16px;
    }

    .content{
        grid-template-columns:1fr;
        gap:16px;
        margin-top:12px;
    }

    .left-side,
    .right-side{
        width:100%;
    }

    .card,
    .summary-card{
        padding:18px;
        border-radius:20px;
    }

    /* ORDER HEADER */
    .order-top{
        flex-direction:column;
        gap:12px;
    }

    .order-id{
        font-size:20px;
        word-break:break-word;
    }

    .status-badge{
        padding:8px 16px;
        font-size:12px;
    }

    /* PROGRESS */
    .progress-steps{
        margin-top:30px;
    }

    .step-circle{
        width:48px;
        height:48px;
        font-size:16px;
    }

    .step-text{
        font-size:12px;
    }

    .progress-steps::before{
        top:24px;
    }

    /* TIMELINE */
    .timeline{
        padding:18px;
        min-height:auto;
    }

    .timeline h3{
        font-size:22px;
    }

    .timeline-item{
        gap:12px;
    }

    .timeline-dot{
        width:36px;
        height:36px;
        font-size:12px;
    }

    .timeline-item:not(:last-child)::after{
        left:17px;
    }

    .timeline-content{
        padding:14px;
        max-width:100%;
    }

    .timeline-content h4{
        font-size:15px;
    }

    .timeline-content p{
        font-size:13px;
    }

    /* DELIVERY PROOF */
    .delivery-proof-inline{
        flex-direction:column;
        align-items:flex-start;
        gap:12px;
    }

    .delivery-proof-inline-img{
        width:100%;
        height:220px;
    }

    .proof-actions{
        width:100%;
    }

    .proof-btn{
        width:100%;
    }

    /* SUMMARY */
    .summary-title{
        font-size:22px;
    }

    .driver-box{
    padding:14px;
}

.info-block{
    margin-bottom:20px;
}

    .info-value{
        font-size:14px;
        line-height:1.4;
    }

    .payment-method{
        font-size:20px;
    }

    .total-price{
        font-size:28px;
    }

    /* POPUP */
    .no-order-box{
        width:100%;
        max-width:280px;
        padding:18px 16px;
        border-radius:18px;
    }

    .no-order-icon{
        width:44px;
        height:44px;
        font-size:18px;
        margin-bottom:10px;
    }

    .no-order-title{
        font-family:'Segoe UI', sans-serif;
        font-size:18px;
        font-weight:700;
        line-height:1.2;
        margin:0;
    }

    .no-order-text{
        font-size:11px;
        margin:8px 0 14px;
        line-height:1.4;
    }

    .no-order-btn{
        padding:10px;
        font-size:13px;
        border-radius:12px;
    }

    .proof-modal-content{
        max-width:95%;
    }

    .proof-close{
        width:38px;
        height:38px;
        font-size:16px;
    }
}
</style>

</head>
<body>

<!-- ================= TOPBAR ================= -->

<div class="topbar">

    <div class="logo-area">
        <img src="icon/logo.png">

        <div class="greeting">
            <h1>Apotek Keluarga</h1>
        </div>
    </div>

    <button class="top-back"
        onclick="window.location.href='dashboardcust.php'">
        <i class="fa-solid fa-arrow-left"></i> Back
    </button>

</div>

<!-- ================= CONTENT ================= -->
<?php if(!$showNoOrderPopup): ?>
<div class="wrapper">

    <div class="page-title">
        <h2>Order Tracking</h2>
        <p>Track your pharmacy order in real time.</p>
    </div>

    <div class="content">

        <!-- LEFT SIDE -->
        <div class="left-side">

            <div class="card">

                <div class="order-top">

    <div>
        <div class="order-label">
            ORDER #<?= $data['id'] ?>
        </div>

        <div class="order-id">
            #<?= $data['midtrans_order_id'] ?>
        </div>
    </div>

                    
    <div class="status-badge" id="statusBadge">
                        <?php
                            if($status == 'waiting_confirmation'){
                            echo "WAITING";
                        } elseif($status == 'confirmed'){
                            echo "CONFIRMED";
                        } elseif($status == 'out_for_delivery'){
                            echo "DELIVERY";
                        } elseif($status == 'delivered'){
                            echo "DELIVERED";
                        }
                        ?>
                    </div>

                </div>

                <!-- PROGRESS -->
                <div class="progress-line">
                    <div class="progress-fill"
                    style="width:
                    <?php
                    if($status == 'waiting_confirmation'){
                        echo '5%';
                    } elseif($status == 'confirmed'){
                        echo '40%';
                    } elseif($status == 'out_for_delivery'){
                        echo '75%';
                    } elseif($status == 'delivered'){
                        echo '100%';
                    }
                    ?>">
                    </div>
                </div>


                <div class="progress-steps">

    <div class="step">
        <div class="step-circle <?= isDone($status,'confirmed') ? 'done' : 'pending' ?>">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div class="step-text">Confirmed</div>
    </div>

    <div class="step">
        <div class="step-circle <?= isDone($status,'out_for_delivery') ? 'done' : 'pending' ?>">
            <i class="fa-solid fa-motorcycle"></i>
        </div>
        <div class="step-text">Delivery</div>
    </div>

    <div class="step">
        <div class="step-circle <?= isDone($status,'delivered') ? 'done' : 'pending' ?>">
            <i class="fa-solid fa-house"></i>
        </div>
        <div class="step-text">Delivered</div>
    </div>

</div>
            </div>

<div class="card timeline" id="timelineSection">

    <h3>Order Timeline</h3>

    <div class="timeline-list">

    <!-- ORDER PLACED -->
    <div class="timeline-item">
        <div class="timeline-dot">
            <i class="fa-solid fa-box"></i>
        </div>

        <div class="timeline-content">
            <h4>Order Placed</h4>
            <p>Your order has been successfully placed.</p>
            <div class="timeline-time">
                <?= date('M d, Y - h:i A', strtotime($data['created_at'])) ?>
            </div>
        </div>
    </div>

    <!-- CONFIRMED -->
    <?php if(isDone($status,'confirmed')): ?>
    <div class="timeline-item">
        <div class="timeline-dot">
            <i class="fa-solid fa-circle-check"></i>
        </div>

        <div class="timeline-content">
            <h4>Order Confirmed</h4>
            <p>Your order has been received and is being prepared by the pharmacy.</p>
            
            <div class="timeline-time">
                <?= !empty($data['confirmed_at'])
                    ? date('M d, Y - h:i A', strtotime($data['confirmed_at']))
                    : '-' ?>
            </div>
        </div>
    </div>
    <?php endif; ?> 
    

<!-- ON DELIVERY -->
<?php if(isDone($status,'out_for_delivery')): ?>
<div class="timeline-item">

    <div class="timeline-dot">
        <i class="fa-solid fa-truck"></i>
    </div>

    <div class="timeline-content">

        <h4>On Delivery</h4>

        <p>Your order is on the way.</p>

        <div class="timeline-time">
            <?= !empty($data['delivery_at'])
                ? date('M d, Y - h:i A', strtotime($data['delivery_at']))
                : '-' ?>
        </div>

    </div>

</div>
<?php endif; ?>

  

<!-- DELIVERED -->
<?php if(isDone($status,'delivered')): ?>
<div class="timeline-item">

    <div class="timeline-dot">
        <i class="fa-solid fa-check"></i>
    </div>

    <div class="timeline-content">

        <h4>Delivered</h4>
        <p>Your order has been successfully delivered.</p>

        <?php if(!empty($data['proof_photo'])): ?>
        <div class="delivery-proof-inline">

            <img
                src="<?= $data['proof_photo'] ?>"
                class="delivery-proof-inline-img"
                onclick="openProofModal('<?= $data['proof_photo'] ?>')"
            >

            <div class="delivery-proof-inline-text">

                <strong>Delivery Proof</strong>
                <span>Photo uploaded by courier</span>

                <div class="proof-actions">

                    <a
                        href="<?= $data['proof_photo'] ?>"
                        download="ApotekKeluarga_<?= $data['midtrans_order_id'] ?>.jpg"
                        class="proof-btn download-btn">
                        ⬇ Download
                    </a>

                </div>

            </div>

        </div>
        <?php endif; ?>

        <div class="timeline-time">
            <?= !empty($data['delivered_at'])
                ? date('M d, Y - h:i A', strtotime($data['delivered_at']))
                : '-' ?>
        </div>

    </div>

</div>
<?php endif; ?>

</div>
</div>

</div>

<?php if($status == 'out_for_delivery'): ?>

<div class="card">

    <h3>🚚 Live Driver Tracking</h3>

    <div id="driverMap"
         style="height:320px;border-radius:20px;">
    </div>

    <div id="driverInfo"
         style="margin-top:12px;">
        Tracking driver...
    </div>

</div>

<?php endif; ?>
                <!-- RIGHT SIDE -->
        <div class="right-side">

            <div class="summary-card">

                <div class="summary-title">
                    Order Summary
                </div>

                <!-- COURIER -->
                <div class="info-block">
                    <div class="info-title">Courier</div>

                    <?php if(
    $status == 'confirmed'
    || $status == 'out_for_delivery'
    || $status == 'delivered'
): ?>

<div class="driver-box">
    <div class="info-value">
        <strong><?= $data['driver_name'] ?></strong><br>
        <i class="fa-solid fa-truck"></i>
        Your courier has been assigned
    </div>
</div>

<?php else: ?>

<div class="driver-box">
    <div class="info-value">
        Waiting for driver to take your order.
    </div>
</div>

<?php endif; ?>

 </div>

                <!-- SENDER -->
<div class="info-block">
    <div class="info-title">Sender</div>

    <div class="driver-box">
        <div class="info-value">
            <strong><?= $data['customer_name'] ?></strong><br>
            Account owner
        </div>
    </div>
</div>

<!-- RECIPIENT -->
<div class="info-block">
    <div class="info-title">Recipient</div>

    <div class="driver-box">
        <div class="info-value">
            <strong><?= $data['receiver_name'] ?></strong><br>
            <i class="fa-solid fa-phone"></i>
            <?= $data['receiver_phone'] ?>
        </div>
    </div>
</div>
                <!-- ADDRESS -->
                <div class="info-block">
                    <div class="info-title">Delivery Address</div>
                    <div class="info-value">
                        <i class="fa-solid fa-location-dot"></i>
                        <?= $data['address'] ?>
                    </div>
                </div>

                <!-- PAYMENT -->
                <div class="info-block">
                    <div class="info-title">Payment Method</div>
                    <div class="payment-method">
                        <?= $data['payment_method'] ?>
                    </div>
                </div>

                <!-- TOTAL -->
                <div class="total-box">
                    <small>Total Payment</small>
                    <div class="total-price">
                        Rp <?= number_format($data['total']) ?>
                    </div>
                </div>

            </div>

        </div>

    </div>

</div>

<?php endif; ?>

<?php if(!empty($showNoOrderPopup)): ?>
<div class="no-order-popup" onclick="closeNoOrderPopup()">

    <div class="no-order-box" onclick="event.stopPropagation()">

        <div class="no-order-icon">📦</div>

        <h2 class="no-order-title">
            No Active Orders
        </h2>

        <p class="no-order-text">
            You don't have any active orders right now.
        </p>

        <button
            class="no-order-btn"
            onclick="window.location.href='cart.php'">
            Shop Now
        </button>

    </div>

</div>
<?php endif; ?>

<div id="proofModal" class="proof-modal">
    <div class="proof-modal-content">

        <button
            class="proof-close"
            onclick="closeProofModal()">
            ✕
        </button>

        <img id="proofModalImg" src="">
    </div>
</div>

<script>
function openProofModal(imgSrc){
    document.getElementById("proofModal").style.display = "flex";
    document.getElementById("proofModalImg").src = imgSrc;
}

function closeProofModal(){
    document.getElementById("proofModal").style.display = "none";
}

document.getElementById("proofModal").addEventListener("click", function(e){
    if(e.target === this){
        closeProofModal();
    }
});
</script>

<script>

<?php if($data): ?>
let currentStatus = "<?= $status ?>";

setInterval(function(){

    fetch("check_order_status.php?order_id=<?= $data['midtrans_order_id'] ?>")
    .then(response => response.json())
    .then(data => {

        if(data.order_status !== currentStatus){
            location.reload();
        }

    });

}, 1000);
<?php endif; ?>

</script>

<?php if($status == 'out_for_delivery'): ?>

<script>

let map = L.map('driverMap').setView([-2.54,121.36],13);

L.tileLayer(
'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'
).addTo(map);

let driverMarker = L.marker([-2.54,121.36])
.addTo(map);

function loadDriverLocation(){

    fetch("get_driver_location.php?driver=<?= urlencode($data['driver_name']) ?>")

    .then(res => res.json())

    .then(data => {

        if(data.latitude){

            let lat = parseFloat(data.latitude);
            let lng = parseFloat(data.longitude);

            driverMarker.setLatLng([lat,lng]);

            map.setView([lat,lng],15);

            document.getElementById("driverInfo").innerHTML =
            "📍 Last updated: " + data.updated_at;
        }
    });
}

loadDriverLocation();

setInterval(loadDriverLocation,5000);

</script>

<?php endif; ?>

<?php include 'customer_notification.php'; ?>

</body>
</html>