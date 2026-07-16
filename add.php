<?php include 'db.php'; ?>



<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<title>Add Produk</title>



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

        background: #ffffff;

        border-radius: 20px;

        padding: 30px;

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



    .btn {

        width: 100%;

        padding: 10px;

        background: #7a5c3e;

        color: white;

        border: none;

        border-radius: 10px;

        cursor: pointer;

        font-weight: bold;

    }



    .btn:hover {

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

        <h2>Add Product </h2>



        <form method="POST">



            <label>Product Name </label>

            <input type="text" name="product_name" required>



            <label>Category</label>

            <input type="text" name="category" required>



            <label>Stock</label>
            <input type="number" name="stock" required>

            <label>Stock Limit</label>
            <input type="number"
                name="stock_limit"
                value="10"
                min="1"
                required>


            <label>Price</label>

            <input type="number" name="price" required>

            <label>Expiry Date</label>
            <input type="date" name="expiry_date" required>



            <button class="btn" name="submit">Save Data</button>

        </form>



        <a href="inventory.php" class="back">← Back</a>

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

  width:350px;

  box-shadow:0 5px 20px rgba(0,0,0,0.2);

  text-align:center;

  ">

    <h3>Notification</h3>

    <p id="alertText"></p>



    <button onclick="closeAlert()" style="

        margin-top:10px;

        background:#7a5c3e;

        color:white;

        padding:8px 20px;

        border:none;

        border-radius:10px;

        cursor:pointer;

    ">

        OK

    </button>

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

</script>



<?php

if (isset($_POST['submit'])) {



    $product_name = $_POST['product_name'];

    $category = $_POST['category'];

    $stock = $_POST['stock'];
    $stock_limit = $_POST['stock_limit'];
    $price = $_POST['price'];
    $expiry_date = $_POST['expiry_date'];



    // 🔥 CEK APAKAH PRODUK SUDAH ADA

    $check = mysqli_query($conn, 

        "SELECT * FROM inventory WHERE product_name = '$product_name'");



    if(mysqli_num_rows($check) > 0){

        // ❌ KALAU ADA → TOLAK

       echo "<script>window.onload=function(){ showAlert('This product already exists. Duplicate products are not allowed.'); }</script>";

    } else {

        // ✅ KALAU BELUM ADA → INSERT

        mysqli_query($conn, "INSERT INTO inventory
        (product_name, category, stock, stock_limit, price, expiry_date)
        VALUES (
        '$product_name',
        '$category',
        '$stock',
        '$stock_limit',
        '$price',
        '$expiry_date'
        )");



        echo "<script>
window.location='inventory.php?success=add';
</script>";
exit();

    }

}

?>


<div id="customAlert" style="
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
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
width:350px;
text-align:center;
box-shadow:0 5px 20px rgba(0,0,0,0.2);
">

<h3>Notification</h3>

<p id="alertText"></p>

<button onclick="closeAlert()" style="
background:#7a5c3e;
color:white;
padding:8px 20px;
border:none;
border-radius:10px;
cursor:pointer;
">
OK
</button>

</div>
</div>
<script>
function showAlert(text){
    document.getElementById("customAlert").style.display = "flex";
    document.getElementById("alertText").innerText = text;
}

function closeAlert(){
    document.getElementById("customAlert").style.display = "none";
}
</script>
<?php
if(isset($_GET['success'])){

    if($_GET['success']=='add'){
        echo "
        <script>
        window.onload=function(){
            showAlert('Product has been added successfully.');
        }
        </script>";
    }

    if($_GET['success']=='update'){
        echo "
        <script>
        window.onload=function(){
            showAlert('Inventory data has been updated successfully.');
        }
        </script>";
    }

    if($_GET['success']=='delete'){
        echo "
        <script>
        window.onload=function(){
            showAlert('Product has been deleted successfully.');
        }
        </script>";
    }
}
?>
</body>

</html>