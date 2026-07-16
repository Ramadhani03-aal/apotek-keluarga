<?php
session_start();
include "db.php";
include 'driver_block.php';

$user = $_SESSION['employee'];

$page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin</title>

<style>
    html, body {
        width:100%;
        max-width:100%;
        overflow-x:hidden !important;
    }

    *{
        box-sizing:border-box;
    }

    body {
        margin: 0;
        font-family: 'Segoe UI', sans-serif;
        color: #4b3b2a;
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
    margin:0;
    font-family:'Playfair Display', serif;
    font-size:18px;
    font-weight:600;
    color:#4b3b2a;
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
    padding:0;
}

.menu-item:hover{
    background:#b8a589;
    transform:translateY(-2px);
}

    .menu-item img{
    width:24px;
    height:24px;
    object-fit:contain;
}

   .menu-item.active{
    background:#b8a589;
    border-radius:22px;
    transform:scale(1.03);
}

    .menu-item p {
        margin: 0;
        font-size: 14px;
    }

    /* BACKGROUND */
    .content-wrapper {
        position: relative;
        z-index:1;
        background: url('image/bg.png') no-repeat center center/cover;
        min-height: 100vh;
    }

    /* CONTENT */
    .content {
        padding: 40px;
    }

    .card{
    background:rgba(255,255,255,0.88);
    padding:32px;
    border-radius:24px;
    backdrop-filter:blur(8px);
    box-shadow:0 10px 28px rgba(75,59,42,0.08);
}

   .notif{
    background:linear-gradient(135deg,#e74c3c,#ff6b57);
    color:white;
    padding:14px 18px;
    border-radius:14px;
    margin:20px 0;
    font-weight:700;
    box-shadow:0 8px 18px rgba(231,76,60,0.18);
}

    .stats {
    display:flex;
    gap:20px;
    margin-top:20px;
    align-items:stretch;
}
.stats > a{
    flex:1;
    display:flex;
}

   .box{
    flex:1;
    width:100%;
    background:white;
    padding:20px;
    border-radius:15px;
    text-align:center;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
    transition:0.3s;
}

    .box:hover {
        transform: scale(1.05);
    }
    .stat-number-row{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    margin-bottom:10px;
}

.dash-icon{
    width:42px;
    height:42px;
    min-width:42px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:20px;
    line-height:1;
}

.product-icon{
    background:#e9f4ff;
}

.order-icon{
    background:#fff1df;
}
.stock-icon{
    background:#ffe8e8;
}

.box h2{
    margin:0;
    font-size:40px;
}
.chart-card{
    background:#f7f0e4;
    margin:0;
    padding:25px;
    border-radius:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.08);
    flex:2;
    height:100%;
}

.chart-card h2{
    margin:0 0 8px;
    color:#4b3b2a;
}

.chart-card p{
    margin:0 0 20px;
    color:#8b7a68;
}
.chart-content{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:40px;
}
.revenue-icon{
    background:#e6f3dc;
}

#bestSellerChart{
    width:280px !important;
    height:280px !important;
}
.dashboard-bottom{
    display:flex;
    gap:25px;
    margin-top:30px;
    align-items:stretch;
}

.low-stock-card{
    flex:1.2;
    background:#f7f0e4;
    padding:25px;
    border-radius:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.08);
}

.low-stock-card h2{
    margin:0 0 20px;
    color:#4b3b2a;
}

.low-stock-item{
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:14px 0;
    border-bottom:1px solid #eee;
}

.stock-left{
    display:flex;
    align-items:center;
    gap:15px;
}

.stock-left img{
    width:45px;
    height:45px;
    object-fit:cover;
    border-radius:10px;
}

.stock-name{
    font-weight:700;
    color:#2f2f2f;
}

.stock-qty{
    font-size:14px;
    color:#777;
    margin-top:4px;
}

.reorder-badge{
    background:#ffe5e5;
    color:#e74c3c;
    padding:8px 14px;
    border-radius:10px;
    font-size:13px;
    font-weight:600;
}

