<?php 
session_start();
include 'db.php'; 

$page = basename($_SERVER['PHP_SELF']);

// 🔥 CEK LOGIN
if(!isset($_SESSION['employee'])){
    header("Location: login.php");
    exit;
}

$user = $_SESSION['employee'];


/* ================= UPDATE PROFILE ================= */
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
            UPDATE users SET 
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
            UPDATE users SET 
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
    $_SESSION['employee']['name'] = $name;
    $_SESSION['employee']['phone'] = $phone;
    $_SESSION['employee']['gender'] = $gender;
    $_SESSION['employee']['birth_date'] = $birth_date;
    $_SESSION['employee']['age'] = $age;
    $_SESSION['employee']['address'] = $address;

    $_SESSION['success'] = true;

    header("Location: profile.php");
    exit;
}

$name = $user['name'];
$email = $user['email'];
$role = $user['role'];
$phone = $user['phone'];
$gender = $user['gender'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Profile Employee</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{
    margin:0;
    font-family:'Segoe UI';
    background:url('image/bg.png') no-repeat center/cover;
    color:#4b3b2a;
    padding-top:88px;
    overflow-x:hidden;
}

.topbar{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    z-index:9999;

    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:10px 24px;
    background:#c8b79e;
    box-sizing:border-box;
}

.menu{
    display:flex;
    gap:20px;
    justify-content:flex-end;
    align-items:center;
    margin-left:auto;
}

.brand{
    display:flex;
    align-items:center;
    gap:10px;
    margin-left:0;
}

.brand img{
    width:48px;
    height:auto;
}

.brand h2{
    margin:0;
    font-family:'Playfair Display', serif;
    font-size:18px;
    font-weight:600;
    color:#4b3b2a;
}

.menu{
    display:flex;
    align-items:center;
    gap:12px;
    margin-left:auto;
    padding-right:20px; /* kasih jarak dari kanan */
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
    padding:0;
}

.menu-item img{
    width:24px;
    height:24px;
    object-fit:contain;
}
.menu-item p{
    margin:0;
    font-size:14px;
}

.menu-item:hover{
    background:#b8a589;
    transform:translateY(-2px);
}

.menu-item.active{
    background:#b8a589;
    border-radius:22px;
    transform:scale(1.03);
}
/* PROFILE */
.profile-wrapper{    display:flex;    justify-content:center;    align-items:center;    min-height:calc(100vh - 95px);    padding:30px 15px;}
.profile-card{
    background: rgba(255,255,255,0.96);
    backdrop-filter: blur(12px);
    width: 520px; 
    max-width: 95%;
    padding: 25px;
    border-radius: 30px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.12);
    text-align: center;
}

/* AVATAR */
.avatar{
    width:90px;
    height:90px;
    border-radius:50%;
    background:#c8b79e;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:40px;
    margin:0 auto 12px;
    border:5px solid #fff;
    box-shadow:0 10px 25px rgba(0,0,0,0.1);
}
.profile-name{
    margin:0;
    font-size:32px;
    color:#4b3b2a;
}

.role-badge{
    display:inline-block;
    padding:6px 16px;
    border-radius:20px;
    background:#efe6d8;
    font-size:14px;
    color:#7a5c3e;
    font-weight:600;
    margin:10px 0 20px;
}

.info-box{
    border:1px solid #eee;
    border-radius:20px;
    overflow:hidden;
    margin-bottom:25px;
}

.info-item{
     padding:14px 20px;
    text-align:left;
    border-bottom:1px solid #eee;
}

.info-item:last-child{
    border-bottom:none;
}

.info-item strong{
    color:#6a4c32;
    font-size:15px;
}

.info-item{
    color:#666;
}

.btn{
    width:100%;
    padding:15px;
    border:none;
    border-radius:18px;
    font-size:16px;
    font-weight:600;
    cursor:pointer;
    transition:.3s;
}

.edit{
    background:#7a5c3e;
    color:white;
}

.edit:hover{
    background:#65472d;
    transform:translateY(-2px);
}

.logout{
    background:#f11818;
    color:white;
}

.logout:hover{
    transform:translateY(-2px);
}




/* FORM */
.edit-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 15px;
}

/* biar full width */
.full {
    grid-column: 1 / -1;
}

.edit-form input,
.edit-form select {
    width: 100%;
    padding: 10px;
    border-radius: 10px;
    border: 1px solid #ccc;
    box-sizing: border-box;
}

/* POPUP */
.popup-bg{
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.4);
    display:none;
    justify-content:center;
    align-items:center;
}

.popup{
    background:white;
    padding:20px;
    border-radius:10px;
}

