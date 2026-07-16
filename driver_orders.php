<?php
session_start();
include "db.php";

$id = $_GET['id'] ?? 0;

if($id == 0){
    die("Order tidak ditemukan");
}

$order = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT * FROM sales WHERE id='$id'
"));

if(!$order){
    die("Data order tidak ditemukan");
}

$order_items = mysqli_query($conn,"
    SELECT 
        od.qty,
        od.price,
        i.product_name,
        pd.image
    FROM order_detail od
    JOIN inventory i 
        ON od.product_id = i.id
    LEFT JOIN product_details pd
        ON i.id = pd.inventory_id
    WHERE od.sale_id='$id'
");

/* AREA */
$area = '-';

$addr = strtolower($order['address']);

if(strpos($addr,'sorowako') !== false){
    $area = 'Sorowako';
}
elseif(strpos($addr,'nuha') !== false){
    $area = 'Nuha';
}
elseif(strpos($addr,'towuti') !== false){
    $area = 'Towuti';
}
elseif(strpos($addr,'wawondula') !== false){
    $area = 'Wawondula';
}
elseif(strpos($addr,'cikarang-test') !== false){
    $area = 'Cikarang-test';
}


/* WHATSAPP CUSTOMER */
$customer_phone = preg_replace('/[^0-9]/', '', $order['receiver_phone']);

if(substr($customer_phone, 0, 1) == '0'){
    $customer_phone = '62' . substr($customer_phone, 1);
}

$driver_name = $_SESSION['employee']['name'] ?? 'Courier';

$hour = date('H');

if($hour < 11){
    $greeting = "Selamat pagi";
}
elseif($hour < 15){
    $greeting = "Selamat siang";
}
elseif($hour < 18){
    $greeting = "Selamat sore";
}
else{
    $greeting = "Selamat malam";
}

$product_list = [];

$items = mysqli_query($conn,"
    SELECT i.product_name, od.qty
    FROM order_detail od
    JOIN inventory i ON od.product_id = i.id
    WHERE od.sale_id='$id'
");

while($item = mysqli_fetch_assoc($items)){
    $product_list[] = "{$item['product_name']} ({$item['qty']}x)";
}

$product_list = implode(", ", $product_list);

$message = "{$greeting} {$order['receiver_name']}.

Perkenalkan, saya {$driver_name}, kurir dari Apotek Keluarga. Pesanan Anda sedang saya proses dan akan segera saya antarkan.

Order #{$order['id']}
Pesanan: {$product_list}
Alamat: {$order['address']}";

if($order['customer_name'] != $order['receiver_name']){
    $message .= "\nPesanan ini dikirim oleh {$order['customer_name']}.";
}

$message .= "\n\nJika ada informasi tambahan terkait pengantaran, saya akan menghubungi Anda melalui WhatsApp.

Mohon pastikan nomor telepon tetap aktif ya.

Terima kasih.";

$wa_message = urlencode($message);
$wa_link = "https://wa.me/$customer_phone?text=$wa_message";

$nearby_message = urlencode(
"📍 Pesanan Anda sedang dikirimkan dan hampir sampai.
Kurir kami ({$driver_name}) akan segera tiba di lokasi pengiriman.
Jika diperlukan, mohon informasikan nomor lantai atau unit Anda kepada pengemudi.
(Ini adalah pesan otomatis)"
);

$nearby_wa = "https://wa.me/$customer_phone?text=$nearby_message";


if(isset($_GET['notify'])){

    mysqli_query($conn,"
        UPDATE sales
        SET nearby_notified = 1
        WHERE id='$id'
    ");

    header("Location:?id=$id");
    exit;
}

/* START DELIVERY */
if(isset($_GET['start'])){

    mysqli_query($conn,"
        UPDATE sales
        SET
        status='delivery',
        order_status='out_for_delivery',
        delivery_at = NOW(),
        nearby_notified = 0
        WHERE id='$id'
    ");

$user_id = $order['user_id'];

mysqli_query($conn,"
    INSERT INTO notifications
    (type,message,related_order_id,customer_id,is_read)
    VALUES
    (
        'delivery',
        'Your order is on the way.',
        '$id',
        '$user_id',
        0
    )
");

    header("Location:?id=$id");
    exit;
}

/* UPLOAD PROOF */
if(isset($_POST['upload'])){

    if(!empty($_POST['captured_image'])){

        $image = $_POST['captured_image'];
        $image = str_replace('data:image/jpeg;base64,', '', $image);
        $image = str_replace(' ', '+', $image);

        $data = base64_decode($image);

        if(!is_dir("uploads")){
            mkdir("uploads");
        }

        $file = "uploads/delivery_" . $id . "_" . time() . ".jpg";

        file_put_contents($file, $data);

        mysqli_query($conn,"
            UPDATE sales
            SET
                proof_photo='$file',
                status='done',
                order_status='delivered',
                delivered_at = NOW()
            WHERE id='$id'
        ");
    }

$user_id = $order['user_id'];

    header("Location: order_mgt.php");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
<title>Driver Delivery</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link 
rel="stylesheet" 
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
/>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Inter',sans-serif;
    background:url('image/bg.png') no-repeat center/cover;
    color:#4b3b2a;
    min-height:100vh;
    padding:25px;
}

/* MAIN */
.container{
    width:100%;
    max-width:1240px;
    margin:auto;
}

/* CARD */
.main-card{
    background:#fcfaf7;
    border-radius:30px;
    padding:22px;
    border:1px solid #eee4dc;
    box-shadow:0 5px 25px rgba(0,0,0,0.03);
}

/* TOP */
.top-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
}

.top-left{
    display:flex;
    align-items:center;
    gap:14px;
}

.back-btn{
    width:46px;
    height:46px;
    border-radius:50%;
    background:#8b6543;
    display:flex;
    align-items:center;
    justify-content:center;
    text-decoration:none;
    font-size:22px;
    color:white;
    border:none;
    box-shadow:0 4px 12px rgba(139,101,67,0.25);
    transition:0.2s;
}

.back-btn:hover{
    background:#6f5034;
    transform:translateY(-2px);
}

.order-title{
    font-size:20px;
    font-weight:800;
}

.order-sub{
    margin-top:4px;
    font-size:13px;
    color:#8d7a68;
}

/* STATUS */
.status-badge{
    padding:12px 24px;
    border-radius:999px;
    font-weight:700;
    font-size:14px;
}

.preparing{
    background:#f8e7a9;
    color:#856200;
}

.delivery{
    background:#dcecff;
    color:#0070c9;
}

.done{
    background:#daf3df;
    color:#198754;
}

/* CUSTOMER TOP */
.customer-top{
    margin-top:12px;
    background:#f8f3ee;
    border-radius:22px;
    padding:14px 18px;
    border:1px solid #efe7df;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.customer-left{
    display:flex;
    align-items:center;
    gap:14px;
}

.avatar{
    width:62px;
    height:62px;
    border-radius:18px;
    background:#f4eee9;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
}

.customer-name{
    font-size:18px;
    font-weight:800;
}

.customer-address{
    margin-top:5px;
    color:#7c6957;
    font-size:13px;
}

.payment-label{
    font-size:13px;
    color:#8d7a68;
    margin-bottom:6px;
}

.payment-total{
    font-size:18px;
    font-weight:800;
}

/* GRID */
.grid{
    margin-top:20px;
    display:grid;
    grid-template-columns:1.1fr 0.9fr;
    gap:20px;
    align-items:stretch;
}

.grid > div{
    display:flex;
}

.grid > div .section-card{
    width:100%;
    height:100%;
}

/* SECTION CARD */
.section-card{
    background:#f8f3ee;
    border-radius:22px;
    border:1px solid #eee5dc;
    padding:18px;
}

.section-title{
    font-size:18px;
    font-weight:800;
    margin-bottom:18px;
}

/* MAP */
#map{
    width:100%;
    height:350px;
    border-radius:20px;
    overflow:hidden;
    border:3px solid #f1e7dc;
    box-shadow:inset 0 0 0 1px rgba(139,101,67,0.08);
}

/* INFO GRID */
.info-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
    margin-top:16px;
}

.info-mini{
    background:white;
    border-radius:18px;
    padding:18px;
    border:1px solid #eee5dc;
}

.info-label{
    color:#8d7a68;
    margin-bottom:6px;
    font-size:13px;
}

.info-value{
    font-size:22px;
    font-weight:800;
}

/* CUSTOMER INFO DESKTOP */
.customer-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
}

.customer-box{
    background:white;
    border:1px solid #eee5dc;
    padding:18px;
    border-radius:18px;
    min-height:110px;
    display:flex;
    flex-direction:column;
    justify-content:center;
}

.customer-label{
    font-size:13px;
    margin-bottom:8px;
    color:#8d7a68;
}

.customer-value{
    font-size:16px;
    font-weight:700;
    line-height:1.4;
    word-break:break-word;
}

.address-box{
    margin-top:16px;
    margin-bottom:16px;
    min-height:auto;
}

/* ACTION BUTTONS */
.gmaps-btn{
    height:44px !important;
    border-radius:12px !important;
    font-size:13px !important;
    padding:0 12px !important;
    margin-top:8px !important;
    gap:8px !important;
}

/* ORDER SUMMARY DESKTOP */
.order-summary{
    margin-top:20px;
    background:#f8f3ee;
    border-radius:22px;
    border:1px solid #eee5dc;
    padding:20px;
}

.summary-head{
    display:grid;
    grid-template-columns:minmax(320px,1fr) 80px 140px;
    align-items:center;
    font-weight:700;
    color:#8d7a68;
    padding:0 18px 14px;
}

.summary-item{
    display:grid;
    grid-template-columns:minmax(320px,1fr) 80px 140px;
    align-items:center;
    background:white;
    border-radius:18px;
    padding:18px 20px;
    border:1px solid #eee5dc;
    margin-bottom:14px;
}

.product-left{
    display:flex;
    align-items:center;
    gap:16px;
    min-height:95px;
}

.product-left img{
    width:95px;
    height:95px;
    object-fit:contain;
    flex-shrink:0;
}

.product-name{
    font-size:18px;
    font-weight:700;
    line-height:1.3;
}

.qty{
    width:46px;
    height:30px;
    background:#f5efe8;
    border-radius:999px;
    display:flex;
    align-items:center;
    justify-content:center;
    justify-self:center;
    align-self:center;
    font-size:14px;
    font-weight:700;
    color:#7c5d42;
    margin-right:28px;
    
}

.subtotal{
    position:static;
    margin:0;
    padding:0;
    border:none;
    text-align:right;
    font-size:18px;
    font-weight:700;
    color:#7c4d28;
}

.total-payment{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:10px 6px 0;
}

.total-payment span:first-child{
    font-size:17px;
    color:#7f6a58;
    font-weight:500;
}

.total-payment span:last-child{
    font-size:22px;
    font-weight:800;
    color:#4b3b2a;
}

/* TIMELINE */
.timeline-wrapper{
    margin-top:20px;
    background:#f8f3ee;
    border-radius:22px;
    border:1px solid #eee5dc;
    padding:22px;
}

.timeline{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:28px;
}

.timeline-item{
    text-align:center;
    flex:1;
    position:relative;
}

.timeline-item::after{
    content:'';
    position:absolute;
    top:24px;
    right:-50%;
    width:100%;
    height:2px;
    background:#e5ddd5;
    z-index:1;
}

.timeline-item:last-child::after{
    display:none;
}

.circle{
    width:48px;
    height:48px;
    border-radius:50%;
    background:#e9e9e9;
    margin:auto;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:18px;
    position:relative;
    z-index:2;
}

.active-circle{
    background:#f4d66b;
}

.timeline-title{
    margin-top:10px;
    font-weight:700;
    font-size:14px;
}

.timeline-date{
    margin-top:4px;
    font-size:11px;
    color:#8d7a68;
}

/* ACTION GRID */
.action-grid{
    display:grid;
    grid-template-columns:1fr;
    gap:16px;
    align-items:start;
}

.action-card{
    background:white;
    border-radius:18px;
    padding:18px;
    border:1px solid #eee4dc;
    padding:22px;
}

.action-title{
    font-size:18px;
    font-weight:700;
}

.action-sub{
    margin-top:8px;
    color:#8d7a68;
    line-height:1.5;
    font-size:13px;
}

.btn{
    width:100%;
    height:48px;
    border:none;
    border-radius:999px;
    margin-top:18px;
    background:linear-gradient(to right,#7c4d28,#8c6239);
    color:white;
    font-size:15px;
    font-weight:700;
    cursor:pointer;
}

.secondary-btn:disabled{
    opacity:0.5;
    cursor:not-allowed;
}

.upload-flex{
    display:flex;
    justify-content:center;
    align-items:center;
    flex-wrap:wrap;
    gap:12px;
    margin-top:12px;
}

#openCameraBtn{
    width:300px !important;
    height:56px;
    border-radius:16px !important;
}

.action-btn-wrap{
    display:flex;
    justify-content:flex-start;
    margin-top:4px;
}

.action-btn{
    width:auto !important;
    min-width:230px;
    padding:0 24px;
    height:48px;
}

.action-btn{
    box-shadow:0 8px 20px rgba(124,77,40,0.15);
}

.file-box{
    flex:1;
    background:#faf8f6;
    border:1px solid #e7ddd3;
    border-radius:14px;
    padding:12px;
}

.proof-preview-wrapper{
    position:relative;
    margin-top:18px;
}

.camera-close{
    position:absolute;
    top:14px;
    right:14px;
    width:38px;
    height:38px;
    border:none;
    border-radius:50%;
    background:rgba(75,59,42,0.72);
    color:white;
    font-size:18px;
    font-weight:700;
    cursor:pointer;
    z-index:20;
    display:none;
    transition:0.2s;
}

.camera-close:hover{
    background:rgba(75,59,42,0.9);
}

.camera-btn{
    width:300px !important;
    height:56px;
    padding:0;
    border-radius:16px !important;
    margin:0 auto;

    border:2px solid #a98563;
    background:#fff;
    color:#5E4635;
    font-weight:700;
    transition:0.25s;
}

.secondary-btn{
    background:transparent;
    border:1.8px solid #9A7B5E;
    color:#5E4635;
}

.upload-btn{
    min-width:180px;
    background:linear-gradient(to right,#7c4d28,#8c6239);
}

.proof-preview-box{
    width:100%;
    max-width:300px;   
    aspect-ratio:1/1;

    margin:18px auto;

    border:2px dashed #d8c9b9;
    border-radius:22px;

    background:#faf8f6;

    display:flex;
    align-items:center;
    justify-content:center;

    overflow:hidden;

    color:#9a8a78;
    font-size:14px;
}

.proof-preview-box img{
    width:100%;
    height:100%;
    object-fit:cover;
}

#camera{
    width:100%;
    height:100%;
    border-radius:18px;
    background:black;
    object-fit:cover;
    display:none;
}

.gmaps-btn{
    margin-top:12px;
    width:100%;
    height:48px;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    background:transparent;
    border:1.8px solid #9A7B5E;
    color:#5E4635;
    text-decoration:none;
    border-radius:14px;
    font-size:14px;
    font-weight:700;
    transition:0.25s ease;
}

.gmaps-btn:hover{
    background:#EFE4D8;
    border-color:#B59A7D;
    transform:translateY(-2px);
}

.action-icon{
    width:22px;
    height:22px;
    object-fit:contain;
}

.gmaps-btn .material-icons{
    font-size:20px;
}


/* RESPONSIVE */
@media(max-width:1100px){

    .grid{
        grid-template-columns:1fr;
    }

    .customer-top{
        flex-direction:column;
        align-items:flex-start;
        gap:16px;
    }

}

/* ================= MOBILE DRIVER ORDERS ================= */
@media(max-width:768px){

    body{
        padding:8px;
        background-attachment:fixed;
    }

    .container{
        width:100%;
    }

    .main-card{
        padding:14px;
        border-radius:22px;
    }

    /* HEADER */
    .top-header{
        display:flex;
        flex-direction:row;
        justify-content:space-between;
        align-items:center;
        gap:10px;
        margin-bottom:16px;
    }

    .top-left{
        display:flex;
        align-items:center;
        gap:10px;
        flex:1;
        min-width:0;
    }

    .back-btn{
        width:42px;
        height:42px;
        font-size:20px;
        flex-shrink:0;
    }

    .order-title{
        font-size:18px;
        font-weight:800;
        line-height:1.2;
    }

    .order-sub{
        font-size:11px;
        margin-top:3px;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }

    .status-badge{
        width:auto;
        flex-shrink:0;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:12px 16px;
        font-size:13px;
        font-weight:700;
        border-radius:999px;
        box-shadow:0 4px 12px rgba(0,0,0,0.04);
    }

    .preparing{
        background:#f7e39d;
        color:#8b6400;
    }

    .delivery{
        background:#dfeeff;
        color:#2563eb;
    }

    .done{
        background:#dff4e3;
        color:#15803d;
    }

    /* CUSTOMER TOP */
    .customer-top{
        flex-direction:column;
        align-items:flex-start;
        padding:14px;
        gap:12px;
        border-radius:20px;
    }

    .customer-left{
        width:100%;
        align-items:center;
    }

    .avatar{
        width:50px;
        height:50px;
        font-size:22px;
        border-radius:14px;
    }

    .customer-name{
        font-size:16px;
    }

    .customer-address{
        font-size:12px;
        line-height:1.4;
        word-break:break-word;
    }

    .payment-total{
        font-size:18px;
    }

    /* GRID */
    .grid{
        grid-template-columns:1fr;
        gap:14px;
        margin-top:14px;
    }

    .section-card{
        padding:14px;
        border-radius:20px;
    }

    .section-title{
        font-size:18px;
        margin-bottom:14px;
    }

    /* MAP */
    #map{
        height:240px;
        border-radius:16px;
    }

    .info-grid{
        grid-template-columns:1fr 1fr;
        gap:10px;
        margin-top:12px;
    }

    .info-mini{
        padding:14px;
        border-radius:16px;
    }

    .info-label{
        font-size:11px;
    }

    .info-value{
        font-size:18px;
    }

    /* CUSTOMER INFO */
    .customer-grid{
        grid-template-columns:1fr;
        gap:12px;
    }

    .customer-box{
        padding:14px;
        border-radius:16px;
        min-height:auto;
    }

    .customer-value{
        font-size:15px;
        line-height:1.4;
    }

    .address-box{
        margin-top:12px;
        margin-bottom:12px;
    }

    .gmaps-btn{
        height:48px;
        border-radius:14px;
        font-size:13px;
        margin-top:10px;
    }

    /* ORDER SUMMARY */
    .order-summary{
        margin-top:16px !important;
        padding:12px !important;
        border-radius:20px !important;
    }

    .summary-head{
        display:none !important;
    }

        .summary-item{
        display:block !important;
        padding:14px !important;
        border-radius:16px !important;
        margin-bottom:12px !important;
        position:relative !important;
        min-height:auto !important;
    }

    .product-left{
        display:flex !important;
        align-items:center !important;
        gap:12px !important;
        min-height:auto !important;
    }

    .product-left img{
        width:70px !important;
        height:70px !important;
        object-fit:contain !important;
        flex-shrink:0 !important;
        margin-top:8px !important;
    }

    .product-name{
        flex:1 !important;
        font-size:15px !important;
        font-weight:700 !important;
        line-height:1.3 !important;
        padding-right:55px !important;
        margin-top:-8px !important;
    }

    .qty{
        position:absolute !important;
        top:40px !important;
        right:14px !important;
        min-width:40px !important;
        height:26px !important;
        padding:0 10px !important;
        border-radius:999px !important;
        background:#f5efe8 !important;
        color:#7c5d42 !important;
        font-size:12px !important;
        font-weight:600 !important;
        display:flex !important;
        align-items:center !important;
        justify-content:center !important;
    }

    .subtotal{
        position:relative !important;
        top:-20px !important;
        margin-left:82px !important;
        padding-bottom:10px !important;
        border-bottom:1px solid #eee5dc !important;
        font-size:15px !important;
        font-weight:700 !important;
        color:#7c4d28 !important;
        text-align:left !important;
    }

    .total-payment{
        display:flex !important;
        justify-content:space-between !important;
        align-items:center !important;
        padding-top:4px !important;
    }

    .total-payment span:first-child{
        font-size:14px !important;
        font-weight:500 !important;
        color:#7f6a58 !important;
    }

    .total-payment span:last-child{
        font-size:18px !important;
        font-weight:700 !important;
        color:#4b3b2a !important;
    }

    /* TIMELINE */
    .timeline-wrapper{
        margin-top:16px;
        padding:16px;
        border-radius:20px;
    }

    .timeline{
        overflow-x:auto;
        gap:18px;
        justify-content:flex-start;
        padding-bottom:8px;
    }

    .timeline::-webkit-scrollbar{
        display:none;
    }

    .timeline-item{
        min-width:90px;
        flex:none;
    }

    .timeline-item::after{
        display:none;
    }

    .circle{
        width:42px;
        height:42px;
        font-size:16px;
    }

    .timeline-title{
        font-size:12px;
    }

    .timeline-date{
        font-size:10px;
    }

    /* ACTION */
    .action-grid{
        grid-template-columns:1fr;
        gap:14px;
    }

    .action-card{
        padding:16px;
        border-radius:18px;
    }

    .action-title{
        font-size:17px;
    }

    .action-sub{
        font-size:13px;
        line-height:1.5;
    }

    .btn{
        height:48px;
        font-size:14px;
        border-radius:14px;
        margin-top:12px;
    }

    .upload-flex{
        flex-direction:column;
        gap:10px;
        margin-top:6px;
    }

    .proof-preview-box{
        height:220px;
        border-radius:16px;
    }

    .camera-close{
        width:34px;
        height:34px;
        font-size:16px;
    }
    .action-btn-wrap{
    justify-content:center !important;
    margin-top:14px !important;
}

.action-btn{
    width:100% !important;
    min-width:unset !important;
    height:48px !important;
    padding:0 16px !important;
}

.action-btn-wrap a{
    width:100%;
}

.action-card{
    padding:16px !important;
}

.action-title{
    font-size:16px !important;
}

.action-sub{
    font-size:12px !important;
    line-height:1.5 !important;
}
}

</style>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>

<body>

<div class="container">

<div class="main-card">

<!-- TOP -->
<div class="top-header">

    <div class="top-left">

        <a href="order_mgt.php" class="back-btn">
            ←
        </a>

        <div>

            <div class="order-title">
                Order #<?= $order['id'] ?>
            </div>

            <div class="order-sub">
                Order details and delivery
            </div>

        </div>

    </div>

    <?php
    $status = $order['status'];

    if($status == 'process'){
        echo "<div class='status-badge preparing'>📦 Preparing</div>";
    }
    elseif($status == 'delivery'){
        echo "<div class='status-badge delivery'>🚚 On Delivery</div>";
    }
    else{
        echo "<div class='status-badge done'>✔ Delivered</div>";
    }
    ?>

</div>

<!-- CUSTOMER -->
<div class="customer-top">

    <div class="customer-left">

        <div class="avatar">
            👤
        </div>

        <div>

            <div class="customer-name">
                <?= $order['customer_name'] ?>
            </div>

            <div class="customer-address">
                📍 <?= $order['address'] ?>
            </div>

        </div>

    </div>

    <div>

        <div class="payment-label">
            Total Payment
        </div>

        <div class="payment-total">
            Rp <?= number_format($order['total']) ?>
        </div>

    </div>

</div>

<!-- GRID -->
<div class="grid">

    <!-- LEFT -->
    <div>

        <div class="section-card">

            <div class="section-title">
                Delivery Route
            </div>

<div id="map"></div>

<?php


$destination = urlencode($order['address']);

$maps_link = "https://www.google.com/maps/dir/?api=1"
. "&destination=".$destination
. "&travelmode=driving";

?>

<div style="
    margin-top:14px;
    background:white;
    border:1px solid #eee5dc;
    border-radius:18px;
    padding:16px;
">

    <div style="
        font-size:13px;
        color:#8d7a68;
        margin-bottom:10px;
        text-align:center;
    ">
        Delivery Navigation
    </div>

    <a
        href="<?= $maps_link ?>"
        target="_blank"
        class="gmaps-btn"
        style="margin-top:0;"
    >
        <img src="icon/maps.png" class="action-icon" alt="Maps">
        Open Route in Google Maps
    </a>

</div>

</div>
</div>


<!-- RIGHT -->
<div>

    <div class="section-card">

        <div class="section-title">
            Customer Information
        </div>

        <div class="customer-grid">

            <div class="customer-box">

                <div class="customer-label">
                    Customer Name
                </div>

                <div class="customer-value">
                    <?= $order['customer_name'] ?>
                </div>

            </div>

            <div class="customer-box">

                <div class="customer-label">
                    Receiver Name
                </div>

                <div class="customer-value">
                    <?= $order['receiver_name'] ?>
                </div>

            </div>

            <div class="customer-box">

                <div class="customer-label">
                    Receiver Phone
                </div>

                <div class="customer-value">
                    <?= $order['receiver_phone'] ?>
                </div>

            </div>

            <div class="customer-box">

                <div class="customer-label">
                    Payment Method
                </div>

                <div class="customer-value">
                    <?= $order['payment_method'] ?>
                </div>

            </div>

        </div>

        <div class="customer-box address-box">

            <div class="customer-label">
                Delivery Area
            </div>

            <div class="customer-value">
                <?= $area ?>
            </div>

        </div>

        <div class="customer-box address-box">

            <div class="customer-label">
                Delivery Address
            </div>

            <div class="customer-value">
                <?= $order['address'] ?>
            </div>

        </div>

        <a
            href="<?= $wa_link ?>"
            target="_blank"
            class="gmaps-btn"
            style="margin-top:12px;"
        >
            <img src="icon/wa.png"
                 class="action-icon"
                 alt="WhatsApp">

            Contact Customer via WhatsApp
        </a>

    </div> 

</div> 

</div> 

<!-- ORDER SUMMARY -->
<div class="order-summary">

    <div class="section-title">
        Order Summary
    </div>

    <div class="summary-head">

        <div>Product</div>
        <div>Qty</div>
        <div style="text-align:right;">Subtotal</div>

    </div>

    <?php while($item = mysqli_fetch_assoc($order_items)): 

        $subtotal = $item['qty'] * $item['price'];

    ?>

    <div class="summary-item">

        <div class="product-left">
            <img 
            src="image/<?= $item['image'] ?>" 
            alt="<?= $item['product_name'] ?>"
            style="
            width:95px;
            height:95px;
            object-fit:contain;
            "
            >
                    <div class="product-name">
                <?= $item['product_name'] ?>
            </div>

        </div>

        <div class="qty">
            <?= $item['qty'] ?>
        </div>

        <div class="subtotal">
            Rp <?= number_format($subtotal) ?>
        </div>

    </div>

    <?php endwhile; ?>

    <div class="total-payment">

        <span>Total Payment</span>

        <span>
            Rp <?= number_format($order['total']) ?>
        </span>

    </div>

</div>

<!-- TIMELINE -->
<div class="timeline-wrapper">

    <div class="timeline">

        <div class="timeline-item">

            <div class="circle active-circle">
                📦
            </div>

            <div class="timeline-title">
                Preparing
            </div>

            <div class="timeline-date">
                <?= date('d M Y') ?>
            </div>

        </div>

        <div class="timeline-item">

            <div class="circle <?= $order['status'] != 'process' ? 'active-circle' : '' ?>">
                🛵
            </div>

            <div class="timeline-title">
                Picked Up
            </div>

        </div>

        <div class="timeline-item">

            <div class="circle <?= $order['status'] == 'delivery' || $order['status'] == 'done' ? 'active-circle' : '' ?>">
                🚚
            </div>

            <div class="timeline-title">
                On The Way
            </div>

        </div>

        <div class="timeline-item">

            <div class="circle <?= $order['status'] == 'done' ? 'active-circle' : '' ?>">
                ✔
            </div>

            <div class="timeline-title">
                Delivered
            </div>

        </div>

    </div>

   <div class="action-grid">

    <!-- START DELIVERY -->
    <?php if($order['status']=='process'): ?>

    <div class="action-card">

        <div class="action-title">
            Start Delivery
        </div>

        <div class="action-sub">
            Start the delivery to mark this order as on the way.
        </div>

    
    <div class="action-btn-wrap">

    <a href="?id=<?= $id ?>&start=1">

        <button class="btn action-btn">
            ▶ Start Delivery
        </button>

    </a>
</div>
</div>

    <?php endif; ?>


    <!-- NOTIFY CUSTOMER -->
    <?php if(
        $order['status']=='delivery'
        && $order['nearby_notified']==0
    ): ?>

    <div class="action-card">

        <div class="action-title">
            Notify Customer
        </div>

        <div class="action-sub">
            Notify customer that you are nearby.
        </div>

        <div class="action-btn-wrap">

    <a
        href="?id=<?= $id ?>&notify=1"
        onclick="window.open('<?= $nearby_wa ?>','_blank');"
    >

        <button class="btn action-btn">
            📍 Notify Customer
        </button>

    </a>

</div>

    </div>

    <?php endif; ?>


    <!-- UPLOAD PROOF -->
<?php if(
    $order['status']=='delivery'
    && $order['nearby_notified']==1
): ?>

<div class="action-card">

    <div class="action-title">
        Upload Proof of Delivery
    </div>

    <div class="action-sub">
        Upload photo as proof that the order has been delivered.
    </div>

    <form method="POST">

        <div class="proof-preview-wrapper">

            <button type="button"
                    id="closeCameraBtn"
                    class="camera-close">
                ✕
            </button>

            <div class="proof-preview-box" id="previewBox">

                <div id="emptyText"
                style="
                    text-align:center;
                    color:#9a8a78;
                ">
                <div style="font-size:42px;">📷</div>
                <div style="margin-top:8px;">
                    No image captured
                </div>
            </div>

                <video
                    id="camera"
                    autoplay
                    playsinline
                    style="
                        width:100%;
                        height:100%;
                        object-fit:cover;
                        display:none;
                    ">
                </video>

            </div>

        </div>

        <canvas
            id="snapshotCanvas"
            style="display:none;">
        </canvas>

        <input
            type="hidden"
            name="captured_image"
            id="capturedImage">

        <div class="upload-flex">

            <button
                type="button"
                class="btn secondary-btn camera-btn"
                id="openCameraBtn">
                📷 Open Camera
</button>

            <button
    type="button"
    class="btn secondary-btn camera-btn"
    id="captureBtn"
    style="display:none;">
    📸 Capture
</button>

            <button
                type="button"
                class="btn secondary-btn camera-btn"
                id="retakeBtn"
                style="display:none;">
                🔄 Retake
            </button>

            <button
                type="submit"
                name="upload"
                class="btn upload-btn camera-btn"
                id="uploadBtn"
                style="display:none;">
                ⬆ Upload Photo
            </button>

        </div>

    </form>

</div>

<?php endif; ?>


    <!-- DELIVERED -->
    <?php if($order['status']=='done'): ?>

    <div class="action-card">

        <div class="action-title">
            Delivery Completed
        </div>

        <div class="action-sub">
            Order delivered successfully.
        </div>

        <img
            src="<?= $order['proof_photo'] ?>"
            onclick="window.open('<?= $order['proof_photo'] ?>','_blank')"
            style="
                width:100%;
                margin-top:20px;
                border-radius:20px;
                cursor:pointer;
            ">

    </div>

    <?php endif; ?>

</div>

</div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const map = L.map('map').setView([-2.546,121.366],15);

L.tileLayer(
'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
{
    maxZoom:18
}).addTo(map);

const pharmacy = L.marker([-2.546,121.366])
.addTo(map);

const customer = L.marker([-2.54,121.37])
.addTo(map);

const route = L.polyline([
    [-2.546,121.366],
    [-2.543,121.367],
    [-2.541,121.369],
    [-2.54,121.37]
],{
    color:'#1577d4',
    weight:6
}).addTo(map);

map.fitBounds(route.getBounds(),{
    padding:[50,50]
});

const openCameraBtn = document.getElementById("openCameraBtn");
const captureBtn = document.getElementById("captureBtn");
const closeCameraBtn = document.getElementById("closeCameraBtn");
const retakeBtn = document.getElementById("retakeBtn");
const uploadBtn = document.getElementById("uploadBtn");
const emptyText = document.getElementById("emptyText");
let camera = document.getElementById("camera");
const canvas = document.getElementById("snapshotCanvas");
const previewBox = document.getElementById("previewBox");
const capturedImage = document.getElementById("capturedImage");

let stream;

if(openCameraBtn){

    openCameraBtn.addEventListener("click", async () => {
        try{
            stream = await navigator.mediaDevices.getUserMedia({
                video:{
                    facingMode:"environment"
                }
            });

            camera.srcObject = stream;
            camera.style.display = "block";
            emptyText.style.display = "none";

            openCameraBtn.style.display = "none";
            captureBtn.style.display = "block";
            closeCameraBtn.style.display = "block";

        } catch(err){
            alert("Camera access failed");
        }
    });

    captureBtn.addEventListener("click", () => {

        canvas.width = camera.videoWidth;
        canvas.height = camera.videoHeight;

        const ctx = canvas.getContext("2d");
        ctx.drawImage(camera, 0, 0);

        const imageData = canvas.toDataURL("image/jpeg", 0.85);

        capturedImage.value = imageData;

        previewBox.innerHTML = `<img src="${imageData}">`;

        if(stream){
            stream.getTracks().forEach(track => track.stop());
        }

        closeCameraBtn.style.display = "none";
        captureBtn.style.display = "none";

        retakeBtn.style.display = "block";
        uploadBtn.style.display = "block";
    });

    closeCameraBtn.addEventListener("click", () => {

    if(stream){
        stream.getTracks().forEach(track => track.stop());
    }

    previewBox.innerHTML = `
        <span id="emptyText">No image captured</span>
        <video id="camera" autoplay playsinline
        style="width:100%;height:100%;object-fit:cover;display:none;"></video>
    `;

    camera = document.getElementById("camera");

    closeCameraBtn.style.display = "none";

    openCameraBtn.style.display = "block";
    captureBtn.style.display = "none";
});

retakeBtn.addEventListener("click", async () => {

    capturedImage.value = "";

    previewBox.innerHTML = `
        <span id="emptyText" style="display:none;">No image captured</span>
        <video id="camera" autoplay playsinline
        style="width:100%;height:100%;object-fit:cover;display:block;"></video>
    `;

    const newCamera = document.getElementById("camera");
    camera = newCamera;

    try{
        stream = await navigator.mediaDevices.getUserMedia({
            video:{
                facingMode:"environment"
            }
        });

        newCamera.srcObject = stream;

        retakeBtn.style.display = "none";
        uploadBtn.style.display = "none";

        captureBtn.style.display = "block";
        closeCameraBtn.style.display = "block";

    } catch(err){
        alert("Camera access failed");
    }
});

}
<?php if($order['status']=='delivery'): ?>

setInterval(function(){

    navigator.geolocation.getCurrentPosition(function(position){

        fetch("update_driver_location.php",{

            method:"POST",

            headers:{
                "Content-Type":"application/x-www-form-urlencoded"
            },

            body:
                "order_id=<?= $id ?>" +
                "&lat=" + position.coords.latitude +
                "&lng=" + position.coords.longitude

        });

    });

},3000);

<?php endif; ?>

</script>

</body>
</html>
