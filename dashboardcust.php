<?php 
session_start();
include "db.php";

if(!isset($_SESSION['customer'])){
    header("Location: login.php");
    exit;
}

$name = $_SESSION['customer']['name'] ?? 'Customer';

/* CARI ORDER AKTIF CUSTOMER */
$activeOrder = mysqli_query($conn,"
    SELECT midtrans_order_id
    FROM sales
    WHERE customer_name='$name'
    AND order_status != 'delivered'
    ORDER BY id DESC
    LIMIT 1
");

$order = mysqli_fetch_assoc($activeOrder);

$page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Apotek Keluarga Sorowako</title>
<meta name="description" content="Website resmi Apotek Keluarga Sorowako untuk katalog obat, layanan pelanggan, pemesanan obat, dan informasi apotek.">
<meta name="keywords" content="Apotek Keluarga, Apotek Keluarga Sorowako, apotek sorowako, katalog obat sorowako, obat sorowako">
<meta name="robots" content="index, follow">
<meta name="google-site-verification" content="vcD9hjz0KXOju6b2baR4-3OHkJmvw0Xr3b-3jVvN_KM" />

<link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    font-family:'Segoe UI', sans-serif;
    color:#4b3b2a;
    overflow-x:hidden;
}

/* TOPBAR */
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
}

/* MENU */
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
}

.menu-item img{
    width:22px;
    object-fit:contain;
}

.menu-item:hover{
    background:#a89272;
}

.menu-item.active{
    background:#b8a589;
}

/* BACKGROUND */
.content-wrapper{
    background:url('image/bg.png') no-repeat center/cover;
    min-height:100vh;
    position:relative;
}

.content-wrapper::before{
    content:"";
    position:absolute;
    inset:0;
    background:rgba(255,255,255,0.15);
}

.content{
    position:relative;
    z-index:2;
    padding:40px 5%;
}

/* HERO */
.hero{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
    flex-wrap:wrap;
    min-height:70vh;
}

.hero-left{
    flex:1;
    min-width:280px;
    max-width:650px;
}

.hero-left h1{
    font-family:'Lora', serif;
    font-size:clamp(26px, 3.5vw, 46px);
    line-height:1.15;
    margin-bottom:18px;
}

.hero-left p{
    color:#2a2a2a;
    font-weight:500;
    font-size:clamp(13px, 1vw, 16px);
    line-height:1.6;
    text-shadow:0 1px 2px rgba(255,255,255,0.5);
}

/* HERO IMAGE */
.hero-right{
    flex:1;
    display:flex;
    justify-content:center;
    align-items:center;
    min-width:250px;
}

.hero-right img{
    width:100%;
    max-width:320px;
    height:auto;
}

/* CHAT BUTTON */
.chat{
    position:fixed;
    bottom:25px;
    right:25px;
    width:clamp(55px, 6vw, 68px);
    height:clamp(55px, 6vw, 68px);
    background:#8b6b45;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    color:white;
    font-size:clamp(20px, 2vw, 26px);
    cursor:pointer;
    z-index:999;
    box-shadow:0 8px 20px rgba(0,0,0,0.2);
}

/* AI BOX */
.ai-box{
    position:fixed;
    bottom:100px;
    right:25px;
    width:min(340px, 92vw);
    height:min(420px, 70vh);
    background:#cbb79a;
    border-radius:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.3);
    display:none;
    flex-direction:column;
    overflow:hidden;
    z-index:999;
}

.ai-header{
    text-align:center;
    padding:14px;
    font-weight:bold;
    background:#c8b79e;
}

.ai-body{
    flex:1;
    padding:15px;
    overflow-y:auto;
    font-size:13px;
}

.bot-msg{
    background:white;
    padding:10px;
    border-radius:15px;
    margin-bottom:10px;
    max-width:80%;
}

.user-msg{
    background:#8b6b45;
    color:white;
    padding:10px;
    border-radius:15px;
    margin-left:auto;
    margin-bottom:10px;
    max-width:80%;
}

.ai-input{
    display:flex;
    padding:10px;
    background:#e9e3d7;
    gap:8px;
}

