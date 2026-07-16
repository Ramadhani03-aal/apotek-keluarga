<?php 
session_start();
include "db.php";

/* CUSTOMER */
if (isset($_POST['save'])) {
    $_SESSION['customer'] = [
        "name" => $_POST['name'],
        "address" => $_POST['address']
    ];
}

if (!isset($_SESSION['customer'])) {
    $_SESSION['customer'] = [
        "name" => "",
        "address" => ""
    ];
}
$customer = $_SESSION['customer'];

/* FLAG SUCCESS */
$success = false;

/* AMBIL DATA PRODUK */
$products = [];

if(isset($_SESSION['cart']) && count($_SESSION['cart']) > 0){
    $ids = implode(",", array_keys($_SESSION['cart']));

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

/* ACTION */
if (isset($_GET['action'])) {
    $id = $_GET['id'];

    if ($_GET['action']=="plus") {
        if ($_SESSION['cart'][$id] < 5) {
            $_SESSION['cart'][$id]++;
        } else {
            $_SESSION['limit'] = true;
        }
    }

    if ($_GET['action']=="minus") {
        $_SESSION['cart'][$id]--;
        if ($_SESSION['cart'][$id]<=0) unset($_SESSION['cart'][$id]);
    }

    header("Location: cart.php");
    exit;
}

/* HITUNG */
$subtotal = 0;

if(isset($_SESSION['cart'])){
    foreach ($_SESSION['cart'] as $id=>$qty) {
        if(isset($products[$id])){
            $subtotal += $products[$id]['price'] * $qty;
        }
    }
}

$delivery = 5000;
$total = $subtotal + $delivery;

/* CHECKOUT */
if (isset($_POST['checkout'])) {

    $name = $_POST['name'];
    $address = $_POST['address'];
    $payment = isset($_POST['payment']) ? $_POST['payment'] : '';

    if ($address == "") {
        echo "<script>alert('Alamat kosong');</script>";
    } else {

        if(empty($_SESSION['cart'])){
            echo "<script>alert('Cart kosong');</script>";
            exit;
        }

        mysqli_query($conn, "
            INSERT INTO sales (customer_name, address, total, payment_method)
            VALUES ('$name','$address','$total','$payment')
        ");

        $sale_id = mysqli_insert_id($conn);

        foreach ($_SESSION['cart'] as $id => $qty) {

            if(!isset($products[$id])) continue;

            if($qty > 5){
                echo "<script>alert('Maksimal pembelian 5 untuk ".$products[$id]['product_name']."');</script>";
                exit;
            }

            $price = $products[$id]['price'];

            $check = mysqli_query($conn, "SELECT stock FROM inventory WHERE id = $id");
            $data = mysqli_fetch_assoc($check);

            if($data['stock'] < $qty){
                echo "<script>alert('Stock tidak cukup untuk ".$products[$id]['product_name']."');</script>";
                exit;
            }

            mysqli_query($conn, "
                INSERT INTO order_detail (sale_id, product_id, qty, price)
                VALUES ('$sale_id','$id','$qty','$price')
            ");

            mysqli_query($conn, "
                UPDATE inventory 
                SET stock = stock - $qty 
                WHERE id = $id
            ");
        }

        unset($_SESSION['cart']);
        $success = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Cart</title>

<style>
/* (CSS kamu tetap, tidak diubah sama sekali) */
body {
    margin:0;
    font-family:'Segoe UI';
    background: url('image/background.jpeg') no-repeat center/cover;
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

/* CSS lainnya tetap */
.topbar { display:flex; justify-content:space-between; align-items:center; padding:15px 40px; background:#c8b79e; }
.brand { display:flex; align-items:center; gap:10px; }
.brand img { width:78px; }
.menu { display:flex; gap:75px; }

.menu-item {
    display:flex;
    flex-direction:column;
    align-items:center;
    text-decoration:none;
    color:#4b3b2a;
    font-size:16px;
    gap:5px;
}
.menu-item img { width:28px; }

.container { display:flex; gap:20px; padding:20px; }
.left { flex:2; }
.right { flex:1; }

.info-card {
    background: rgba(230,216,195,0.7);
    padding:15px;
    border-radius:15px;
    margin-bottom:10px;
    display:flex;
    gap:10px;
}
.info-card input {
    flex:1;
    border:1px solid rgba(75,59,42,0.2);
    padding:7px 10px;
    border-radius:10px;
    background: rgba(255,255,255,0.3);
}

.save-btn {
    padding:10px;
    border:none;
    border-radius:10px;
    background:linear-gradient(90deg, #4b3b2a, #7a5a3a);
    color:white;
    margin-bottom:15px;
    cursor:pointer;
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

.prod-left img { width:50px; }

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
</style>
</head>

<body>

<!-- POPUP ADDRESS -->
<div class="popup-bg" id="popup">
    <div class="popup">
        <div>Harap isi alamat pengiriman terlebih dahulu</div>
        <button onclick="closePopup()">OK</button>
    </div>
</div>

<!-- POPUP SUCCESS -->
<div class="popup-bg" id="successPopup">
    <div class="popup">
        <div>Pesanan berhasil dibuat</div>
        <button onclick="goToCatalog()">OK</button>
    </div>
</div>

<!-- 🔥 POPUP LIMIT -->
<div class="popup-bg" id="limitPopup">
    <div class="popup">
        <div>Maksimal pembelian 5 untuk 1 produk</div>
        <button onclick="closeLimitPopup()">OK</button>
    </div>
</div>

<div class="topbar">
    <div class="brand">
        <img src="icon/logo.png">
        <h2>Apotek Keluarga</h2>
    </div>

    <div class="menu">
        <a href="dashboard.php" class="menu-item"><img src="icon/Dashboard.png">Dashboard</a>
        <a href="catalog.php" class="menu-item"><img src="icon/catalog.png">Catalog</a>
        <a href="cart.php" class="menu-item"><img src="icon/cart.png">Cart</a>
        <a href="#" class="menu-item"><img src="icon/profile.png">Profile</a>
    </div>
</div>

<div class="container">
<form method="POST" style="display:flex; width:100%; gap:20px;">

<div class="left">

<div class="info-card">
    <b>Receiver :</b>
    <input type="text" id="name" name="name" value="<?= $customer['name'] ?>">
</div>

<div class="info-card">
    <b>Address :</b>
    <input type="text" id="address" name="address" value="<?= $customer['address'] ?>">
</div>

<button class="save-btn" name="save">Save</button>

<?php if(isset($_SESSION['cart'])): ?>
<?php foreach ($_SESSION['cart'] as $id=>$qty): ?>
<?php if(isset($products[$id])): ?>

<div class="product">
    <div class="prod-left">
        <img src="image/<?= $products[$id]['image'] ?>" onerror="this.src='image/default.png'">
        <div>
            <b><?= $products[$id]['product_name'] ?></b><br>
            Rp <?= number_format($products[$id]['price']) ?>
        </div>
    </div>

    <div class="qty">
        <a href="?action=minus&id=<?= $id ?>">-</a>
        <span><?= $qty ?></span>
        <a href="?action=plus&id=<?= $id ?>">+</a>
    </div>

    <div>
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

    <div class="pay-row">
        <label><input type="radio" name="payment" value="QRIS"> QRIS</label>
        <div class="logo-group">
            <img src="icon/qris.png">
        </div>
    </div>

    <div class="pay-row">
        <label><input type="radio" name="payment" value="E-Wallet" checked> E-Wallet</label>
        <div class="logo-group">
            <img src="icon/dana.png">
            <img src="icon/ovo.png">
            <img src="icon/shopeepay.png">
            <img src="icon/gopay.png">
        </div>
    </div>

    <div class="pay-row">
        <label><input type="radio" name="payment" value="Bank"> Bank</label>
        <div class="logo-group">
            <img src="icon/bca.png">
            <img src="icon/bni.png">
            <img src="icon/mandiri.png">
            <img src="icon/bri.png">
        </div>
    </div>

    <button class="checkout" name="checkout" id="checkoutBtn">CHECKOUT</button>
</div>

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

function goToCatalog(){
    window.location = "catalog.php";
}
</script>

<?php if($success): ?>
<script>
document.getElementById("successPopup").style.display = "flex";
</script>
<?php endif; ?>

<?php if(isset($_SESSION['limit'])): ?>
<script>
document.getElementById("limitPopup").style.display = "flex";
</script>
<?php unset($_SESSION['limit']); endif; ?>

</body>
</html>