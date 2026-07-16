<style>
.toast{
    position:fixed;
    top:30px;
    right:30px;
    left:auto;

    width:420px;
    max-width:calc(100vw - 40px);

    background:#fff;
    color:#4b3b2a;

    padding:22px 24px;
    border-radius:28px;

    display:none;
    z-index:999999;

    box-shadow:
        0 18px 40px rgba(0,0,0,.14);

    animation:toastSlide .35s ease;
}

.toast-title{
    font-size:17px;
    font-weight:700;
    margin-bottom:6px;
}

.toast-message{
    font-size:14px;
    color:#6b5b4a;
    line-height:1.5;
}

.toast-close{
    cursor:pointer;
    font-size:24px;
    color:#9b8168;
    transition:.2s;
}

.toast-close:hover{
    color:#6b5b4a;
}

@keyframes toastSlide{
    from{
        opacity:0;
        transform:translateX(40px);
    }
    to{
        opacity:1;
        transform:translateX(0);
    }
}

/* MOBILE */
@media(max-width:768px){

    .toast{
        top:15px;
        left:15px;
        right:15px;
        width:auto;
        max-width:none;

        padding:16px 18px;
        border-radius:20px;
    }

    .toast-title{
        font-size:15px;
    }

    .toast-message{
        font-size:13px;
    }

    .toast-close{
        font-size:20px;
    }
}
</style>

<div id="toast" class="toast"></div>

<script>

function closeToast(){
    document.getElementById("toast").style.display = "none";
}

function checkNotification(){

    fetch("check_customer_notification.php")
    .then(res => res.json())
    .then(data => {
        if(!data.id) return;
        const toast =
            document.getElementById("toast");

        let icon = "🚚";
        let title = "Order Update";

        if(data.type === "delivered"){
            icon = "✅";
            title = "Order Completed";
            toast.style.borderLeft =
                "6px solid #35b56a";
        }
        else{
            toast.style.borderLeft =
                "6px solid #c98b4b";
        }

        toast.innerHTML = `
            <div style="
                display:flex;
                align-items:center;
                gap:18px;
            ">

                <div style="
                    font-size:34px;
                    flex-shrink:0;
                ">
                    ${icon}
                </div>

                <div style="flex:1;">

                    <div class="toast-title">
                        ${title}
                    </div>

                    <div class="toast-message">
                        ${data.message}
                    </div>

                </div>

                <div
                    class="toast-close"
                    onclick="closeToast()">
                    ✕
                </div>

            </div>
        `;

        toast.style.display = "block";

        setTimeout(()=>{
            toast.style.display = "none";
        },8000);

        fetch(
            "mark_customer_notification.php",
            {
                method:"POST",
                headers:{
                    "Content-Type":
                    "application/x-www-form-urlencoded"
                },
                body:"id="+data.id
            }
        );

    })
    .catch(err => console.log(err));
}

checkNotification();
setInterval(checkNotification,5000);

</script>