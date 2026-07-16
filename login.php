<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="google-site-verification" content="vcD9hjz0KXOju6b2baR4-3OHkJmvw0Xr3b-3jVvN_KM" />
<title>Apotek Keluarga Sorowako</title>
<link rel="icon" type="image/png" href="https://apotekkeluarga-sorowako.com/icon/logo.png">
<meta name="description" content="Website resmi Apotek Keluarga Sorowako untuk katalog obat, layanan pelanggan, pemesanan obat, dan informasi apotek.">
<meta name="keywords" content="Apotek Keluarga, Apotek Keluarga Sorowako, apotek sorowako, katalog obat sorowako, obat sorowako">
<meta name="robots" content="index, follow">

<style>
*{
    box-sizing:border-box;
    margin:0;
    padding:0;
}

body{
    font-family:'Segoe UI', sans-serif;
    background:url('image/bg.png') no-repeat center center/cover;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    padding:20px;
}

/* CARD */
.container{
    width:100%;
    max-width:430px;
    background:rgba(255,255,255,0.95);
    padding:28px;
    border-radius:20px;
    box-shadow:0 5px 20px rgba(0,0,0,0.2);

    max-height:90vh;
    overflow-y:auto;
}

/* TITLE */
h2{
    text-align:center;
    margin:10px 0 20px;
    font-size:28px;
}

.logo{
    text-align:center;
    margin-bottom:10px;
}

.logo img{
    width:95px;
}

/* INPUT */
input{
    width:100%;
    padding:12px;
    margin:8px 0;
    border-radius:10px;
    border:1px solid #ccc;
    font-size:15px;
}

input[type="radio"]{
    width:auto;
    margin:0;
    transform:scale(1.05);
}

/* BUTTON */
button{
    width:100%;
    padding:12px;
    border:none;
    border-radius:10px;
    background:#7a5c3e;
    color:white;
    cursor:pointer;
    font-size:15px;
}

button:hover{
    background:#5f452f;
}

/* LINK */
.switch{
    text-align:center;
    margin-top:12px;
    cursor:pointer;
    color:#7a5c3e;
    font-size:15px;
}

/* ALERT */
.alert{
    padding:10px;
    margin-bottom:10px;
    border-radius:10px;
    text-align:center;
    font-size:14px;
}

.error{
    background:#f8d7da;
    color:#721c24;
}

.success{
    background:#d4edda;
    color:#155724;
}

.hidden{
    display:none;
}

/* MOBILE */
@media (max-width: 768px){
    body{
        padding:15px;
        align-items:center;
    }

    .container{
        max-width:95%;
        padding:22px;
        max-height:92vh;
    }

    h2{
        font-size:24px;
    }

    .logo img{
        width:80px;
    }

    input,
    button{
        font-size:14px;
    }
}

@media (max-width: 480px){
    body{
        padding:10px;
        align-items:flex-start;
    }

    .container{
        margin-top:15px;
        max-height:95vh;
        padding:18px;
    }

    h2{
        font-size:22px;
    }
}

/* ===== LOGIN MOBILE UI FIX ===== */
.gender-group{
    margin:12px 0;
}

.gender-group > label{
    display:block;
    margin-bottom:8px;
    color:#4b3b2a;
    font-size:14px;
}

.gender-options{
    display:flex;
    gap:12px;
    flex-wrap:wrap;
}

.gender-options label{
    display:flex;
    align-items:center;
    gap:6px;
    background:rgba(122,92,62,0.08);
    padding:8px 10px;
    border-radius:12px;
    font-size:14px;
    color:#4b3b2a;
}

@media (max-width: 768px){
    body{
        min-height:100dvh;
        padding:18px;
        align-items:center;
        background-position:center;
    }

    .container{
        width:100%;
        max-width:430px;
        padding:24px 22px;
        border-radius:24px;
        max-height:calc(100dvh - 36px);
        background:rgba(255,255,255,0.94);
    }

    .logo{
        margin-bottom:8px;
    }

    .logo img{
        width:82px;
    }

    h2{
        font-size:27px;
        margin:8px 0 18px;
        color:#4b3b2a;
    }

    input{
        min-height:48px;
        padding:12px 14px;
        margin:7px 0;
        border-radius:14px;
        font-size:15px;
        background:rgba(255,255,255,0.85);
    }

    button{
        min-height:48px;
        border-radius:14px;
        font-size:15px;
        margin-top:4px;
        font-weight:600;
    }

    .switch{
        font-size:14px;
        line-height:1.4;
        margin-top:14px;
    }

    .alert{
        border-radius:14px;
        font-size:13px;
        line-height:1.35;
    }

    .gender-options{
        display:grid;
        grid-template-columns:1fr;
        gap:8px;
    }

    .gender-options label{
        width:100%;
        min-height:42px;
        padding:10px 12px;
        border-radius:14px;
    }
}