.ai-input input{
    flex:1;
    border:none;
    outline:none;
    border-radius:20px;
    padding:10px;
}

.ai-input button{
    border:none;
    background:none;
    cursor:pointer;
    font-size:18px;
}


.recommendation-box{
    max-width:92%;
}

.recommendation-title{
    font-weight:700;
    margin-bottom:10px;
    color:#4b3b2a;
}

.recommendation-buttons{
    display:flex;
    flex-direction:column;
    gap:8px;
}

.recommendation-btn{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    background:#8b6b45;
    color:white;
    text-decoration:none;
    border-radius:16px;
    padding:10px 12px;
    font-weight:700;
    font-size:13px;
    transition:0.2s;
}

.recommendation-btn:hover{
    background:#6f5235;
}

.recommendation-btn span{
    font-weight:500;
    font-size:12px;
    opacity:0.92;
}

/* MOBILE */
@media (max-width: 768px){

    .topbar{
        flex-direction:column;
        text-align:center;
    }

    .menu{
        width:100%;
        justify-content:center;
        gap:8px;
    }

    .menu-item{
        width:62px;
        height:62px;
        font-size:11px;
    }

    .menu-item img{
        width:18px;
    }

    .hero{
    flex-direction:column;
    justify-content:flex-start;
    align-items:center;
    gap:0;
    min-height:auto;
    padding-top:10px;
    text-align:center;
}

    .hero-left{
    order:2;
    flex:none;
    min-width:0;
    text-align:center;
}

    .hero-left h1{
    font-size:clamp(16px, 4.8vw, 24px);
    line-height:1.15;
    margin-top:0;
    margin-bottom:8px;
}

    .hero-left p{
        font-size:12px;
    }

    .hero-right{
    flex:none;
    display:flex;
    justify-content:center;
    align-items:center;
    margin-bottom:12px;
}

    .hero-right img{
    max-width:130px;
    width:100%;
}

    .ai-box{
        right:4%;
        left:4%;
        width:auto;
    }

    .chat{
        bottom:20px;
        right:20px;
    }
}
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
    <div class="brand">
        <img src="icon/logo.png">
        <h2>Hello, <?= htmlspecialchars($name) ?>!</h2>
    </div>

    
    <div class="menu">
    <a href="dashboardcust.php" 
   class="menu-item <?= ($page=='dashboardcust.php') ? 'active' : '' ?>">
    <img src="icon/dashboard.png">
    Dashboard
</a>

<a href="catalog.php" 
   class="menu-item <?= ($page=='catalog.php') ? 'active' : '' ?>">
    <img src="icon/catalog.png">
    Catalog
</a>

<a href="cart.php" 
   class="menu-item <?= ($page=='cart.php') ? 'active' : '' ?>">
    <img src="icon/cart.png">
    Cart
</a>

<a href="<?= $order ? 'my_orders.php?order_id='.$order['midtrans_order_id'] : 'my_orders.php' ?>"
   class="menu-item <?= ($page=='my_orders.php') ? 'active' : '' ?>">
    <img src="icon/myorders.png">
    My Orders
</a>

<a href="profilecust.php" 
   class="menu-item <?= ($page=='profilecust.php') ? 'active' : '' ?>">
    <img src="icon/profile.png">
    Profile
</a>

    </div>
</div>

<!-- CONTENT -->
<div class="content-wrapper">
    <div class="content">
        <div class="hero">

            <div class="hero-left">
                <h1>
                    MENJAGA <br>
                    KESEHATAN <br>
                    KELUARGA ANDA, <br>
                    SETIAP HARI
                </h1>

                <p>
                    Apotek Keluarga Sorowako provides trusted pharmacy services for your family's health needs.<br>
                    Find medicines, health products, and pharmacy services easily through our website.
                </p>

            </div>

            <div class="hero-right">
                <img src="icon/apoteklogo.png">
            </div>

        </div>
    </div>
</div>

<!-- CHAT BUTTON -->
<div class="chat">💬</div>

