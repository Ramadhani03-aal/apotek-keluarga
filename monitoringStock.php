<?php 

include 'db.php'; 

$page = basename($_SERVER['PHP_SELF']);

?>



<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<title>Monitoring Stock</title>



<style>

    body {

        margin: 0;

        font-family: 'Segoe UI', sans-serif;

        color: #4b3b2a;

        background: #f3ede4;

    }



    /* TOPBAR */

    .topbar{
    display:flex;
    align-items:center;
    padding:16px 28px;
    background:#c8b79e;
    width:100%;
}

.header-print{
    display:flex;
    align-items:center;
    gap:16px;
}

.logo{
    width:50px;
    height:auto;
}

.header-print h2{
    margin:0;
    font-family:'Playfair Display', serif;
    font-size:22px;
    font-weight:600;
    color:#4b3b2a;
}


    /* CONTENT */

    .container {

        padding: 40px;

    }



    .card {

        background: white;

        padding: 25px;

        border-radius: 15px;

    }



    .back-btn {

        display: inline-block;

        margin-bottom: 20px;

        padding: 10px 20px;

        background: #7a5c3e;

        color: white;

        text-decoration: none;

        border-radius: 10px;

        transition: 0.3s;

    }



    .back-btn:hover {

        background: #5f452f;

    }



    table {

        width: 100%;

        border-collapse: collapse;

        margin-top: 20px;

    }



    th, td {

        padding: 12px;

        text-align: center;

    }



    th {

        background: #d8cbb5;

    }



    tr:nth-child(even) {

        background: #f5f5f5;

    }



    /* STATUS */

    .low {

        background: #f39c12;

        color: white;

        padding: 5px 10px;

        border-radius: 10px;

    }



    .empty {

        background: #e74c3c;

        color: white;

        padding: 5px 10px;

        border-radius: 10px;

    }



</style>

</head>



<body>



<!-- TOPBAR -->

<div class="topbar">
    <div class="header-print">
        <img src="icon/logo.png" class="logo">
        <h2>Monitoring Stock</h2>
    </div>
</div>
    



<!-- CONTENT -->

<div class="container">

    <div class="card">



        <a href="dashboard.php" class="back-btn">←BACK</a>



        <h2>List of Low Stock and Out of Stock Items</h2>



        <table>

            <tr>

                <th>Product</th>

                <th>Stock</th>

                <th>Limit</th>

                <th>Status</th>

            </tr>



            <?php

            $data = mysqli_query($conn, "

                SELECT * FROM inventory 

                WHERE stock = 0 

                OR stock <= stock_limit

                ORDER BY stock ASC

            ");



            while($row = mysqli_fetch_assoc($data)) {



                if ($row['stock'] == 0) {

                    $status = "<span class='empty'>Out of Stock </span>";

                } else {

                    $status = "<span class='low'>Low Stock</span>";

                }

            ?>



            <tr>

                <td><?= $row['product_name'] ?></td>

                <td><?= $row['stock'] ?></td>

                <td><?= $row['stock_limit'] ?></td>

                <td><?= $status ?></td>

            </tr>



            <?php } ?>



        </table>



    </div>

</div>



</body>

</html>