@media (max-width: 480px){
    body{
        padding:14px;
        align-items:center;
    }

    .container{
        margin-top:0;
        padding:22px 18px;
        max-height:calc(100dvh - 28px);
        border-radius:22px;
    }

    h2{
        font-size:25px;
    }

    .logo img{
        width:78px;
    }

    input{
        min-height:47px;
        font-size:14px;
    }

    button{
        min-height:47px;
    }
}

@media (max-height: 720px){
    body{
        align-items:center;
    }

    .container{
        margin-top:10px;
    }

    .logo img{
        width:70px;
    }

    h2{
        margin:6px 0 14px;
    }

    input{
        min-height:43px;
        margin:6px 0;
    }

    button{
        min-height:43px;
    }
    
}
.field-label{
    display:block;
    margin:10px 0 6px;
    font-size:14px;
    font-weight:600;
    color:#4b3b2a;
}

.date-input{
    width:100%;
    height:44px;
    padding:0 14px;

    border:1px solid #ccc;
    border-radius:14px;

    font-size:14px;
    background:#fff;

    -webkit-appearance:none;
    appearance:none;
}

#age{
    height:44px;
}
</style>
</head>

<body>

<div class="container">

    <!-- 🔥 NOTIF -->
    <?php if(isset($_GET['error'])): ?>
        <div class="alert error">
            <?php
            if($_GET['error'] == 'wrongpw') echo "❌ Incorrect password!";
            elseif($_GET['error'] == 'notfound') echo "❌ Email not found!";
            elseif($_GET['error'] == 'exist') echo "❌ Your email address has been registered!";
            ?>
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert success">
            ✅ Registration was successful. Please log in!
        </div>
    <?php endif; ?>

    <!-- LOGIN -->
    <div id="loginForm">
        <div class="logo">
            <img src="icon/apoteklogo.png">
        </div>

        <h2>Login</h2>

        <form action="auth.php" method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button name="login">Login</button>
        </form>

        <div class="switch" onclick="showRegister()">
            Don’t have an account yet? Sign up
        </div>
    </div>

    <!-- REGISTER -->
<div id="registerForm" class="hidden">

    <div class="logo">
        <img src="icon/apoteklogo.png">
    </div>

    <h2>Register</h2>

    <form action="auth.php" method="POST">

        <input type="text" name="name" placeholder="Name" required>

        <input type="email" name="email" placeholder="Email" required>

        <input type="password" name="password" placeholder="Password" required>

        <!-- DATA DIRI -->
        <div class="gender-group">
            <label><b>Gender:</b></label>

            <div class="gender-options">
                <label>
                    <input type="radio" name="gender" value="L" required>
                    Laki-laki
                </label>

                <label>
                    <input type="radio" name="gender" value="P">
                    Perempuan
                </label>

                <label>
                    <input type="radio" name="gender" value="O">
                    Other
                </label>
            </div>
        </div>

        <input type="text" name="phone" placeholder="Nomor HP" required>
        <div class="input-group">
    <label class="field-label">Date of Birth</label>
    <input type="date"
           name="birth_date"
           class="date-input"
           required>
</div>

      

        <input type="number" id="age" name="age" placeholder="Age" readonly>

        <input type="text" name="address" placeholder="Address (Opsional)">

        <input type="hidden" name="role" value="cust">

        <button name="register">Register</button>
    </form>

    <div class="switch" onclick="showLogin()">
        Already have an account? Log in
    </div>
</div>

<script>
function showRegister(){
    document.getElementById("loginForm").classList.add("hidden");
    document.getElementById("registerForm").classList.remove("hidden");
}

function showLogin(){
    document.getElementById("registerForm").classList.add("hidden");
    document.getElementById("loginForm").classList.remove("hidden");
}

const birthDateInput = document.querySelector('input[name="birth_date"]');

if (birthDateInput) {
    birthDateInput.addEventListener('change', function() {
        let birthDate = new Date(this.value);
        let today = new Date();

        let age = today.getFullYear() - birthDate.getFullYear();
        let m = today.getMonth() - birthDate.getMonth();

        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        document.getElementById("age").value = age;
    });
}
</script>

</body>
</html>