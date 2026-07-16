<?php 
session_start();
include 'db.php';
include 'driver_block.php'; 

if(!isset($_SESSION['employee'])){
    header("Location: login.php");
    exit;
}

$user = $_SESSION['employee'];

$page = basename($_SERVER['PHP_SELF']);

$filter = $_GET['filter'] ?? '';
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
if($search != ''){
    $query = mysqli_query($conn, 
        "SELECT * FROM inventory 
         WHERE product_name LIKE '%$search%'");
}
elseif($filter == 'low'){
    $query = mysqli_query($conn, "SELECT * FROM inventory WHERE stock <= stock_limit AND stock > 0");
}
elseif($filter == 'out'){
    $query = mysqli_query($conn, "SELECT * FROM inventory WHERE stock = 0");
}
elseif($filter == 'near'){
    $query = mysqli_query($conn,
        "SELECT * FROM inventory
         WHERE expiry_date BETWEEN CURDATE()
         AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)");
}

elseif($filter == 'expired'){
    $query = mysqli_query($conn,
        "SELECT * FROM inventory
         WHERE expiry_date < CURDATE()");
}
elseif($category != ''){
    $query = mysqli_query($conn, "SELECT * FROM inventory WHERE category = '$category'");
}
else{
    $query = mysqli_query($conn, "SELECT * FROM inventory");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inventory - Apotek Keluarga</title>


<style>
body {
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
    background: #f3ede4;
    color: #4b3b2a;
}

/* TOPBAR */
.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:10px 24px;
    background:#c8b79e;
    box-sizing:border-box;
}
.brand{    display:flex;    align-items:center;    gap:10px;    margin-left:0;}
.brand img{    width:48px;}
.brand h2{    margin:0;    font-family:'Playfair Display', serif;    font-size:18px;    font-weight:600;    color:#4b3b2a;}
/* MENU */
.menu{    display:flex;    gap:20px;    justify-content:flex-end;    align-items:center;    margin-left:auto;}
.menu-item{    display:flex;    flex-direction:column;    align-items:center;    justify-content:center;    text-decoration:none;    color:#4b3b2a;    width:68px;    height:68px;    font-size:14px;    gap:6px;    border-radius:18px;    transition:0.3s;    padding:0;}
.menu-item:hover{    background:#a89272;}

.menu-item img{    width:22px;    height:22px;    object-fit:contain;}
.menu-item.active{    background:#b8a589;    border-radius:20px;    transform:none;}

.menu-item p {
    margin: 0;
    font-size: 14px;
}

/* LAYOUT */
.container {
    display: flex;
    align-items: stretch; /* INI PENTING */
}

.sidebar {
    width: 240px;
    background: #b8a589;
    height: auto;
    flex-shrink: 0;
    padding: 25px 15px;
    display: flex;
    flex-direction: column;
    gap: 18px;
}

/* TITLE */
.sidebar-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 10px;
}

/* SUBTITLE */
.sidebar-subtitle {
    margin-top: 10px;
    font-size: 14px;
    opacity: 0.7;
}

/* PILL BUTTON */
.side-pill {
    display: block;
    padding: 14px 18px;
    border-radius: 18px;
    background: #d9cfc0;
    color: #4b3b2a;
    text-decoration: none;
    font-size: 15px;
    transition: 0.3s;
    margin: 0 10px;
}
/* CATEGORY DROPDOWN */
.category-list {
    display: none;
    flex-direction: column;
    gap: 12px;
    width: 100%;
}
.category-btn {
    margin: 0 10px;
}

/* BIAR ADA JARAK MASUK */
.category-list .side-pill {
    margin-left: 25px;   /* bikin menjorok */
    margin-right: 10px;
    padding: 12px 15px;
    font-size: 14px;
}

/* SHOW */
.category-list.show {
    display: flex;
}

/* HOVER */
.side-pill:hover {
    background: #cbbba5;
}

/* ACTIVE */
.side-pill.active {
    background: linear-gradient(to right, #5c3d24, #4b2f1b);
    color: white;
    font-weight: 500;
}

/* CONTENT */
.content {
    flex: 1;
    padding: 30px;
    background: url('image/bg.png') no-repeat center center/cover;
    min-height: 100vh; /* BIAR FULL KE SAMPING */
}

.card {
    background: white;
    padding: 20px;
    border-radius: 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.btn {
    background: #7a5c3e;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 10px;
    cursor: pointer;
}

.btn:hover {
    background: #5f452f;
}

table {
    width: 100%;
    margin-top: 20px;
    border-collapse: collapse;
}

th, td {
    padding: 10px;
    text-align: center;
}

th {
    background: #e6dccb;
}

tr:nth-child(even) {
    background: #f8f5ef;
}

.action {
    display: flex;
    justify-content: center;
    gap: 10px;
}

.edit {
    background: orange;
    border: none;
    padding: 5px 10px;
    border-radius: 8px;
    cursor: pointer;
    min-width: 60px;
}

.delete {
    background: red;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 8px;
    cursor: pointer;
    min-width: 60px;
}
.mobile-bottom-nav{
    display:none;
}
 .autocomplete{
    position:relative;
}

.dropdown{
    position:absolute;
    top:100%;
    left:0;
    right:0;
    background:#fff;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
    max-height:200px;
    overflow-y:auto;
    z-index:9999;
}
.dropdown{
    display:block;
    background:white;
    border:1px solid #ddd;
}

.dropdown-item{
    padding:10px;
    cursor:pointer;
}

.dropdown-item:hover{
    background:#f3eee8;
}
@media screen and (max-width:768px){

    *{
        box-sizing:border-box;
    }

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
        display:flex;
        justify-content:center;
        align-items:center;
        width:100%;
        gap:10px;
    }

    .brand img{
        width:42px;
    }

    .brand h2{
        font-size:16px;
        text-align:center;
    }

    .menu{
        display:none;
    }

    .container{
        flex-direction:column;
    }

    .sidebar{
        width:100%;
        padding:15px 10px;
        gap:12px;
    }

    .side-pill{
        font-size:13px;
        padding:12px 14px;
        margin:0;
    }

    .category-list .side-pill{
        margin-left:12px;
        margin-right:0;
    }

    .content{
        padding:15px;
        min-height:auto;
    }

    .card{
        padding:15px;
        border-radius:16px;
        overflow-x:auto;
    }

    .header{
        flex-direction:column;
        align-items:flex-start;
        gap:12px;
    }

    .btn{
        width:100%;
    }

    form[method="GET"]{
        flex-direction:column !important;
    }

    form[method="GET"] input{
        width:100%;
    }

    table{
        min-width:700px;
    }

    .action{
        flex-direction:column;
        gap:6px;
    }

    .edit,
    .delete{
        width:100%;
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

<!-- TOPBAR -->
<div class="topbar">

    <div class="brand">
        <img src="icon/logo.png">
        <h2>Apotek Keluarga - Admin</h2>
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

<div class="container">

    <!-- SIDEBAR -->
    <div class="sidebar">

    <div class="header">
    <h3>Inventory Management</h3>

   
</div>

    <!-- ALL -->
    <a href="inventory.php" 
       class="side-pill <?= (!isset($_GET['filter']) && !isset($_GET['category'])) ? 'active' : '' ?>">
       All Products
    </a>

    <!-- LOW -->
    <a href="inventory.php?filter=low" 
       class="side-pill <?= ($filter=='low') ? 'active' : '' ?>">
       Low Stock
    </a>

    <!-- OUT -->
    <a href="inventory.php?filter=out" 
       class="side-pill <?= ($filter=='out') ? 'active' : '' ?>">
       Out of Stock
    </a>
    <!-- NEAR EXPIRY -->
    <a href="inventory.php?filter=near" 
    class="side-pill <?= ($filter=='near') ? 'active' : '' ?>">
    Near Expiry
    </a>

    <!-- EXPIRED -->
    <a href="inventory.php?filter=expired" 
    class="side-pill <?= ($filter=='expired') ? 'active' : '' ?>">
    Expired
    </a>

    <a href="#" class="side-pill category-btn" onclick="toggleCategory(event)">
    Categories
    </a>
        <div id="categoryMenu" class="category-list">

            <a href="inventory.php?category=Tablet" 
            class="side-pill <?= ($category=='Tablet') ? 'active' : '' ?>">
            Tablet
            </a>

            <a href="inventory.php?category=Syrup" 
            class="side-pill <?= ($category=='Syrup') ? 'active' : '' ?>">
            Sirup
            </a>

            <a href="inventory.php?category=Tetes" 
            class="side-pill <?= ($category=='Tetes') ? 'active' : '' ?>">
            Tetes
            </a>

            <a href="inventory.php?category=Suplemen" 
            class="side-pill <?= ($category=='Suplemen') ? 'active' : '' ?>">
            Suplemen
            </a>

            <a href="inventory.php?category=Non Obat" 
            class="side-pill <?= ($category=='Non Obat') ? 'active' : '' ?>">
            Non Obat
            </a>

</div>
</div>
    

    <!-- CONTENT -->
    <div class="content">
        <div class="card">

            <div class="header">
                <h3>Inventory Management</h3>
                <a href="add.php">
                    <button class="btn">+ Add Item</button>
                </a>
            </div>
          <form id="searchForm" method="GET" style="margin-top:15px;">

    <input type="hidden" name="filter" value="<?= $filter ?>">
    <input type="hidden" name="category" value="<?= $category ?>">

    <div class="autocomplete">

        <input type="text"
               id="searchInput"
               name="search"
               placeholder="Search medicine..."
               value="<?= $search ?>"
               style="width:100%; padding:10px; border-radius:20px; border:1px solid #ccc;">

    </div>

</form>


            <table>
                <tr>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Stock</th>
                    <th>Price</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Action</th>

                </tr>

                <?php while ($row = mysqli_fetch_assoc($query)) {

                $days = (strtotime($row['expiry_date']) - time()) / 86400;

                if($days < 0){
                    $status = "🔴 Expired";
                }
                elseif($days <= 90){
                    $status = "🟡 Near Expiry";
                }
                else{
                    $status = "🟢 Safe";
                }

            ?>
               <tr class="product-row">
                    <td><?= $row['product_name'] ?></td>
                    <td><?= $row['category'] ?></td>
                    <td><?= $row['stock'] ?></td>
                    <td>Rp <?= number_format($row['price']) ?></td>
                    <td><?= $row['expiry_date'] ?></td>
                    <td><?= $status ?></td>
                    <td>
                        <div class="action">

                            <a href="edit.php?id=<?= $row['id'] ?>">
                                <button class="edit">Edit</button>
                            </a>

                            <button class="delete" onclick="confirmDelete(<?= $row['id'] ?>)">Delete</button>

                        </div>
                    </td>

                </tr>
                <?php } ?>

            </table>

        </div>
    </div>

</div>

<!-- JS -->
<script>
function toggleCategory() {
    document.getElementById("categoryMenu").classList.toggle("show");
}

window.onload = function() {
    if(window.location.href.includes("category")){
        document.getElementById("categoryMenu").classList.add("show");
    }
}
</script>
<!-- 🔥 POPUP CONFIRM DELETE -->
<div id="confirmBox" style="
position:fixed;
top:0; left:0;
width:100%; height:100%;
background:rgba(0,0,0,0.3);
display:none;
justify-content:center;
align-items:center;
z-index:999;
">
  <div style="
  background:#f5f2f4;
  padding:25px;
  border-radius:20px;
  width:400px;
  box-shadow:0 5px 20px rgba(0,0,0,0.2);
  ">
    <h3>Confirm</h3>
    <p>Are you sure you want to delete it?</p>
    <div style="text-align:right;">
      <button onclick="closeConfirm()" style="background:green;color:white;padding:8px 15px;border:none;border-radius:10px;">
        Cancel
      </button>

      <button onclick="deleteNow()" style="background:red;color:white;padding:8px 15px;border:none;border-radius:10px;">
        Yes
      </button>
    </div>
  </div>
</div>


<!-- 🔥 POPUP NOTIFICATION -->
<div id="customAlert" style="
position:fixed;
top:0; left:0;
width:100%; height:100%;
background:rgba(0,0,0,0.3);
display:none;
justify-content:center;
align-items:center;
z-index:999;
">
  <div style="
  background:#f5f2f4;
  padding:25px;
  border-radius:20px;
  width:400px;
  box-shadow:0 5px 20px rgba(0,0,0,0.2);
  ">
    <h3>Notification</h3>
    <p id="alertText"></p>
    <div style="text-align:right;">
      <button onclick="closeAlert()" style="background:#7a5c3e;color:white;padding:8px 20px;border:none;border-radius:20px;">
        OK
      </button>
    </div>
  </div>
</div>

<script>
function showAlert(text){
    document.getElementById("customAlert").style.display="flex";
    document.getElementById("alertText").innerText=text;
}

function closeAlert(){
    document.getElementById("customAlert").style.display="none";
}

<?php if(isset($_GET['success'])): ?>
window.addEventListener("load", function(){

    <?php if(isset($_GET['success'])): ?>
        let s="<?= $_GET['success'] ?>";

        if(s=="add"){
            showAlert("New inventory item has been added successfully.");
        }

        if(s=="update"){
            showAlert("Inventory data has been updated successfully.");
        }

        if(s=="delete"){
            showAlert("Inventory item has been deleted successfully.");
        }
    <?php endif; ?>

});
<?php endif; ?>
let deleteId = null;

function confirmDelete(id){
    deleteId = id;
    document.getElementById("confirmBox").style.display = "flex";
}

function closeConfirm(){
    document.getElementById("confirmBox").style.display = "none";
    deleteId = null;
}

function deleteNow(){
    if(deleteId !== null){
        window.location.href = "delete.php?id=" + deleteId;
    }
}

function toggleCategory(e) {
    e.preventDefault(); // biar ga reload
    document.getElementById("categoryMenu").classList.toggle("show");
}

window.onload = function() {
    if(window.location.href.includes("category")){
        document.getElementById("categoryMenu").classList.add("show");
    }
}
</script>
<script>

const input = document.getElementById("searchInput");

input.addEventListener("keyup", function(){

    let keyword = this.value.toLowerCase();

    document.querySelectorAll(".product-row").forEach(row => {

        let productName =
            row.children[0].innerText.toLowerCase();

        if(productName.includes(keyword)){
            row.style.display = "";
        } else {
            row.style.display = "none";
        }

    });

});

</script>




<nav class="mobile-bottom-nav">
    <a href="dashboard.php" class="mobile-bottom-item">
        <img src="icon/dashboard.png">
        <span>Dashboard</span>
    </a>

    <a href="inventory.php" class="mobile-bottom-item active">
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

    <a href="profile.php" class="mobile-bottom-item">
        <img src="icon/profile.png">
        <span>Profile</span>
    </a>
</nav>
</body>
</html>