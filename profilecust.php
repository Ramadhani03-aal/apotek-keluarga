<?php
session_start();
include "db.php";

// 🔥 CEK LOGIN
if(!isset($_SESSION['customer'])){
    header("Location: login.php");
    exit;
}
// 🔥 AMBIL DATA USER
$user = $_SESSION['customer'];
$name = $user['name'];



$page = basename($_SERVER['PHP_SELF']);/* ACTIVE ORDER */$activeOrder = mysqli_query($conn,"    SELECT midtrans_order_id    FROM sales    WHERE customer_name='$name'    AND order_status != 'delivered'    ORDER BY id DESC    LIMIT 1");$order = mysqli_fetch_assoc($activeOrder);
/* ========================= */
/* 🔥 UPDATE PROFILE DISINI */
/* ========================= */
if(isset($_POST['updateProfile'])){

    $id = $user['id'];

    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $birth_date = $_POST['birth_date'];
    $age = $_POST['age'];
    $address = $_POST['address'];
    $password = $_POST['password'];

    if(!empty($password)){
        mysqli_query($conn, "
            UPDATE users 
            SET 
                name='$name',
                password='$password',
                phone='$phone',
                gender='$gender',
                birth_date='$birth_date',
                age='$age',
                address='$address'
            WHERE id='$id'
        ");
    } else {
        mysqli_query($conn, "
            UPDATE users 
            SET 
                name='$name',
                phone='$phone',
                gender='$gender',
                birth_date='$birth_date',
                age='$age',
                address='$address'
            WHERE id='$id'
        ");
    }

    // update session
    $_SESSION['customer']['name'] = $name;
    $_SESSION['customer']['phone'] = $phone;
    $_SESSION['customer']['gender'] = $gender;
    $_SESSION['customer']['birth_date'] = $birth_date;
    $_SESSION['customer']['age'] = $age;
    $_SESSION['customer']['address'] = $address;
  

$_SESSION['success'] = true;
header("Location: profilecust.php");
exit;
    
}

// 🔥 AMBIL ORDER HISTORY SESUAI USER
$bulan = $_GET['bulan'] ?? '';

$filterBulan = "";
if($bulan > 0){
    $filterBulan = " AND MONTH(s.created_at) = $bulan";
}

$query = "
SELECT
    s.*,
    GROUP_CONCAT(i.product_name SEPARATOR ', ') AS products,
    GROUP_CONCAT(od.qty SEPARATOR ', ') AS quantities
FROM sales s
JOIN order_detail od ON s.id = od.sale_id
JOIN inventory i ON od.product_id = i.id
WHERE s.user_id = '".$user['id']."'
$filterBulan
GROUP BY s.id
ORDER BY s.id DESC
";


$nama_bulan = [
    '01'=>'January',
    '02'=>'February',
    '03'=>'March',
    '04'=>'April',
    '05'=>'May',
    '06'=>'June',
    '07'=>'July',
    '08'=>'August',
    '09'=>'September',
    '10'=>'October',
    '11'=>'November',
    '12'=>'December'
];

$history = mysqli_query($conn, $query);

// 🔥 CEK ERROR QUERY
if(!$history){
    die("Query Error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile</title>

<style>
/* TOPBAR */
.topbar{    display:flex;    justify-content:space-between;    align-items:center;    padding:10px 24px;    background:#c8b79e;  }  
.brand{    display:flex;    align-items:center;    gap:10px;    margin-left:0;}
.brand img{    width:48px;}.brand h3{    font-family:'Playfair Display', serif;    font-size:18px;    margin:0;    font-weight:600;    color:#4b3b2a;}
.menu{    display:flex;    gap:20px;    justify-content:flex-end;    align-items:center;    margin-left:auto;}
.menu-item{    display:flex;    flex-direction:column;    align-items:center;    justify-content:center;    text-decoration:none;    color:#4b3b2a;    width:68px;    height:68px;    font-size:14px;    gap:6px;    border-radius:18px;    transition:0.3s;    position:relative;    padding:0;}
.menu-item img{    width:22px;    object-fit:contain;    pointer-events:none;}
.menu-item:hover{    background:#a89272;}
.menu-item.active{    background:#b8a589;    border-radius:20px;}

/* CONTENT */
.container{
    padding:40px;
}

/* PROFILE CARD */
.profile-card{
    background:white;
    border-radius:20px;
    padding:30px;
    max-width:500px;
    margin:auto;
    box-shadow:0 5px 20px rgba(0,0,0,0.1);
    text-align:center;
}

/* FOTO */
.profile-img{
    width:100px;
    height:100px;
    border-radius:50%;
    background:#d9cfc0;
    margin:auto;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:40px;
}

/* INFO */
.info{
    margin-top:20px;
    text-align:left;
}

.info p{
    margin:8px 0;
}

/* BUTTON */
.btn{
    margin-top:12px;
    padding:12px;              /* 🔥 samain tinggi */
    width:100%;
    border:none;
    border-radius:12px;        /* 🔥 samain curve */
    cursor:pointer;
    display:block;
    text-align:center;
    text-decoration:none;
    font-size:14px;
    font-weight:500;
    box-sizing:border-box;     /* 🔥 penting biar width konsisten */
}

.edit{
    background:#7a5c3e;
    color:white;
}

.logout{
    background:#e74c3c;
    color:white;
}

/* HISTORY */
.history{
    margin-top:30px;
    text-align:left;
}

.history-item{
    background:#f8f5ef;
    padding:10px;
    border-radius:10px;
    margin-bottom:10px;
}
.edit-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 15px;
}

.edit-form input,
.edit-form select {
    width: 100%;
    padding: 10px;
    border-radius: 10px;
    border: 1px solid #ccc;
    box-sizing: border-box;
}

.edit-form .full {
    grid-column: 1 / -1;
}

.edit-form button {
    grid-column: 1 / -1;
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

.popup button{
    margin-top:15px;
    padding:8px 20px;
    border:none;
    border-radius:10px;
    background:#7a5c3e;
    color:white;
    cursor:pointer;
}
.popup-actions{
    margin-top:15px;
    display:flex;
    justify-content:center;
    gap:15px;
}

.popup-actions button{
    min-width:90px;
}
body {
    margin:0;
    font-family:'Segoe UI';
    background: url('image/bg.png') no-repeat center/cover;
    color:#4b3b2a;
}
.history-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:15px;
    gap:10px;
    flex-wrap:wrap;
}

.dropdown{
    position:relative;
}

.dropdown-btn{
    background:linear-gradient(90deg,#4b3b2a,#7a5a3a);
    color:white;
    padding:10px 15px;
    border-radius:12px;
    cursor:pointer;
    min-width:140px;
    text-align:center;
    user-select:none;
}

.dropdown-content{
    display:none;
    position:absolute;
    top:45px;
    left:0;
    width:100%;
    background:#faf7f2;
    border-radius:12px;
    box-shadow:0 5px 15px rgba(0,0,0,0.15);
    z-index:100;
    max-height:300px;
    overflow-y:auto;
}

.dropdown-content div{
    padding:10px;
    cursor:pointer;
}

.dropdown-content div:hover{
    background:#a8895f;
    color:white;
}

.show{
    display:block;
}

.toggle-history{
    background:#c8b79e;
    border:none;
    padding:10px 15px;
    border-radius:12px;
    cursor:pointer;
    font-weight:600;
}

#historyContent{
    display:none;
}@media screen and (max-width: 768px){    html, body{        width:100%;        overflow-x:hidden;    }    *{        box-sizing:border-box;    }    .topbar{        flex-direction:column;        align-items:center;        padding:10px;        gap:10px;    }    .brand{        flex-direction:row;        justify-content:center;        align-items:center;        width:100%;        gap:8px;    }    .brand img{        width:42px;    }    .brand h3{        font-size:16px;    }    .menu{        width:100%;        display:flex;        justify-content:space-between;        gap:4px;        flex-wrap:nowrap;    }    .menu-item{        width:52px;        height:52px;        font-size:10px;        gap:3px;    }    .menu-item img{        width:16px;    }    .container{        padding:15px;    }    .profile-card{        width:100%;        max-width:100%;        padding:20px;        border-radius:16px;    }    .profile-img{        width:80px;        height:80px;        font-size:32px;    }    .info p{        font-size:14px;        word-break:break-word;    }    .edit-form{        grid-template-columns:1fr;    }    .history-header{        flex-direction:column;        align-items:flex-start;    }    .dropdown-btn,    .toggle-history{        width:100%;    }    .popup{        width:90%;        min-width:auto;    }}
</style>
</head>

<body>

<div class="popup-bg" id="successPopup">
    <div class="popup">
        <div>✅ Profile berhasil diupdate</div>
        <button onclick="closeSuccess()">OK</button>
    </div>
</div>
<!-- TOPBAR -->
<div class="topbar">
    <div class="brand">
        <img src="icon/logo.png">
        <h3>Apotek Keluarga</h3>
    </div>

    <div class="menu">
        <a href="dashboardcust.php" class="menu-item <?= $page=='dashboardcust.php' ? 'active' : '' ?>">
            <img src="icon/dashboard.png">
            Dashboard
        </a>

        <a href="catalog.php" class="menu-item <?= $page=='catalog.php' ? 'active' : '' ?>">
            <img src="icon/catalog.png">
            Catalog
        </a>

        <a href="cart.php" class="menu-item <?= $page=='cart.php' ? 'active' : '' ?>">
            <img src="icon/cart2.png">
            Cart
        
        <a href="<?= $order ? 'my_orders.php?order_id='.$order['midtrans_order_id'] : 'my_orders.php' ?>"
        class="menu-item <?= ($page=='my_orders.php') ? 'active' : '' ?>">
            <img src="icon/myorders.png">
            My Orders
        </a>
        
        <a href="profilecust.php" class="menu-item <?= $page=='profilecust.php' ? 'active' : '' ?>">
            <img src="icon/profile.png">
            Profile
        </a>
    </div>
</div>

<!-- CONTENT -->
<div class="container">

    <div class="profile-card">

        <!-- FOTO -->
        <div class="profile-img">
    <?php
    if(($user['gender'] ?? '') == 'L'){
        echo '👨';
    } elseif(($user['gender'] ?? '') == 'P'){
        echo '👩';
    } else {
        echo '👤';
    }
    ?>
</div>

        <h2><?= $user['name'] ?></h2>
        <p><?= $user['email'] ?></p>

        <!-- INFO -->
        <div class="info">
            <p><b>Name:</b> <?= $user['name'] ?></p>
            <p><b>Email:</b> <?= $user['email'] ?></p>
            <p><b>Gender:</b> <?= $user['gender'] ?? '-' ?></p>
            <p><b>No HP:</b> <?= $user['phone'] ?? '-' ?></p>
            <p><b>Tanggal Lahir:</b> <?= $user['birth_date'] ?? '-' ?></p>
            <p><b>Umur:</b> <?= $user['age'] ?? '-' ?></p>
            <p><b>Alamat:</b> <?= $user['address'] ?? '-' ?></p>
        </div>

        <!-- BUTTON -->
        <button class="btn edit" onclick="toggleEdit()">Edit Profile</button>
        <div id="editForm" style="display:none; margin-top:15px;">
            <form method="POST" class="edit-form">

                <input type="text" name="name" value="<?= $user['name'] ?>" placeholder="Nama" class="full">

                <input type="password" name="password" placeholder="Isi jika ingin ganti password">

                <input type="text" name="phone" value="<?= $user['phone'] ?? '' ?>" placeholder="No HP">

                <select name="gender">
                    <option value="">Pilih Gender</option>
                    <option value="L" <?= ($user['gender'] ?? '')=='L'?'selected':'' ?>>Laki-laki</option>
                    <option value="P" <?= ($user['gender'] ?? '')=='P'?'selected':'' ?>>Perempuan</option>
                </select>

                <input type="date" name="birth_date" value="<?= $user['birth_date'] ?? '' ?>">

                <input type="number" name="age" value="<?= $user['age'] ?? '' ?>" placeholder="Umur">

                <input type="text" name="address" value="<?= $user['address'] ?? '' ?>" placeholder="Alamat" class="full">

                <button class="btn edit" name="updateProfile">Save</button>
                <button type="button" class="btn" onclick="cancelEdit()" style="background:#ccc;color:black;">Cancel</button>

            </form>
            </div>

        <a href="#" class="btn logout" onclick="openLogoutPopup()">
            Logout
        </a>

        <!-- HISTORY -->
        <div class="history">

    <div class="history-header">

        <h3>Order History</h3>

        <div style="display:flex; gap:10px; align-items:center;">

            <form method="GET" id="bulanForm">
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

            <button class="toggle-history" onclick="toggleHistory()">
                Show
            </button>

        </div>
    </div>

    <div id="historyContent">

        <?php if(mysqli_num_rows($history) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($history)): ?>

                <div class="history-item">
                    <b>Order #<?= $row['id'] ?></b><br>
                    <b>Receiver:</b> <?= $row['receiver_name'] ?><br><br>

                    <?php
                    $products = explode(', ', $row['products']);
                    $qtys = explode(', ', $row['quantities']);

                    for($i=0;$i<count($products);$i++){
                        echo "• {$products[$i]} ({$qtys[$i]})<br>";
                    }
                    ?>

                    <br>
                    Total: Rp <?= number_format($row['total'],0,',','.') ?><br>
                    Payment: <?= $row['payment_method'] ?><br>
                    Date: <?= date("d/m/Y H:i", strtotime($row['created_at'])) ?>
                </div>

            <?php endwhile; ?>
        <?php else: ?>
            <p>Not transactions yet</p>
        <?php endif; ?>

    </div>


</div>
</div>
</div>

<script>
function toggleEdit(){
    let form = document.getElementById("editForm");
    if(form) form.style.display = (form.style.display === "none") ? "block" : "none";
}

function logout(){
    window.location.href = "logout.php";
}
function cancelEdit(){
    document.getElementById("editForm").style.display = "none";
}

function closeSuccess(){
    document.getElementById("successPopup").style.display = "none";
}

</script>
<?php if(isset($_SESSION['success'])): ?>
<script>
document.getElementById("successPopup").style.display = "flex";
</script>
<?php unset($_SESSION['success']); ?>
<?php endif; ?>
<!-- POPUP LOGOUT -->
<div class="popup-bg" id="logoutPopup">
    <div class="popup">
        <div>ARE YOU SURE YOU WANT TO EXIT?</div>

        <div class="popup-actions">
            <button onclick="confirmLogout()">YES</button>
            <button onclick="closeLogoutPopup()">CANCEL</button>
        </div>
    </div>
</div>
<script>
function openLogoutPopup(){
    document.getElementById("logoutPopup").style.display = "flex";
}

function closeLogoutPopup(){
    document.getElementById("logoutPopup").style.display = "none";
}

function confirmLogout(){
    window.location.href = "logoutcust.php";
}
function toggleDropdown(){
    document.getElementById("dropdownMenu").classList.toggle("show");
}

function selectBulan(val){
    document.getElementById("bulanInput").value = val;
    document.getElementById("bulanForm").submit();
}

window.onclick = function(e){
    if(!e.target.closest('.dropdown')){
        document.getElementById("dropdownMenu").classList.remove("show");
    }
}

function toggleHistory(){
    let content = document.getElementById("historyContent");
    let btn = document.querySelector(".toggle-history");

    if(content.style.display === "none"){
        content.style.display = "block";
        btn.innerText = "Hide";
    }else{
        content.style.display = "none";
        btn.innerText = "Show";
    }
}
</script>
</body>
</html>