.edit-form label {
    font-size: 13px;
    font-weight: 500;
    display: block;
    margin-top: 10px;
    margin-bottom: 3px;
}
.mobile-bottom-nav{
    display:none;
}
@media screen and (max-width:768px){

    body{
        padding-top:65px;
        padding-bottom:88px;
        overflow-x:hidden;
    }

    .topbar{
        position:fixed;
        top:0;
        left:0;
        right:0;
        z-index:9999;

        height:65px;
        min-height:65px;
        display:flex;
        flex-direction:row;
        align-items:center;
        justify-content:center;
         padding:12px 35px;
    box-sizing:border-box;
        background:#c8b79e;
        gap:0;
    }

    .brand{
        width:100%;
        justify-content:center;
        gap:10px;
    }

 .brand img{
    width:34px;
}

.brand h2{
    font-size:12px;
    line-height:1.2;
}

   .menu{
    display:none !important;
}

.profile-wrapper{
    padding:0 12px 20px;
    min-height:calc(100vh - 154px);
    display:flex;
    justify-content:center;
    align-items:center;
}
    .profile-card{
        width:100%;
        padding:16px;
        border-radius:20px;
    }

    .avatar{
        width:70px;
        height:70px;
        font-size:30px;
    }

    .info{
        font-size:14px;
    }

    .edit-form{
        grid-template-columns:1fr;
    }

    .full{
        grid-column:auto;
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

<!-- POPUP -->
<div class="popup-bg" id="successPopup">
    <div class="popup">
        ✅ Profile updated!
        <br><br>
        <button onclick="closePopup()">OK</button>
    </div>
</div>

<!-- TOPBAR -->
<div class="topbar">

    <div class="brand">
        <img src="icon/logo.png">
        <h2>Apotek Keluarga - <?= ucfirst($role) ?></h2>
    </div>

    <div class="menu">

        <a href="dashboard.php" class="menu-item <?= $page=='dashboard.php' ? 'active' : '' ?>">
            <img src="icon/dashboard.png">
            <p>Dashboard</p>
        </a>

        <a href="inventory.php" class="menu-item <?= $page=='inventory.php' ? 'active' : '' ?>">
            <img src="icon/file.png">
            <p>Inventory</p>
        </a>

        <a href="sales.php" class="menu-item <?= $page=='sales.php' ? 'active' : '' ?>">
            <img src="icon/cart.png">
            <p>Sales</p>
        </a>

        <a href="dashboard_po.php" class="menu-item <?= $page=='dashboard_po.php' ? 'active' : '' ?>">
            <img src="icon/purchase.png">
            <p>Purchase</p>
        </a>

        <a href="order_mgt.php" class="menu-item <?= ($page=='order_mgt.php') ? 'active' : '' ?>">
    <img src="icon/Delivery.png">
    <p>Delivery</p>
</a>

        <a href="profile.php" class="menu-item <?= $page=='profile.php' ? 'active' : '' ?>">
            <img src="icon/profile.png">
            <p>Profile</p>
        </a>

    </div>

</div>

<div class="profile-wrapper">

<div class="profile-card">

    <div class="avatar">
        👤
    </div>

    <h1 class="profile-name"><?= $name ?></h1>

    <div class="role-badge">
        <?= ucfirst($role) ?>
    </div>

    <div class="info-box">

        <div class="info-item">
            <div>
                <strong>Email</strong><br>
                <?= $email ?>
            </div>
        </div>

        <div class="info-item">
            <div>
                <strong>Phone</strong><br>
                <?= !empty($phone) ? $phone : '-' ?>
            </div>
        </div>

        <div class="info-item">
            <div>
                <strong>Gender</strong><br>
                <?= $gender ?>
            </div>
        </div>

        <div class="info-item">
            <div>
                <strong>Role</strong><br>
                <?= ucfirst($role) ?>
            </div>
        </div>

    </div>

    <!-- BUTTON -->
    <button class="btn edit" onclick="toggleEdit()">Edit Profile</button>

    <!-- FORM EDIT -->
     <div id="editForm" style="display:none;">
    <form method="POST" class="edit-form">

    <div class="full">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= $name ?>">
    </div>

    <div>
        <label>Password</label>
        <input type="password" name="password" placeholder="Isi jika ingin ganti password">
    </div>

    <div>
        <label>No HP</label>
        <input type="text" name="phone" value="<?= $phone ?>">
    </div>

    <div>
        <label>Gender</label>
        <select name="gender">
            <option value="L" <?= $gender=='L'?'selected':'' ?>>Laki-laki</option>
            <option value="P" <?= $gender=='P'?'selected':'' ?>>Perempuan</option>
        </select>
    </div>

    <div>
        <label>Tanggal Lahir</label>
        <input type="date" name="birth_date" value="<?= $user['birth_date'] ?? '' ?>">
    </div>

    <div>
        <label>Umur</label>
        <input type="number" name="age" value="<?= $user['age'] ?? '' ?>">
    </div>

    <div class="full">
        <label>Alamat</label>
        <input type="text" name="address" value="<?= $user['address'] ?? '' ?>">
    </div>
<div class="full">
        <button class="btn edit" name="updateProfile">Save</button>
        <button type="button" class="btn" onclick="cancelEdit()">Cancel</button>
        
  </div>
</form>
</div>
<button class="btn logout" onclick="logout()">Logout</button>
</div>
</div> 



<script>
function toggleEdit(){
    let f = document.getElementById("editForm");
    f.style.display = (f.style.display === "none") ? "block" : "none";
}

function cancelEdit(){
    document.getElementById("editForm").style.display = "none";
}

function logout(){
    window.location = "logout.php";
}

function closePopup(){
    document.getElementById("successPopup").style.display = "none";
}
</script>

<?php if(isset($_SESSION['success'])): ?>
<script>
document.getElementById("successPopup").style.display = "flex";
</script>
<?php unset($_SESSION['success']); endif; ?>
<nav class="mobile-bottom-nav">

    <a href="dashboard.php" class="mobile-bottom-item">
        <img src="icon/dashboard.png">
        <span>Dashboard</span>
    </a>

    <a href="inventory.php" class="mobile-bottom-item">
        <img src="icon/file.png">
        <span>Inventory</span>
    </a>

    <a href="sales.php" class="mobile-bottom-item">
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

    <a href="profile.php" class="mobile-bottom-item active">
        <img src="icon/profile.png">
        <span>Profile</span>
    </a>

</nav>
</body>
</html>