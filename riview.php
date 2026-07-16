<?php
include "db.php";

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';

if($bulan != ''){
    $filter = "WHERE MONTH(s.created_at) = '$bulan'";
}else{
    $filter = "";
}

$query = "
SELECT 
    s.*,
    GROUP_CONCAT(i.product_name SEPARATOR ', ') AS products,
    GROUP_CONCAT(od.qty SEPARATOR ', ') AS quantities
FROM sales s
JOIN order_detail od ON s.id = od.sale_id
JOIN inventory i ON od.product_id = i.id
$filter
GROUP BY s.id
ORDER BY s.id DESC
";

$sales = mysqli_query($conn, $query);

if(isset($_GET['export']) && $_GET['export'] == 'excel'){

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=laporan_transaksi.xls");

    echo "<table border='1'>";
    echo "<tr>
            <th>ID</th>
            <th>Nama</th>
            <th>Alamat</th>
            <th>Barang</th>
            <th>Qty</th>
            <th>Payment</th>
            <th>Total</th>
            <th>Tanggal</th>
            <th>Source</th>
          </tr>";

    while($row = mysqli_fetch_assoc($sales)){
        $total = number_format($row['total'], 0, ',', '.');
        $tanggal = date("d/m/Y H:i", strtotime($row['created_at']));

        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['customer_name']}</td>
                <td>{$row['address']}</td>
                <td>{$row['products']}</td>
                <td>{$row['quantities']}</td>
                <td>{$row['payment_method']}</td>
                <td>Rp {$total}</td>
                <td>{$tanggal}</td>
                <td>{$row['source']}</td>
              </tr>";
    }

    echo "</table>";
    exit;
}

$nama_bulan = [
    "01"=>"Januari","02"=>"Februari","03"=>"Maret",
    "04"=>"April","05"=>"Mei","06"=>"Juni",
    "07"=>"Juli","08"=>"Agustus","09"=>"September",
    "10"=>"Oktober","11"=>"November","12"=>"Desember"
];
?>

<!DOCTYPE html>
<html>
<head>
<title>Review Order</title>

<style>
body {
    margin:0;
    font-family:'Segoe UI';
    color:#4b3b2a;
    background: url('image/background.jpeg') no-repeat center center;
    background-size: cover;
    background-attachment: fixed;
}

body::before {
    content:"";
    position:fixed;
    inset:0;
    background: rgba(255,255,255,0.25);
    z-index:-1;
}

/* TOPBAR */
.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:15px 40px;
    background:#c8b79e;
}
.brand { display:flex; gap:10px; align-items:center; }
.brand img { width:70px; }

.menu { display:flex; gap:70px; }

.menu-item {
    display:flex;
    flex-direction:column;
    align-items:center;
    text-decoration:none;
    color:#4b3b2a;
    font-size:14px;
    gap:5px;
}
.menu-item img { width:26px; }

.container { padding:20px; }

.card {
    background: rgba(230,216,195,0.75);
    backdrop-filter: blur(10px);
    padding:25px;
    border-radius:20px;
}

.header-row {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:10px;
}

.header-actions {
    display:flex;
    gap:8px;
    align-items:center;
}

.btn {
    background:#4b3b2a;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:12px;
    cursor:pointer;
    font-size:14px;
}

.btn:hover {
    background:#6a5238;
}

.custom-dropdown {
    background:#a8895f;
    color:white;
    padding:10px 20px;
    border-radius:12px;
    font-size:14px;
    cursor:pointer;
}

/* DROPDOWN */
.filter-wrapper { position:relative; }

.dropdown-menu {
    display:none;
    position:absolute;
    top:110%;
    right:0;
    background:white;
    border-radius:12px;
    overflow:hidden;
    width:170px;
    z-index:100;
    box-shadow:0 8px 25px rgba(0,0,0,0.2);
}

.dropdown-menu div {
    padding:10px 14px;
    cursor:pointer;
    color:#3b2d20;
}

.dropdown-menu div:hover {
    background:#f0e2cc;
}

/* TABLE */
table {
    width:100%;
    border-collapse:separate;
    border-spacing:0 10px;
    table-layout: fixed;
}

th, td {
    padding:12px;
    text-align:left;
    vertical-align:middle;
    font-size:14px;
}

th {
    background:#b89c74;
    color:white;
}

td {
    background: rgba(255,255,255,0.45);
    backdrop-filter: blur(6px);
}

tr td:first-child { border-radius:10px 0 0 10px; }
tr td:last-child { border-radius:0 10px 10px 0; }

.badge {
    background:#4b3b2a;
    color:white;
    padding:5px 10px;
    border-radius:12px;
    font-size:11px;
}

/* 🔥 PRINT MODE */
@media print {

    body {
        background:white !important;
    }

    body::before {
        display:none;
    }

    .topbar,
    .menu,
    .header-actions,
    .custom-dropdown {
        display:none !important;
    }

    .card {
        background:white !important;
        padding:0;
        box-shadow:none;
    }

    table {
        border-spacing:0;
    }

    th {
        background:#b89c74 !important;
        color:white;
    }

    td {
        background:white !important;
    }
}
</style>
</head>

<body>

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
<div class="card">

<div class="header-row">
    <h3>Daftar Transaksi</h3>

    <div class="header-actions">
        <div class="filter-wrapper">
            <div class="custom-dropdown" onclick="toggleDropdown()">
                <?= $bulan ? $nama_bulan[$bulan] : 'Semua Bulan' ?> ▼
            </div>

            <div id="dropdownMenu" class="dropdown-menu">
                <div onclick="selectBulan('')">Semua Bulan</div>
                <?php foreach($nama_bulan as $key => $val): ?>
                    <div onclick="selectBulan('<?= $key ?>')"><?= $val ?></div>
                <?php endforeach; ?>
            </div>
        </div>

        <button class="btn" onclick="window.print()">Print</button>
        <a href="?export=excel&bulan=<?= $bulan ?>" class="btn">Excel</a>
    </div>
</div>

<form id="filterForm" method="GET">
    <input type="hidden" name="bulan" id="bulanInput">
</form>

<p>Total transaksi: <?= mysqli_num_rows($sales) ?></p>

<table>
<tr>
    <th>ID</th>
    <th>Nama</th>
    <th>Alamat</th>
    <th>Barang</th>
    <th>Qty</th>
    <th>Payment</th>
    <th>Total</th>
    <th>Tanggal</th>
    <th>Source</th>
</tr>

<?php while($row = mysqli_fetch_assoc($sales)): ?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['customer_name'] ?></td>
    <td><?= $row['address'] ?></td>
    <td><?= $row['products'] ?></td>
    <td><?= $row['quantities'] ?></td>
    <td><?= $row['payment_method'] ?></td>
    <td>Rp <?= number_format($row['total'],0,',','.') ?></td>
    <td><?= date("d/m/Y H:i", strtotime($row['created_at'])) ?></td>
    <td><span class="badge"><?= $row['source'] ?></span></td>
</tr>
<?php endwhile; ?>
</table>

</div>
</div>

<script>
function toggleDropdown(){
    const menu = document.getElementById("dropdownMenu");
    menu.style.display = menu.style.display === "block" ? "none" : "block";
}

function selectBulan(val){
    document.getElementById("bulanInput").value = val;
    document.getElementById("filterForm").submit();
}

document.addEventListener("click", function(e){
    if(!e.target.closest(".filter-wrapper")){
        document.getElementById("dropdownMenu").style.display = "none";
    }
});
</script>

</body>
</html>