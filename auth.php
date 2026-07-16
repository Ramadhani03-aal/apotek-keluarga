<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db.php';
session_start();

/* ================= LOGIN ================= */
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $data = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if (!$data) {
        die("Query error: " . mysqli_error($conn));
    }

    $user = mysqli_fetch_assoc($data);

    if ($user) {
        if ($user['password'] == $password) {

            session_regenerate_id(true);

            $sessionData = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'gender' => $user['gender'],
                'phone' => $user['phone'],
                'birth_date' => $user['birth_date'],
                'age' => $user['age'],
                'address' => $user['address']
            ];

            if ($user['role'] == 'driver') {

            $_SESSION['employee'] = $sessionData;
            header("Location: order_mgt.php");

        } elseif ($user['role'] == 'admin') {

            $_SESSION['employee'] = $sessionData;
            header("Location: dashboard.php");

        } else {

            $_SESSION['customer'] = $sessionData;
            header("Location: dashboardcust.php");

        }
            exit;

        } else {
            header("Location: login.php?error=wrongpw");
            exit;
        }
    } else {
        header("Location: login.php?error=notfound");
        exit;
    }
}

/* ================= REGISTER ================= */
if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = 'cust';
    $gender = $_POST['gender'];
    $phone = $_POST['phone'];
    $birth_date = $_POST['birth_date'];
    $age = $_POST['age'];
    $address = $_POST['address'];

    $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");

    if (!$check) {
        die("Query error: " . mysqli_error($conn));
    }

    if (mysqli_num_rows($check) > 0) {
        header("Location: login.php?error=exist");
        exit;
    }

    $insert = mysqli_query($conn, "
        INSERT INTO users 
        (name, email, password, role, gender, phone, birth_date, age, address) 
        VALUES 
        ('$name', '$email', '$password', '$role', '$gender', '$phone', '$birth_date', '$age', '$address')
    ");

    if (!$insert) {
        die("Insert error: " . mysqli_error($conn));
    }

    header("Location: login.php?success=registered");
    exit;
}
?>