<!-- AI CHAT -->
<div class="ai-box" id="aiBox">
    <div class="ai-header">Keluarga AI</div>

    <div class="ai-body" id="aiBody">
        <div class="bot-msg">
            Hello, <?= htmlspecialchars($name) ?>!<br>
            How are you feeling today?
        </div>
    </div>

    <div class="ai-input">
        <button>+</button>
        <input type="text" id="aiInput" placeholder="Type Here">
        <button onclick="sendAI()">➤</button>
    </div>
</div>

<script>
const aiBox = document.getElementById("aiBox");

document.querySelector(".chat").onclick = () => {
    aiBox.style.display =
        aiBox.style.display === "flex" ? "none" : "flex";
};

async function sendAI(){
    let input = document.getElementById("aiInput");
    let msg = input.value.trim();

    if(msg === "") return;

    let body = document.getElementById("aiBody");

    body.innerHTML += `<div class="user-msg">${msg}</div>`;
    input.value = "";
    body.innerHTML += `<div class="bot-msg" id="typingMsg">Keluarga AI sedang menjawab...</div>`;
    body.scrollTop = body.scrollHeight;

    try {
        let res = await fetch("ai_chat.php", {
            method: "POST",
            headers: {"Content-Type":"application/json"},
            body: JSON.stringify({message: msg})
        });

        let responseText = await res.text();
        let data;

        try {
            data = JSON.parse(responseText);
        } catch (jsonError) {
            throw new Error(responseText.substring(0, 250));
        }
        let typingMsg = document.getElementById("typingMsg");

        if (typingMsg) {
            typingMsg.remove();
        }

        if (data.success) {
            let cleanReply = data.reply
                .replace(/\*\*(.*?)\*\*/g, "$1")
                .replace(/\*(.*?)\*/g, "$1")
                .replace(/\n/g, "<br>");

            body.innerHTML += `<div class="bot-msg">${cleanReply}</div>`;

            if (data.need_doctor && data.doctor_link) {
                body.innerHTML += `<div class="bot-msg recommendation-box">
                    <div class="recommendation-title">Butuh bantuan tenaga medis:</div>
                    <div class="recommendation-buttons">
                        <a class="recommendation-btn" href="${data.doctor_link}" target="_blank">
                            Hubungi Dokter
                            <span>WhatsApp</span>
                        </a>
                    </div>
                </div>`;
            }

            if (!data.need_doctor && data.products && data.products.length > 0) {
                let productButtons = `<div class="bot-msg recommendation-box">
                    <div class="recommendation-title">Rekomendasi obat dari katalog:</div>
                    <div class="recommendation-buttons">`;

                data.products.forEach(function(product) {
                    productButtons += `
                        <a class="recommendation-btn" href="${product.url}">
                            ${product.name}
                            <span>${product.price}</span>
                        </a>`;
                });

                productButtons += `</div></div>`;
                body.innerHTML += productButtons;
            } else if (!data.need_doctor && data.keyword && data.keyword.trim() !== "") {
                body.innerHTML += `<div class="bot-msg recommendation-box">
                    <div class="recommendation-title">Rekomendasi pencarian obat:</div>
                    <div class="recommendation-buttons">
                        <a class="recommendation-btn" href="catalog.php?search=${encodeURIComponent(data.keyword)}&open=1">
                            ${data.keyword}
                            <span>Lihat di katalog</span>
                        </a>
                    </div>
                </div>`;
            }
        } else {
            body.innerHTML += `<div class="bot-msg">Maaf, AI sedang bermasalah: ${data.message ?? "Unknown error"}</div>`;
        }

        body.scrollTop = body.scrollHeight;
    } catch (error) {
        let typingMsg = document.getElementById("typingMsg");

        if (typingMsg) {
            typingMsg.remove();
        }

        body.innerHTML += `<div class="bot-msg">
            Maaf, AI tidak dapat terhubung saat ini.<br>
            <small style="color:#7a5c3e;">Error: ${error.message}</small>
        </div>`;
        body.scrollTop = body.scrollHeight;
    }
}

document.getElementById("aiInput").addEventListener("keydown", function(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        sendAI();
    }
});

</script>

</body>
</html>