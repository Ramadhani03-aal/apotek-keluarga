<?php

session_start();
include 'db.php';
if(!isset($_SESSION['employee'])){

    header("Location: login.php");

    exit;

}
$user = $_SESSION['employee'];
$page = basename($_SERVER['PHP_SELF']);
$date = $_GET['date'] ?? date('Y-m-d');
$type = $_GET['type'] ?? 'daily';
$month = $_GET['month'] ?? date('Y-m');
$category = $_GET['category'] ?? 'all';
$sourceFilter = "";

if($category == 'online'){
    $sourceFilter = " AND source='customer'";
}
elseif($category == 'offline'){
    $sourceFilter = " AND source='pos'";
}



if($type == 'monthly'){

    $summary = mysqli_query($conn,"
       SELECT
            SUM(total) as revenue,
            COUNT(*) as transactions,
            AVG(total) as avg_sales
        FROM sales
        WHERE payment_status='success'
        AND DATE_FORMAT(created_at,'%Y-%m')='$month'
        $sourceFilter
    ");

} else {

    $summary = mysqli_query($conn,"
    SELECT
        SUM(total) as revenue,
        COUNT(*) as transactions,
        AVG(total) as avg_sales
    FROM sales
    WHERE payment_status='success'
    AND DATE(created_at)='$date'
    $sourceFilter
");
}

$s = mysqli_fetch_assoc($summary);
$growth = 0;

if($type == 'daily'){

    $yesterday = date('Y-m-d', strtotime($date.' -1 day'));

    $prev = mysqli_query($conn,"
        SELECT SUM(total) as revenue
        FROM sales
        WHERE payment_status='success'
        AND DATE(created_at)='$yesterday'
        $sourceFilter
    ");

    $p = mysqli_fetch_assoc($prev);

    $prevRevenue = $p['revenue'] ?? 0;

    if($prevRevenue > 0){
        $growth = (($s['revenue'] - $prevRevenue) / $prevRevenue) * 100;
    }
}
else{

    $prevMonth = date('Y-m', strtotime($month.'-01 -1 month'));

    $prev = mysqli_query($conn,"
        SELECT SUM(total) as revenue
        FROM sales
        WHERE payment_status='success'
        AND DATE_FORMAT(created_at,'%Y-%m')='$prevMonth'
        $sourceFilter
    ");

    $p = mysqli_fetch_assoc($prev);

    $prevRevenue = $p['revenue'] ?? 0;

    if($prevRevenue > 0){
        $growth = (($s['revenue'] - $prevRevenue) / $prevRevenue) * 100;
    }
}

if($type == 'monthly'){

    $details = mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE payment_status='success'
        AND DATE_FORMAT(created_at,'%Y-%m')='$month'
        $sourceFilter
        ORDER BY created_at DESC
    ");

}else{

    $details = mysqli_query($conn,"
        SELECT *
        FROM sales
        WHERE payment_status='success'
        AND DATE(created_at)='$date'
        $sourceFilter
        ORDER BY created_at DESC
    ");

}

if(isset($_GET['export']) && $_GET['export']=='excel'){

    header("Content-Type: application/vnd.ms-excel");

    if($type=='monthly'){
        header("Content-Disposition: attachment; filename=revenue_report_$month.xls");
    } else {
        header("Content-Disposition: attachment; filename=revenue_report_$date.xls");
    }

    echo "<table border='1'>";

    echo "<tr><th colspan='2'>Revenue Report</th></tr>";

    if($type=='monthly'){
        echo "<tr><td>Period</td><td>$month</td></tr>";
    }else{
        echo "<tr><td>Date</td><td>$date</td></tr>";
    }

    echo "<tr><td>Total Revenue</td><td>Rp ".number_format($s['revenue'])."</td></tr>";

    echo "<tr><td>Total Transactions</td><td>".$s['transactions']."</td></tr>";

    echo "<tr><td>Average Sales</td><td>Rp ".number_format($s['avg_sales'])."</td></tr>";

    echo "</table><br>";

    echo "<table border='1'>
            <tr>
            <th>Sale ID</th>
            <th>Customer Name</th>
            <th>Payment Method</th>
            <th>Total</th>
            <th>Date</th>
        </tr>";

    mysqli_data_seek($details,0);

    while($row=mysqli_fetch_assoc($details)){
        echo "<tr>
                <td>#".$row['id']."</td>
                <td>Rp ".number_format($row['total'])."</td>
                <td>".$row['created_at']."</td>
              </tr>";
    }

    echo "</table>";

    exit;
}



?>



<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<title>Revenue Report</title>



<style>

body{

    margin:0;

    font-family:'Segoe UI',sans-serif;

    color:#4b3b2a;

    background:url('image/bg.png') no-repeat center center/cover;

    min-height:100vh;

}



.topbar{
    display:flex;
    align-items:center;
    padding:16px 28px;
    background:#c8b79e;
    width:100%;
}

.brand{
    display:flex;
    align-items:center;
    gap:16px;
}

.brand img{
    width:50px;
    height:auto;
}

.brand h2{
    margin:0;
    font-family:'Playfair Display', serif;
    font-size:22px;
    font-weight:600;
    color:#4b3b2a;
}



.menu{

    display:flex;

    gap:40px;

}



.menu-item{

    display:flex;

    flex-direction:column;

    align-items:center;

    padding:10px;

    border-radius:20px;

    text-decoration:none;

    color:#4b3b2a;

    transition:0.3s;

}



.menu-item:hover{

    background:#a89272;

}



.menu-item img{

    width:24px;

}



.menu-item.active{

    background:#b8a589;

}



.menu-item p{

    margin:0;

    font-size:14px;

}



.content{

    padding:40px;

}



.card{

    background:rgba(255,255,255,0.88);
    padding:30px;
    border-radius:20px;
    backdrop-filter:blur(5px);
    margin-bottom:35px;

}

.back-page-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:8px 16px;
    background:#b08d57;
    color:white;
    text-decoration:none;
    border-radius:10px;
    font-weight:600;
    transition:.3s;
    margin-bottom:0;
}
.report-select{
    height:42px;
    padding:0 18px;
    border:none;
    border-radius:10px;
    background:#b08d57;
    color:white;
    font-weight:600;
    font-size:15px;
    cursor:pointer;
    min-width:220px;
}
.report-select option{
    background:white;
    color:#4b3b2a;
    padding:12px;
}

.report-select:focus{
    outline:none;
}
.active-tab{
    background:#5c3d24 !important;
    color:white !important;
    box-shadow:0 4px 12px rgba(0,0,0,0.15);
}
.back-page-btn:hover{
    background:#96754a;
}

.filter-box{
    background:white;
    border:1px solid #eee;
    padding:20px;
    border-radius:18px;
    display:flex;
    flex-wrap:wrap;
    gap:15px;
    align-items:center;
    box-shadow:0 5px 15px rgba(0,0,0,.06);
}
.filter-box select,
.filter-box input{
    min-width:180px;
}



.filter-box input{

    padding:10px 14px;

    border:1px solid #d8c9b3;

    border-radius:10px;

    font-size:14px;

}



.filter-box button{

    padding:10px 20px;

    background:#b08d57;

    color:white;

    border:none;

    border-radius:10px;

    cursor:pointer;

    font-weight:600;

}



.filter-box button:hover{

    background:#96754a;

}

.summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:15px;
    margin-top:0px;
    margin-bottom:25px;
}

.summary-box{
    background:white;
    padding:18px 25px;
    border-radius:20px;
    box-shadow:0 8px 20px rgba(0,0,0,.08);
    text-align:center;
    transition:.3s;

    width:75%;
    margin:0 auto;
}

.summary-box:hover{
    transform:translateY(-4px);
}


.summary-box h2{
    margin:0;
    font-size:24px;
    color:#1d9b3a;
}

.summary-box p{
    margin:6px 0 0;
    color:#666;
    font-size:15px;
}


.table-card{
    background:#f7f0e4;
    padding:18px;
    border-radius:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.08);

    width:92%;
    margin:0 auto;
}



.table-card h2{

    margin-top:0;

}


table{
    width:100%;
    border-collapse:separate;
    border-spacing:0 8px;
    background:transparent;
}


th{
    background:#c8b79e;
    color:white;
    padding:10px 12px;
    white-space:nowrap;
    text-align:center;
    border-right:1px solid rgba(255,255,255,0.25);
}

td{
     padding:10px 16px;
    background:white;
    border:none;
}
tr td:first-child{
    border-radius:18px 0 0 18px;
}

tr td:last-child{
    border-radius:0 18px 18px 0;
}



tr:hover{

    background:#faf7f2;

}



.back-btn{

    display:inline-block;

    margin-top:25px;

    margin-bottom:25px;

    padding:12px 22px;

    background:#b08d57;

    color:white;

    text-decoration:none;

    border-radius:12px;

    font-weight:600;

}

.online-badge{
    background:#dff0df;
    color:#2e7d32;
    padding:8px 16px;
    border-radius:20px;
    font-size:14px;
    font-weight:600;
    display:inline-block;
}

.offline-badge{
    background:#f4e4b7;
    color:#9c6b00;
    padding:8px 16px;
    border-radius:20px;
    font-size:14px;
    font-weight:600;
    display:inline-block;
}

.payment-badge{
    padding:8px 16px;
    border-radius:20px;
    font-size:14px;
    font-weight:600;
    display:inline-block;
}

.payment-cash{
    background:#f4e4b7;
    color:#9c6b00;
}

.payment-online{
    background:#f5dddd;
    color:#d84315;
}

.back-btn:hover{

    background:#96754a;

}
.print-btn{
    padding:10px 20px;
    background:#b08d57;
    color:white;
    border:none;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
    text-decoration:none;
    display:inline-block;
}

.print-btn:hover{
    background:#96754a;
}
.report-header{
    text-align:center;
    margin-bottom:25px;
    display:none;
}

.report-header h2{
    margin:0;
    font-size:24px;
}

.report-header h3{
    margin:5px 0;
}
.print-summary{
    display:none;
}
.print-summary table{
    width:100%;
    border-collapse:collapse;
}

.print-summary th,
.print-summary td{
    border:1px solid black;
    padding:8px;
}

.print-summary th{
    width:35%;
    background:#f2f2f2;
    text-align:left;
}


@media print{

    .topbar,
    .filter-box,
    .back-page-btn,
    .print-btn,
    .page-header{
        display:none !important;
    }

    body{
        background:white !important;
        color:black;
        font-size:12px;
    }

    .content{
        padding:0;
    }

    .card{
        background:white !important;
        box-shadow:none !important;
        padding:0;
    }

    .summary{
        display:none !important;
    }

    .report-header{
        display:block !important;
        text-align:center;
        margin-bottom:20px;
    }

    .print-summary{
    display:block !important;
    margin-bottom:40px;
}

    .print-row{
        display:flex;
        justify-content:space-between;
        padding:10px;
        border-bottom:1px solid black;
    }

    .print-row:last-child{
        border-bottom:none;
    }

    .table-card{
        background:white !important;
        box-shadow:none !important;
        padding:0;
    }

    .table-card table{
        width:100%;
        border-collapse:collapse;
    }

    .table-card th,
    .table-card td{
        border:1px solid black !important;
        padding:8px;
        color:black !important;
    }

    .table-card th{
        background:#f2f2f2 !important;
    }
}
.dropdown{
    position:relative;
}

.dropdown-btn{
    background:#b08d57;
    color:white;
    height:42px;
    padding:0 20px;
    border-radius:10px;
    display:flex;
    align-items:center;
    cursor:pointer;
    min-width:220px;
    justify-content:space-between;
}

.dropdown-content{
    display:none;
    position:absolute;
    top:48px;
    left:0;
    width:100%;
    background:white;
    border-radius:12px;
    box-shadow:0 5px 15px rgba(0,0,0,0.15);
    overflow:hidden;
    z-index:100;
}

.dropdown-content div{
    padding:12px 15px;
    cursor:pointer;
}

.dropdown-content div:hover{
    background:#b08d57;
    color:white;
}

.show{
    display:block;
}
@page{
    size:A4 portrait;
    margin:12mm;
}


</style>

</head>



<body>



<div class="topbar">
    <div class="brand">
        <img src="icon/logo.png">
        <h2>Apotek Keluarga - Admin</h2>
    </div>
</div>



<div class="content">

    <div class="card">
        <div class="page-header">

    <a href="dashboard.php" class="back-page-btn">
        ← Back
    </a>

    <h1>Revenue Report 💰</h1>

    <p>Monitor daily pharmacy revenue and transaction history.</p>

</div>
        <div style="display:flex; align-items:center; gap:15px; margin-bottom:20px; flex-wrap:wrap;">

    <a href="?type=daily"
       class="back-page-btn <?= $type=='daily' ? 'active-tab' : '' ?>">
        Daily Report
    </a>

    <a href="?type=monthly"
       class="back-page-btn <?= $type=='monthly' ? 'active-tab' : '' ?>">
        Monthly Report
    </a>

    <div class="dropdown">
    <div class="dropdown-btn" onclick="toggleTypeDropdown()">
        <?=
            $category=='online' ? 'Online Orders' :
            ($category=='offline' ? 'Offline Orders' : 'All Transactions')
        ?> ▾
    </div>

    <div class="dropdown-content" id="typeDropdown">
        <div onclick="selectType('all')">All Transactions</div>
        <div onclick="selectType('online')">Online Orders</div>
        <div onclick="selectType('offline')">Offline Orders</div>
    </div>
</div>

</div>
        </div>
        <form method="GET" class="filter-box">

            <label>Select Date:</label>

            <input type="hidden" name="type" value="<?= $type ?>">
            <input type="hidden" name="category" value="<?= $category ?>">

                <?php if($type == 'monthly'): ?>

                <input type="month"
                    name="month"
                    value="<?= $month ?>">

                <?php else: ?>

                <input type="date"
                    name="date"
                    value="<?= $date ?>">

                <?php endif; ?>

            <button type="submit">Filter</button>
            <button type="button" onclick="window.print()" class="print-btn">
                🖨 Print Report
            </button>
            <a href="?export=excel&type=<?= $type ?>&category=<?= $category ?>&date=<?= $date ?>&month=<?= $month ?>"
            class="print-btn"   
            style="text-decoration:none;">
            📊 Export Excel
            </a>

        </form>


            <div class="report-header">
    <h2>APOTEK KELUARGA</h2>
    <h3>Revenue Report</h3>

    <?php if($type == 'monthly'): ?>
        <p>Period: <?= date('F Y', strtotime($month.'-01')) ?></p>
    <?php else: ?>
        <p>Date: <?= date('d/m/Y', strtotime($date)) ?></p>
    <?php endif; ?>

</div>
          <div class="print-summary">
<table>

<tr>
    <th>Total Revenue</th>
    <td>Rp <?= number_format($s['revenue'] ?? 0) ?></td>
</tr>

<tr>
    <th>Total Transactions</th>
    <td><?= $s['transactions'] ?? 0 ?></td>
</tr>

<tr>
    <th>Average Sales</th>
    <td>Rp <?= number_format($s['avg_sales'] ?? 0) ?></td>
</tr>

</table>
</div>

</div>
        <div class="summary">



            <div class="summary-box">
                <h2>Rp <?= number_format($s['revenue'] ?? 0) ?></h2>
                <p>Total Revenue</p>

            </div>

            <div class="summary-box">
                <h2><?= $s['transactions'] ?? 0 ?></h2>
                <p>Total Transactions</p>

            </div>
            <div class="summary-box">
                <h2>
                    <?= $growth > 0 ? '+' : '' ?>
                    <?= number_format($growth,1) ?>%
                </h2>

                <p>Revenue Growth</p>

                <small style="color:#888;">
                    <?= $type=='daily'
                        ? 'vs Previous Day'
                        : 'vs Previous Month'; ?>
                </small>
            </div>



        </div>


        <div class="table-card">

            <h2>Transaction Details</h2>



            <table>

                <tr>

                    <th>Sale ID</th>
                    <th>Customer Name</th>
                    <th>Order Type</th>
                    <th>Payment Method</th>
                    <th>Total</th>
                    <th>Date</th>

                </tr>



                <?php while($row = mysqli_fetch_assoc($details)): ?>

<tr>

    <td>#<?= $row['id'] ?></td>

    <td><?= htmlspecialchars($row['customer_name']) ?></td>

    <td>
        <?php if($row['source']=='pos'): ?>
            <span class="offline-badge">Walk-in Customer</span>
        <?php else: ?>
            <span class="online-badge">Online Order</span>
        <?php endif; ?>
    </td>

    <td>
        <?php
        $paymentClass =
            strtolower($row['payment_method']) == 'cash'
            ? 'payment-cash'
            : 'payment-online';
        ?>

        <span class="payment-badge <?= $paymentClass ?>">
            <?= strtoupper($row['payment_method']) ?>
        </span>
    </td>

    <td>
        <strong>
            Rp <?= number_format($row['total']) ?>
        </strong>
    </td>

    <td><?= $row['created_at'] ?></td>

</tr>

<?php endwhile; ?>



            </table>

        </div>





    </div>

</div>
<script>
function toggleTypeDropdown(){
    document.getElementById('typeDropdown').classList.toggle('show');
}

function selectType(type){
    const params = new URLSearchParams(window.location.search);

    params.set('category', type);
    params.set('type', '<?= $type ?>');

    <?php if($type=='daily'): ?>
        params.set('date','<?= $date ?>');
    <?php else: ?>
        params.set('month','<?= $month ?>');
    <?php endif; ?>

    location = '?' + params.toString();
}

window.onclick = function(e){
    if(!e.target.closest('.dropdown')){
        document.getElementById('typeDropdown')
            ?.classList.remove('show');
    }
}
</script>

</body>

</html>