<?php

include 'db.php';



$id = intval($_GET['id']);



// ambil data berdasarkan id

$data = mysqli_query($conn, "SELECT * FROM inventory WHERE id=$id");

$row = mysqli_fetch_assoc($data);

?>



<!DOCTYPE html>

<html>

<head>

<title>Edit Item</title>



<style>

    body {

        margin: 0;

        font-family: 'Segoe UI', sans-serif;

        background: #f3ede4;

        color: #4b3b2a;

    }



    /* HEADER */

    .header {

        position: fixed;

        top: 0;

        left: 0;

        width: 100%;

        background: #c8b79e;

        padding: 12px 30px;

        display: flex;

        align-items: center;

        gap: 10px;

        box-shadow: 0 2px 8px rgba(0,0,0,0.1);

        z-index: 100;

    }



    .header img {

        width: 35px;

        height: 35px;

        object-fit: contain;

    }



    .header h2 {

        margin: 0;

        font-size: 18px;

    }



    /* CONTAINER */

    .container {

        display: flex;

        justify-content: center;

        align-items: center;

        height: 100vh;

        padding-top: 60px;

    }



    /* CARD */

    .card {

        background: white;

        padding: 25px;

        border-radius: 20px;

        width: 350px;

        box-shadow: 0 10px 25px rgba(0,0,0,0.1);

    }



    h2 {

        text-align: center;

        margin-bottom: 20px;

    }



    label {

        font-size: 14px;

        display: block;

        margin-bottom: 5px;

    }



    input {

        width: 100%;

        padding: 10px;

        margin-bottom: 15px;

        border-radius: 10px;

        border: 1px solid #ddd;

        background: #f8f5ef;

    }



    input:focus {

        outline: none;

        border: 1px solid #b8a589;

    }



    button {

        width: 100%;

        padding: 10px;

        background: #7a5c3e;

        color: white;

        border: none;

        border-radius: 10px;

        cursor: pointer;

        font-weight: bold;

    }



    button:hover {

        background: #5f452f;

    }



    .back {

        display: block;

        margin-top: 10px;

        text-align: center;

        text-decoration: none;

        color: #7a5c3e;

    }



</style>



</head>

<body>



<!-- HEADER -->

<div class="header">

    <img src="icon/logo.png" alt="Logo">

    <h2>Apotek Keluarga</h2>

</div>



<!-- CONTENT -->

<div class="container">



    <div class="card">

        <h2>Edit Product</h2>



        <form method="POST">



            <label>Product Name</label>

            <input type="text" name="product_name" value="<?= $row['product_name'] ?>" required>



            <label>Category</label>

            <input type="text" name="category" value="<?= $row['category'] ?>" required>



            <label>Stock</label>

            <input type="number" name="stock" value="<?= $row['stock'] ?>" required>

            <label>Stock Limit</label>
            <input type="number"
                name="stock_limit"
                value="<?= $row['stock_limit'] ?>"
                required>



            <label>Price</label>

            <input type="number" name="price" value="<?= $row['price'] ?>" required>

          <label>Expiry Date</label>

<input type="date"
       name="expiry_date"
       value="<?= $row['expiry_date'] ?>"
       required>



            <button name="update">Update Data</button>

        </form>



        <a href="inventory.php" class="back">←BACK</a>

    </div>



</div>



<?php

if (isset($_POST['update'])) {



    $product_name = $_POST['product_name'];

    $category = $_POST['category'];

    $stock = $_POST['stock'];
    $stock_limit = $_POST['stock_limit'];

    $price = $_POST['price'];
    $expiry_date = $_POST['expiry_date'];



    mysqli_query($conn, "UPDATE inventory SET
    product_name='$product_name',
    category='$category',
    stock='$stock',
    stock_limit='$stock_limit',
    price='$price',
    expiry_date='$expiry_date'
    WHERE id=$id
");


    header("Location: inventory.php?success=update");

exit();

}

?>



</body>

</html>