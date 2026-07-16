<?php
include "db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(
    !isset($_SESSION['employee']) ||
    !is_array($_SESSION['employee']) ||
    $_SESSION['employee']['role'] != 'admin'
){
    return;
}
?>

<style>
.live-notif{
    position:fixed;
    top:30px;
    right:30px;
    width:320px;
    background:white;
    border-radius:20px;
    padding:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.15);
    z-index:9999;
    display:none;
    animation:slideIn 0.3s ease;
}

.notif-title{
    font-size:16px;
    font-weight:800;
    margin-bottom:10px;
    color:#6f5034;
}

.notif-text{
    font-size:14px;
    color:#666;
    line-height:1.5;
}

.notif-btn{
    margin-top:16px;
    width:100%;
    height:45px;
    border:none;
    border-radius:12px;
    background:#8b6543;
    color:white;
    font-weight:700;
    cursor:pointer;
}

.notif-header{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:10px;
}

.notif-bell{
    width:42px;
    height:42px;
    border-radius:50%;
    background:#f3e7d8;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    animation:ring 0.8s ease infinite;
}

@keyframes ring{
    0%{ transform:rotate(0deg); }
    20%{ transform:rotate(-15deg); }
    40%{ transform:rotate(15deg); }
    60%{ transform:rotate(-10deg); }
    80%{ transform:rotate(10deg); }
    100%{ transform:rotate(0deg); }
}

@keyframes slideIn{
    from{
        opacity:0;
        transform:translateY(-20px);
    }
    to{
        opacity:1;
        transform:translateY(0);
    }
}
</style>

<div id="liveNotif" class="live-notif">
    <div class="notif-header">
        <div class="notif-bell">🔔</div>
        <div class="notif-title">New Order Notification</div>
    </div>

    <div id="notifText" class="notif-text">
        New online order
    </div>

    <button onclick="viewNotif(event)" class="notif-btn">
        Process Order
    </button>
</div>

<audio id="notifSound" preload="auto" playsinline>
    <source src="./notif.mp3" type="audio/mpeg">
</audio>

<script>
let lastNotifId = 0;
let audioUnlocked = false;
let shownNotifIds = [];

const sound = document.getElementById("notifSound");
sound.load();
sound.volume = 1;
sound.muted = false;

function unlockAudio() {

    console.log("unlock dipanggil");

    sound.volume = 1;
    sound.muted = false;

    sound.play()
    .then(() => {
        sound.pause();
        sound.currentTime = 0;
        audioUnlocked = true;
        console.log("audio unlocked");
    })
    .catch(err => console.log("unlock failed:", err));
}

document.addEventListener('click', unlockAudio, { once:true });
document.addEventListener('touchstart', unlockAudio, { once:true });

function checkNotif() {
    fetch('check_notifications.php')
    .then(res => res.json())
    .then(data => {

        if(data && data.id){
            if(!shownNotifIds.includes(data.id)){

                lastNotifId = data.id;
                shownNotifIds.push(data.id);

                document.getElementById("liveNotif").style.display = "block";
                document.getElementById("notifText").innerHTML = data.message;

    
                    sound.currentTime = 0;
                    sound.volume = 1;
                    sound.muted = false;

                    sound.play()
                    .then(() => console.log("notif sound played"))
                    .catch(err => console.log("audio error:", err));
            }
        }

    })
    .catch(err => console.log(err));
}

setInterval(checkNotif, 5000);
checkNotif();

function viewNotif(e){

    e.preventDefault();

    if(!lastNotifId){
        alert("No notification ID found");
        return;
    }

    document.getElementById("liveNotif").style.display = "none";

    fetch('mark_notification.php', {
        method:'POST',
        headers:{
            'Content-Type':'application/x-www-form-urlencoded'
        },
        body:'id=' + encodeURIComponent(lastNotifId)
    })
    .then(response => response.text())
    .then(data => {

    console.log("mark result:", data);

    lastNotifId = 0;

    window.location.href = './monitoringOrders.php';
})
    .catch(error => console.error(error));
}
</script>