.inventory-btn{
    display:block;
    width:fit-content;
    margin:20px auto 0;
    padding:12px 22px;
    border:2px solid #f2a3a3;
    border-radius:12px;
    color:#d9534f;
    text-decoration:none;
    font-weight:700;
}
.mobile-bottom-nav{
    display:none;
}
.revenue-amount{
    font-size:32px;
    font-weight:700;
    color:#1d9b3a;
}
.notif{
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:linear-gradient(135deg,#e74c3c,#ff6b57);
    color:white;
    padding:14px 18px;
    border-radius:14px;
    margin:20px 0;
    font-weight:700;
    box-shadow:0 8px 18px rgba(231,76,60,0.18);
    transition:.25s;
}

.notif:hover{
    transform:translateY(-2px);
    filter:brightness(1.05);
}

.notif-view{
    font-size:14px;
    font-weight:600;
    opacity:.95;
    white-space:nowrap;
}
@media screen and (max-width:768px){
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
    font-size:14px;
    text-align:center;
    line-height:1.2;
}

.menu{
    width:100%;
    display:none;
    justify-content:space-between;
    gap:4px;
    padding:10px 8px;
    border-top:1px solid rgba(75,59,42,0.1);
}

    .menu-item{
        width:52px;
        height:52px;
        min-width:auto;
        padding:0;
        gap:3px;
        border-radius:16px;
    }

    .menu-item:hover{
        background:#a89272;
        transform:none;
    }

    .menu-item.active{
        background:#b8a589;
        border-radius:16px;
        transform:none;
    }

    .menu-item img{
        width:16px;
        height:16px;
    }

    .menu-item p{
        font-size:10px;
    }

    .content{
        padding:15px;
    }

    .card{
        padding:18px;
        border-radius:18px;
    }

    .card h1{
        font-size:24px;
    }

    .card p{
        font-size:14px;
    }

    .stats{
        flex-direction:column;
        gap:12px;
    }

    .box{
        width:100%;
        padding:18px;
    }

    .box h2{
        font-size:28px;
    }

    .dashboard-bottom{
        flex-direction:column;
        gap:15px;
    }

   .chart-content{
    width:100%;
    overflow:hidden;
}

.chart-card{
    overflow:hidden;
}

    #bestSellerChart{
        width:220px !important;
        height:220px !important;
        margin:auto;
    }
