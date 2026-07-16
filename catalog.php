<?php
session_start();
include "db.php";

$page = basename($_SERVER['PHP_SELF']);

/* =========================
   ADD TO CART LOGIC
========================= */
if(isset($_POST['add_to_cart'])){
    $id = $_POST['id'];
    $qty = $_POST['qty'];
$cek = mysqli_query($conn,"
    SELECT stock, expiry_date, category
FROM inventory
WHERE id='$id'
");

$data = mysqli_fetch_assoc($cek);

$isExpired = false;

if(!empty($data['expiry_date'])){
    $isExpired = strtotime($data['expiry_date']) <= strtotime(date('Y-m-d'));
}

if($data['stock'] <= 0 || $isExpired){
    header("Location: catalog.php");
    exit;
}

    if(!isset($_SESSION['cart'])){
        $_SESSION['cart'] = [];
    }

    $currentQty = $_SESSION['cart'][$id] ?? 0;
    $customerName = $_SESSION['customer']['name'] ?? '';

$boughtToday = 0;

$qBought = mysqli_query($conn,"
    SELECT SUM(od.qty) as total_qty
    FROM order_detail od
    JOIN sales s ON od.sale_id = s.id
    WHERE s.customer_name = '$customerName'
    AND od.product_id = '$id'
    AND DATE(s.created_at) = CURDATE()
");

$rBought = mysqli_fetch_assoc($qBought);

$boughtToday = $rBought['total_qty'] ?? 0;

    $newQty = $currentQty + $qty + $boughtToday;

if($data['category'] == 'Suplemen' || $data['category'] == 'Non Obat'){
    $_SESSION['cart'][$id] = $currentQty + $qty;
}
else{
    if($newQty > 5){

    $_SESSION['daily_limit'] = true;

    header("Location: catalog.php");
    exit();
    } else {
        $_SESSION['cart'][$id] = $currentQty + $qty;
    }
}
}

/* =========================
   CART COUNT
========================= */
$cart_count = 0;
if(isset($_SESSION['cart'])){
    foreach($_SESSION['cart'] as $q){
        $cart_count += $q;
    }
}

$customerName = $_SESSION['customer']['name'] ?? "Customer Name";
/* ACTIVE ORDER */
$activeOrder = mysqli_query($conn,"
    SELECT midtrans_order_id
    FROM sales
    WHERE customer_name='$customerName'
    AND order_status != 'delivered'
    ORDER BY id DESC
    LIMIT 1
");

$order = mysqli_fetch_assoc($activeOrder);

$popularProducts = [];

$qPopular = mysqli_query($conn,"
    SELECT product_id,
           SUM(qty) AS total_sold
    FROM order_detail
    GROUP BY product_id
    HAVING total_sold >= 5
");

while($r = mysqli_fetch_assoc($qPopular)){
    $popularProducts[] = $r['product_id'];
}

$purchaseCount = [];

$qCount = mysqli_query($conn,"
    SELECT product_id,
           SUM(qty) AS total_sold
    FROM order_detail
    GROUP BY product_id
");

while($r = mysqli_fetch_assoc($qCount)){
    $purchaseCount[$r['product_id']] = $r['total_sold'];
}

/* =========================
   QUERY
========================= */
$query = "
SELECT i.id, i.product_name, i.price, i.stock, i.category,
       i.expiry_date,
       d.image, d.description
FROM inventory i
LEFT JOIN product_details d
ON i.id = d.inventory_id
";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Catalog</title>

<style>
body {
    margin:0;
    font-family:'Segoe UI';
overflow-x:hidden;
    color:#4b3b2a;
    background: url('image/bg.png') no-repeat center/cover;
    min-height:100vh;
}
body::before {
    content:"";
    position:fixed;
    inset:0;
    background: rgba(255,255,255,0.25);
    z-index:-1;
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
.menu-item:hover{
    background:#a89272;
}

.menu-item.active{
    background:#b8a589;
    border-radius:20px;
    transform:none;
}
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html, body{
    overflow-x:hidden;
}
.main { padding:20px 30px; }
.filter-btn { display:inline-block; padding:10px 20px; background:#4b3b2a; color:white; border-radius:25px; cursor:pointer; margin-bottom:15px; }
.search-bar{
    position: relative;
    margin-bottom: 25px;
}

.search-bar input{
    width:100%;
    padding:12px 18px;
    border-radius:20px;
    border:1px solid rgba(75,59,42,0.2);
    background: rgba(255,255,255,0.5);
    color:#4b3b2a;
    font-size:15px;
    outline:none;
}

.search-bar input:focus{
    border-color:#a98a67;
}

.grid { display:grid; grid-template-columns: repeat(4,1fr); gap:25px; }
.card{
    background:#e8ddce;
    border-radius:25px;
    padding:20px;
    text-align:center;
    cursor:pointer;
    transition:0.3s;
}
.card:hover { transform:scale(1.05); }
.product-box { width:100%; height:120px; display:flex; align-items:center; justify-content:center; margin-bottom:10px; }
.product-box img { width:100%; height:100%; object-fit:contain; }
.title{
    font-family:'Segoe UI', sans-serif;
    font-size:16px;
    font-weight:700;
    line-height:1.3;
    min-height:34px;
    color:#4b3b2a;
}
.price { margin-bottom:10px; }
.add-btn { padding:8px 22px; border:none; border-radius:20px; background:#4b3b2a; color:white; }

.sidebar{
    position: fixed;
    top: 0;
    left: 0;
    width: 200px;
    height: 100%;
    background: #b8a78c;
    padding: 24px 18px;
    display: flex;
    flex-direction: column;
    transform: translateX(-100%);
    transition: 0.35s ease;
    z-index: 2000;
    box-shadow: 8px 0 20px rgba(0,0,0,0.08);
}

.sidebar.show{
    transform: translateX(0);
}

.sidebar-title{
    margin: 10px 0 24px;
    font-size: 24px;
    font-weight: 700;
    color: #4b3b2a;
    padding-left: 8px;
}

.filter-item{
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border-radius: 18px;
    margin-bottom: 18px;
    background: rgba(255,255,255,0.72);
    cursor: pointer;
    font-size: 16px;
    font-weight: 550;
    color: #4b3b2a;
    transition: background 0.25s ease, box-shadow 0.25s ease;
    box-shadow: 0 4px 12px rgba(75,59,42,0.06);
    position: relative;
    z-index: 2100;
    user-select: none;
}

.filter-item img{
    width: 32px;
    height: 32px;
    object-fit: contain;
    pointer-events: none;
}

.filter-item span{
    pointer-events: none;
}

.filter-item:hover{
    background: #e7d8c3;
    box-shadow: 0 6px 14px rgba(120,90,60,0.10);
}

.filter-item.active{
    background: linear-gradient(135deg, #5e4b3c, #7a6350);
    color: white;
    box-shadow: 0 8px 16px rgba(94,75,60,0.20);
}

.filter-item.active img{
    filter: brightness(0) invert(1);
}

.overlay { position:fixed; width:100%; height:100%; background:rgba(0,0,0,0.4); display:none; z-index:1500; }
.overlay.show { display:block; }
.modal { position:fixed; top:50%; left:50%; transform:translate(-50%, -50%) scale(0.9); width:min(700px, 92vw); background:#f5f1ea; border-radius:30px; display:none; z-index:2000; padding:30px; transition:0.3s; box-shadow: 0 20px 50px rgba(0,0,0,0.2); }
.modal.show { display:flex; transform:translate(-50%, -50%) scale(1); }
.modal-left { flex:1; display:flex; align-items:center; justify-content:center; }
.modal-left img { width:220px; height:220px; object-fit:contain; }
.modal-right { flex:1.2; padding-left:20px; display:flex; flex-direction:column; justify-content:center; }
.modal-title { font-size:22px; font-weight:700; }
.modal-price { font-size:18px; margin:10px 0; }
.modal-desc { margin-bottom:20px; font-size:16px; line-height:1.6; }
.qty { display:flex; align-items:center; gap:15px; margin-bottom:20px; }
.qty button { width:40px; height:40px; border:none; border-radius:50%; background:linear-gradient(145deg, #c9ab7c, #a7895f); color:white; font-size:18px; cursor:pointer; }
#qty { font-weight:600; }
.modal-btn { padding:14px; border:none; border-radius:30px; background:linear-gradient(90deg, #4b3b2a, #7a5a3a); color:white; font-weight:600; cursor:pointer; }
.close-btn { position:absolute; right:20px; top:15px; cursor:pointer; }
.popup-bg{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.4);
    display:none;
    justify-content:center;
    align-items:center;
    z-index:9999;
}
.popup{
    background:#f5efe6;
    padding:25px;
    border-radius:15px;
    text-align:center;
    min-width:280px;
    box-shadow:0 10px 30px rgba(0,0,0,0.3);
}

.popup div{
    color:#4b3b2a;
    font-weight:600;
    font-size:16px;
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

#productCount{
    margin-top:-15px;
    margin-bottom:10px;
    margin-left:4px;
    color:#6b5b4a;
    font-size:14px;
    font-weight:500;
}


.product-unavailable{
    background:#c0392b !important;
}

.out-stock{
    background:#999 !important;
}

.stock-text{
    font-family:'Segoe UI', sans-serif;
    font-size:15px;
    font-weight:500;
    color:#7b6449;
    margin-top:5px;
    margin-bottom:14px;
    line-height:1.3;
}


.modal-popular{
    display:none;
    background:#f3ebdd;
    border:1px solid #e4d5bf;
    border-radius:14px;
    padding:12px 16px;
    margin-bottom:20px;
    color:#6b5b4a;
    font-size:14px;
    line-height:1.5;
}

/* MOBILE */
@media screen and (max-width:768px){

    /* ===== TOPBAR ===== */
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
        width:40px;
    }

    .brand h2{
        font-size:16px;
        margin:0;
    }

    /* ===== MENU ===== */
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
        line-height:1.2;
        gap:3px;
    }

    .menu-item img{
        width:16px;
    }

    /* ===== MAIN ===== */
    .main{
        padding:12px;
    }

    /* ===== FILTER ===== */
    .filter-btn{
        padding:10px 20px;
        border-radius:22px;
        font-size:14px;
    }

    /* ===== SEARCH ===== */
    .search-box input{
        height:42px;
        border-radius:22px;
        padding:0 18px;
        font-size:14px;
    }

    /* ===== PRODUCT COUNT ===== */
    .product-count{
        font-size:13px;
        margin:10px 0 12px;
    }

    /* ===== GRID ===== */
    .grid{
        grid-template-columns:repeat(3,1fr);
        gap:10px;
    }

    /* ===== CARD ===== */
    .card{
        background:#e8ddce;
        border-radius:18px;
        padding:12px 8px;
        min-height:180px;
        box-shadow:0 3px 10px rgba(0,0,0,.06);
    }

    /* ===== IMAGE ===== */
    .product-box{
        height:50px;
        margin-bottom:10px;
    }

    .product-box img{
        width:50px;
        height:50px;
        object-fit:contain;
    }

    /* ===== TITLE ===== */
    .title{
        font-size:12px;
        font-weight:700;
        line-height:1.3;
        min-height:30px;
        display:flex;
        align-items:center;
        justify-content:center;
        text-align:center;
        color:#4b3b2a;
        margin-bottom:8px;
    }

    /* ===== PRICE ===== */
    .price{
        font-size:12px;
        font-weight:500;
        color:#5a4331;
        margin-bottom:2px;
    }

    /* ===== BUTTON ===== */
    .add-btn{
        min-width:58px;
        height:26px;
        padding:0 12px;
        font-size:9px;
        font-weight:600;
        border-radius:16px;
    }

    .out-stock,
    .product-unavailable{
        width:72px;
        min-height:28px;
        padding:4px 6px;
        font-size:8px;
        line-height:1.1;
        border-radius:16px;
        margin-top:8px;
    }

    /* ===== MODAL ===== */
    .modal{
    width:90vw;
    max-width:90vw;
    max-height:80vh;
    overflow-y:auto;
    padding:18px 18px 20px;
    border-radius:28px;
    flex-direction:column;
    align-items:center;
    gap:10px;
    }

    .modal-left img{
        width:100px;
        height:auto;
        max-width:100%;
        object-fit:contain;
    }

    .modal-right{
        width:100%;
        padding-left:0;
        text-align:center;
        display:flex;
        flex-direction:column;
        align-items:center;
    }

        .modal-title{
        font-size:18px;
        margin-top:2px;
        margin-bottom:4px;
    }

    .modal-price{
        font-size:16px;
        margin:8px 0;
    }

    .modal-desc{
        font-size:14px;
        line-height:1.5;
        margin-bottom:16px;
        text-align:center;
    }

    .qty{
    justify-content:center;
    gap:16px;
    margin-bottom:18px;
}

.qty button{
    width:30px;
    height:30px;
    font-size:16px;
}

.modal-btn{
    width:120px;
    height:42px;
    padding:0;
    font-size:13px;
    font-weight:600;
    border-radius:22px;
}
    
    .stock-text{
    font-size:9px;
    font-weight:500;
    color:#8b7355;
    margin-top:6px;
    margin-bottom:10px;
    line-height:1.3;
}

.modal-popular{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:auto;
    max-width:100%;
    padding:8px 14px;
    margin-bottom:18px;

    background:#f5efe5;
    border:1px solid #e7d9c4;
    border-radius:999px;

    font-size:12px;
    font-weight:500;
    color:#8b7355;
    line-height:1.3;
    text-align:center;
}
.modal-popular b{
    color:#9b7a43;
}
}

</style>
</head>

<body>
    

<div class="popup-bg" id="limitPopup">
    <div class="popup">
        <div>Maximum purchase limit is 5 items</div>
        <button onclick="closeLimitPopup()">OK</button>
    </div>
</div>
<div class="popup-bg" id="dailyLimitPopup">
    <div class="popup">
        <div>
            You have reached the maximum purchase limit for this medicine today.
        </div>

        <button onclick="closeDailyPopup()">
            OK
        </button>
    </div>
</div>

<div class="topbar">
    <div class="brand">
        <img src="icon/logo.png">
        <h2>Apotek Keluarga</h2>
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

            <?php if($cart_count > 0): ?>
            <span style="
                position:absolute;
                top:6px;
                right:8px;
                background:#4b3b2a;
                color:white;
                font-size:10px;
                padding:2px 6px;
                border-radius:999px;
                min-width:18px;
                text-align:center;
                font-weight:700;
            ">
                <?= $cart_count ?>
            </span>
            <?php endif; ?>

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

<div class="sidebar" id="sidebar">
    <h3 class="sidebar-title">Category</h3>

    <div class="filter-item active" onclick="filterType('ALL', event)">
        <img src="icon/all.png">
        <span>Show All</span>
    </div>

    <div class="filter-item" onclick="filterType('TABLET', event)">
        <img src="icon/tablet.png">
        <span>Tablet</span>
    </div>

    <div class="filter-item" onclick="filterType('SYRUP', event)">
        <img src="icon/syrup.png">
        <span>Sirup</span>
    </div>

    <div class="filter-item" onclick="filterType('TETES', event)">
        <img src="icon/tetes.png">
        <span>Tetes</span>
    </div>

    <div class="filter-item" onclick="filterType('SUPLEMEN', event)">
        <img src="icon/suplemen.png">
        <span>Suplemen</span>
    </div>

    <div class="filter-item" onclick="filterType('NON OBAT', event)">
        <img src="icon/nonobat.png">
        <span>Non Obat</span>
    </div>
</div>

<div class="overlay" id="overlay"></div>


<div class="main">


<div class="filter-btn" onclick="toggleFilter()">☰ Filter</div>

<div class="search-bar">
    <input type="text" id="search" placeholder="Search medicine...">
</div>

<div id="productCount" style="
    margin-bottom:15px;
    color:#6b5b4a;
    font-size:14px;
"></div>

<div id="noResult" style="
    display:none;
    text-align:center;
    margin-top:30px;
    color:#6b5b4a;
">
    <h3>No products found</h3>
    <p>Try another keyword</p>
</div>

<div class="grid">


<?php while($p = mysqli_fetch_assoc($result)): ?>
    <?php
$isExpired = false;

if(!empty($p['expiry_date'])){
    $isExpired = strtotime($p['expiry_date']) <= strtotime(date('Y-m-d'));
}
?>
<div class="card"
     data-id="<?= $p['id'] ?>"
     data-type="<?= strtoupper($p['category']) ?>"
     data-name="<?= htmlspecialchars(strtolower($p['product_name']), ENT_QUOTES) ?>"
     data-keyword="<?= htmlspecialchars(strtolower($p['description'] ?? ''), ENT_QUOTES) ?>"
     data-price="Rp <?= number_format($p['price'],0,',','.') ?>"
     data-image="<?= $p['image'] ?>"
     data-img="image/<?= $p['image'] ?>"
     data-desc="<?= htmlspecialchars($p['description'], ENT_QUOTES) ?>"
     data-stock="<?= $p['stock'] ?>"
     data-category="<?= $p['category'] ?>"
     data-purchased="<?= $purchaseCount[$p['id']] ?? 0 ?>"
     data-expired="<?= $isExpired ? 1 : 0 ?>"
     onclick="openModal(this)">


    <div class="product-box">
        <img src="image/<?= $p['image'] ?>">
    </div>


    <div class="title"><?= $p['product_name'] ?></div>
    <div class="price">Rp <?= number_format($p['price'],0,',','.') ?></div>

    <?php if($p['stock'] > 0 && !$isExpired): ?>
    <div class="stock-text">
        <?php if(in_array($p['id'], $popularProducts)): ?>
            ⭐ Popular •
        <?php endif; ?>
        Stock • <?= $p['stock'] ?>
    </div>
    <?php endif; ?>


    <?php if($isExpired): ?>
    <button class="add-btn product-unavailable"
        disabled>
    PRODUCT UNAVAILABLE
</button>

<?php elseif($p['stock'] <= 0): ?>
    <button class="add-btn out-stock"
        disabled>
    OUT OF STOCK
</button>

<?php else: ?>
    <button class="add-btn">
        ADD
    </button>
<?php endif; ?>
</div>
<?php endwhile; ?>


</div>
</div>


<div class="modal" id="modal">
    <div class="close-btn" onclick="closeModal()">✖</div>


    <div class="modal-left">
        <img id="modalImg">
    </div>


    <div class="modal-right">
        <div id="modalName" class="modal-title"></div>
        <div id="modalPrice" class="modal-price"></div>
        <div id="modalDesc" class="modal-desc"></div>
        <div id="modalPopular" class="modal-popular"></div>

        <div class="qty">
            <button onclick="changeQty(-1)">−</button>
            <span id="qty">1</span>
            <button onclick="changeQty(1)">+</button>
        </div>


        <form method="POST">
            <input type="hidden" name="id" id="productId">
            <input type="hidden" name="qty" id="productQty">
            <button type="submit" name="add_to_cart" class="modal-btn">
                ADD TO CART
            </button>
        </form>


    </div>
</div>


<script>
let qty = 1;


function openModal(el){
let stock = parseInt(el.dataset.stock);
let expired = parseInt(el.dataset.expired);

if(expired == 1){
    alert("Product unavailable");
    return;
}
if(stock <= 0){
    alert("Product is out of stock");
    return;
}
    modal.classList.add("show");
    overlay.classList.add("show");
    qty = 1;
    document.getElementById("qty").innerText = qty;

    modalImg.src = el.dataset.img;
    modalName.innerText = el.dataset.name.replace(/\b\w/g, c => c.toUpperCase());
    modalPrice.innerText = el.dataset.price;
    modalDesc.innerText = el.dataset.desc;

    let purchased = parseInt(el.dataset.purchased);

let popularBox = document.getElementById("modalPopular");

if(purchased >= 5){
    popularBox.style.display = "block";

    popularBox.innerHTML =
        "⭐ <b>Popular Product</b><br>Purchased " +
        purchased +
        " times by customers.";
}
else{
    popularBox.style.display = "none";
    popularBox.innerHTML = "";
}

    document.getElementById("productId").value = el.dataset.id;

    window.currentStock = stock;
window.currentCategory = el.dataset.category;
}


function closeModal(){
    modal.classList.remove("show");
    overlay.classList.remove("show");
}


function changeQty(val){
    qty += val;
    if(qty < 1) qty = 1;
    if(qty > window.currentStock){
        qty = window.currentStock;
        alert("Stock not enough");
    }
    if(
    qty > 5 &&
    window.currentCategory != "Suplemen" &&
    window.currentCategory != "Non Obat"
){
    qty = 5;
    document.getElementById("limitPopup").style.display = "flex";
}

    document.getElementById("qty").innerText = qty;
}


document.addEventListener("DOMContentLoaded", function(){
    document.querySelector(".modal-btn").addEventListener("click", function(){
        document.getElementById("productQty").value = qty;
    });
});

function toggleFilter(){

    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("overlay");

    sidebar.classList.toggle("show");
    overlay.classList.toggle("show");
}

document.getElementById("overlay").addEventListener("click", function(){

    document.getElementById("sidebar").classList.remove("show");
    document.getElementById("overlay").classList.remove("show");

});

function filterType(type, event){
    document.getElementById("search").value = "";
    let cards = document.querySelectorAll(".card");
    let items = document.querySelectorAll(".filter-item");
    let count = 0;

    items.forEach(i => i.classList.remove("active"));
    event.currentTarget.classList.add("active");

    cards.forEach(card=>{

        let show =
            (type === "ALL" || card.dataset.type === type);

        card.style.display = show ? "block" : "none";

        if(show){
            count++;
        }
    });

    document.getElementById("productCount").innerText =
        count + " Products Available";

    document.getElementById("noResult").style.display =
        count === 0 ? "block" : "none";

    document.getElementById("sidebar").classList.remove("show");
    document.getElementById("overlay").classList.remove("show");
}

function closeLimitPopup(){
    document.getElementById("limitPopup").style.display = "none";
}
function closeDailyPopup(){
    document.getElementById("dailyLimitPopup").style.display = "none";
}

function searchCatalog(value){
    let val = value.toLowerCase().trim();
    let visibleCount = 0;

    document.querySelectorAll(".card").forEach(card=>{
        let match =
            card.dataset.name.includes(val) ||
            card.dataset.keyword.includes(val);

        card.style.display =
            (val === "" || match) ? "block" : "none";

        if(val === "" || match){
            visibleCount++; }
    });

    if(val === ""){
        document.getElementById("productCount").innerText =
            visibleCount + " Products Available"; }
    else{
        document.getElementById("productCount").innerText =
            visibleCount + " Products Found"; }

    document.getElementById("noResult").style.display =
        visibleCount === 0 ? "block" : "none"; }

    document.getElementById("search").addEventListener("keyup", function(){
        searchCatalog(this.value);
    });

    document.addEventListener("DOMContentLoaded", function () {
        searchCatalog("");
        const params = new URLSearchParams(window.location.search);
        const searchKeyword = params.get("search");
        const productId = params.get("product_id");
        const shouldOpen = params.get("open");

        if (searchKeyword) {
            const searchInput = document.getElementById("search");
            searchInput.value = searchKeyword;
            searchCatalog(searchKeyword);
        }

        if (productId && shouldOpen === "1") {
            setTimeout(function () {
                const card = document.querySelector(
                    '.card[data-id="' + productId + '"]' );
            console.log(card);
            if (card) {
                card.scrollIntoView({
                    behavior: "smooth",
                    block: "center" });
                openModal(card);
            }
        }, 500);
    }

});

</script>

<?php if(isset($_SESSION['daily_limit'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function(){
    document.getElementById("dailyLimitPopup").style.display = "flex";
});
</script>
<?php unset($_SESSION['daily_limit']); ?>
<?php endif; ?>


<?php if(isset($_SESSION['limit'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function(){
    document.getElementById("limitPopup").style.display = "flex";
});
</script>
<?php unset($_SESSION['limit']); ?>
<?php endif; ?>

</body>
</html>