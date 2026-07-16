<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

/* BELUM LOGIN */
if(!isset($_SESSION['employee'])){
?>
<!DOCTYPE html>
<html>
<head>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<script>
Swal.fire({
    icon:'warning',
    title:'Please Login',
    text:'You need to login first.',
    confirmButtonColor:'#8b6543',
    background:'#fffaf5',
    color:'#4b3b2a'
}).then(()=>{
    window.location='login.php';
});
</script>

</body>
</html>
<?php
exit;
}

/* DRIVER BLOCK */
$role = $_SESSION['employee']['role'] ?? '';

if($role == 'driver'){
?>
<!DOCTYPE html>
<html>
<head>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<script>
Swal.fire({
    icon:'error',
    title:'Access Denied',
    text:'Driver cannot access this page.',
    confirmButtonColor:'#8b6543',
    background:'#fffaf5',
    color:'#4b3b2a'
}).then(()=>{
    window.location='order_mgt.php';
});
</script>

</body>
</html>
<?php
exit;
}
?>