.low-stock-card{
    overflow:hidden;
}

    .low-stock-item{
        flex-direction:column;
        align-items:flex-start;
        gap:10px;
    }

    .stock-left{
        width:100%;
    }

    .stock-left img{
        width:40px;
        height:40px;
    }

    .reorder-badge{
        width:100%;
        text-align:center;
    }

    .inventory-btn{
        width:100%;
        text-align:center;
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

<!-- CONTENT -->
<div class="content-wrapper">

    <div class="content">
        <div class="card">

            <h1>Welcome, Admin 👋</h1>
            <p>Manage your pharmacy system easily from here.</p>

            
            <?php
            $notif = mysqli_query($conn, "
                SELECT * FROM inventory 
                WHERE stock <= stock_limit
            ");
            $count = mysqli_num_rows($notif);
            ?>
            <?php
            $bestseller = mysqli_query($conn, "
    SELECT 
        inventory.product_name,
        SUM(order_detail.qty) as total_sold
    FROM order_detail
    JOIN inventory ON order_detail.product_id = inventory.id
    GROUP BY order_detail.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");

$productNames = [];
$productSales = [];

while($row = mysqli_fetch_assoc($bestseller)){
    $productNames[] = $row['product_name'];
    $productSales[] = $row['total_sold'];
}

$revenue = mysqli_query($conn, "
    SELECT SUM(total) as total_revenue
    FROM sales
    WHERE DATE(created_at)=CURDATE()
    AND payment_status='success'
");
$lowStock = mysqli_query($conn, "
    SELECT 
        inventory.*,
        product_details.image
    FROM inventory
    LEFT JOIN product_details 
        ON inventory.id = product_details.inventory_id
    WHERE inventory.stock <= inventory.stock_limit
    LIMIT 3
");
$outStock = mysqli_query($conn,"
    SELECT COUNT(*) as total
    FROM inventory
    WHERE stock = 0
");

$out = mysqli_fetch_assoc($outStock);
$r = mysqli_fetch_assoc($revenue);
$nearExpiry = mysqli_query($conn,"
    SELECT COUNT(*) as total
    FROM inventory
    WHERE expiry_date >= CURDATE()
    AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
");

$near = mysqli_fetch_assoc($nearExpiry);

$expired = mysqli_query($conn,"
    SELECT COUNT(*) as total
    FROM inventory
    WHERE expiry_date < CURDATE()
");

$exp = mysqli_fetch_assoc($expired);
            ?>

 <?php if($count > 0): ?>
<a href="inventory.php?filter=low" style="text-decoration:none;">
    <div class="notif">
    <span>
        ⚠️ <?= $count ?> product has low stock
    </span>

    <span class="notif-view">
        View
    </span>
</div>
</a>
<?php if($out['total'] > 0): ?>
<a href="inventory.php?filter=out" style="text-decoration:none;">
    <div class="notif" style="background:#8e2b2b;">
        🚫 <?= $out['total'] ?> products are out of stock
        <span class="notif-view">
        View
    </span>
    </div>
</a>
<?php endif; ?>
<?php endif; ?>
            <?php if($near['total'] > 0): ?>
<a href="inventory.php?filter=near" style="text-decoration:none;">
    <div class="notif" style="background:#f39c12;">
        🟡 <?= $near['total'] ?> medicines are near expiry
        <span class="notif-view">
        View
    </span>
    </div>
</a>
<?php endif; ?>

<?php if($exp['total'] > 0): ?>
<a href="inventory.php?filter=expired" style="text-decoration:none;">
    <div class="notif" style="background:#c0392b;">
        🔴 <?= $exp['total'] ?> medicines have expired
        <span class="notif-view">
        View
    </span>
    </div>
</a>
<?php endif; ?>

            <!-- STATS -->
           

            <div class="stats">

                <?php
                $produk = mysqli_query($conn, "SELECT COUNT(*) as total FROM inventory");
                $p = mysqli_fetch_assoc($produk);
                ?>
            <div class="box">
                <div class="stat-number-row">
                    <div class="dash-icon product-icon">📦</div>
                    <h2><?= $p['total'] ?></h2>
                </div>
                <p>Total Products</p>
            </div>

                <a href="monitoringOrders.php" style="text-decoration:none;color:inherit;flex:1;">
                <div class="box">

                    <?php
                    $orders = mysqli_query($conn,"
                        SELECT COUNT(*) as total
                        FROM sales
                        WHERE payment_status='success'
                    ");
                    $o = mysqli_fetch_assoc($orders);
                    ?>

                    <div class="stat-number-row">
                        <div class="dash-icon order-icon">🛒</div>
                        <h2><?= $o['total'] ?></h2>
                    </div>
                    <p>Monitoring Orders</p>
                </div>
            </a>
             <!--BOX BISA DIKLIK -->
             
            <a href="revenue_report.php" style="text-decoration:none;color:inherit;flex:1;">
    <div class="box">
        <div class="stat-number-row">
            <div class="dash-icon revenue-icon">💵</div>
            <div class="revenue-amount">
    Rp <?= number_format($r['total_revenue'] ?? 0) ?>
</div>
        </div>
        <p>Today's Revenue</p>
    </div>
</a>
            </div>

    <div class="dashboard-bottom">

    <div class="chart-card">
        <h2>Most Purchased Medicines</h2>

        <div class="chart-content">
            <canvas id="bestSellerChart"></canvas>
        </div>
    </div>

    <div class="low-stock-card">
        <h2>Low Stock Items</h2>

        <?php while($item = mysqli_fetch_assoc($lowStock)): ?>
            <div class="low-stock-item">

                <div class="stock-left">
                    <img src="image/<?= $item['image'] ?>">

                    <div>
                        <div class="stock-name">
                            <?= $item['product_name'] ?>
                        </div>

                        <div class="stock-qty">
                            Current Stock: <?= $item['stock'] ?>
                        </div>
                    </div>
                </div>

                <div class="reorder-badge">
                    Reorder Level: <?= $item['stock_limit'] ?>
                </div>

            </div>
        <?php endwhile; ?>

        <a href="inventory.php" class="inventory-btn">
            View All Inventory
        </a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<script>
const ctx = document.getElementById('bestSellerChart');

new Chart(ctx, {
    type: 'pie',
    data: {
        labels: <?= json_encode($productNames) ?>,
        datasets: [{
            data: <?= json_encode($productSales) ?>,
            backgroundColor: [
                '#3498db',
                '#f39c3d',
                '#f45b7a',
                '#f1c24c',
                '#9b59b6'
            ],
            borderColor: '#ffffff',
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    padding: 15,
                    font: {
                        size: 14
                    }
                }
            }
        }
    }
});

</script>

        </div>
    </div>
</div>

<?php include "admin_notifications.php"; ?>
<nav class="mobile-bottom-nav">
    <a href="dashboard.php" class="mobile-bottom-item active">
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

    <a href="profile.php" class="mobile-bottom-item">
        <img src="icon/profile.png">
        <span>Profile</span>
    </a>
</nav>
</body>
</html>