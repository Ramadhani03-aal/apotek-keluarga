<?php

include "db.php";
if (!isset($_GET['id'])) {
    header("Location: purchase_orders_po.php");
    exit;

}

$id = $_GET['id'];
$query = mysqli_query($conn, "

    SELECT

        po.*,
        s.name AS supplier_name,
        s.email AS supplier_email,
        s.phone AS supplier_phone,
        s.address AS supplier_address

    FROM purchase_orders po

    LEFT JOIN suppliers s ON po.supplier_id = s.id

    WHERE po.id = '$id'

");
$data = mysqli_fetch_assoc($query);
if (!$data) {
    header("Location: purchase_orders_po.php");
    exit;

}

$items = mysqli_query($conn, "

    SELECT

        pod.quantity,
        pod.purchase_price,
        pod.subtotal,
        i.product_name,
        i.category

    FROM purchase_order_details pod

    LEFT JOIN inventory i ON pod.inventory_id = i.id

    WHERE pod.purchase_order_id = '$id'

    ORDER BY pod.id ASC

");
$wa_phone = '';
if (!empty($data['supplier_phone'])) {
    $wa_phone = preg_replace('/[^0-9]/', '', $data['supplier_phone']);
    if (substr($wa_phone, 0, 1) == '0') {
        $wa_phone = '62' . substr($wa_phone, 1);

    }

}

?>
<!DOCTYPE html>
<html>
<head>
    <title>PO Preview</title>
    <!-- ONLY CSS PART CHANGED BELOW -->
<style>
    @page {
        size: A4;
        margin: 12mm;

    }

    * {
        box-sizing: border-box;

    }

    body {
        margin: 0;
        font-family: 'Segoe UI', Arial, sans-serif;
        background: url('icon/Background.png') no-repeat center center fixed;
        background-size: cover;
        color: #4b3b2a;

    }

    body::before {
        content: "";
        position: fixed;
        inset: 0;
        background: rgba(255,255,255,0.25);
        z-index: -1;

    }

    /* ===== TOOLBAR (NOW MATCH WEBSITE) ===== */

    .toolbar {
        width: 210mm;
        margin: 22px auto;
        padding: 14px 18px;
        display: flex;
        justify-content: center;
        gap: 12px;
        gap: 10px;
        background: rgba(230,216,195,0.88);
        border-radius: 22px;
        box-shadow: 0 8px 18px rgba(75,59,42,0.10);

    }

    .btn {
        padding: 11px 18px;
        border: none;
        border-radius: 18px;
        text-decoration: none;
        font-family: 'Segoe UI';
        font-size: 14px;
        cursor: pointer;
        color: white;
        transition: 0.2s;

    }

    .btn:hover {
        transform: translateY(-2px);
        opacity: 0.92;

    }

    .btn-print { background:#7a5a3a; }

    .btn-email { background:#6b4f35; }

    .btn-wa { background:#25D366; }

    .btn-back { background:#777; }

    /* ===== PAPER ===== */

    .paper {
        width: 210mm;
        min-height: 297mm;
        background: rgba(255,255,255,0.96);
        margin: 0 auto 35px;
        padding: 16mm 18mm;
        border-radius: 24px;
        box-shadow: 0 12px 28px rgba(75,59,42,0.18);

    }

    /* ===== HEADER ===== */

    .header {
        display: grid;
        grid-template-columns: 90px 1fr 90px;
        align-items: center;
        text-align: center;
        margin-bottom: 18px;

    }

    .logo {
        width: 70px;
        margin: auto;

    }

    .clinic-name {
        font-size: 14px;
        font-weight: bold;
        color: #9b3f00;

    }

    .clinic-info {
        font-size: 12px;
        color: #9b3f00;
        line-height: 1.45;

    }

    .doc-title {
        text-align: center;
        font-size: 20px;
        font-weight: bold;
        margin: 26px 0 22px;
        text-transform: uppercase;

    }

    /* ===== INFO ===== */

    .info-section {
        display: grid;
        grid-template-columns: 1fr 190px;
        gap: 24px;
        margin-bottom: 20px;
        font-size: 15px;

    }

    .info-line {
        display: grid;
        grid-template-columns: 145px 12px 1fr;

    }

    .sp-line {
        display: grid;
        grid-template-columns: 60px 12px 1fr;

    }

    /* ===== TABLE ===== */

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        margin-top: 10px;

    }

    th, td {
        border: 1px solid #000;
        padding: 6px 8px;

    }

    th {
        text-align: center;
        background: #f7f7f7;

    }

    /* ===== SIGNATURE ===== */

    .signature {
        width: 260px;
        margin-left: auto;
        margin-top: 24px;
        font-size: 15px;

    }

    .signature-space {
        height: 90px;

    }

    /* ===== PRINT FIX ===== */

    @media print {
        body {
            background: white;

        }

        body::before {
            display: none;

        }

        .toolbar {
            display: none;

        }

        .paper {
            margin: 0;
            width: auto;
            min-height: auto;
            padding: 0;
            border-radius: 0;
            box-shadow: none;
            background: white;

        }

    }

        /* ===== DIRECT SIDEBAR - SAME STYLE AS PURCHASE ORDERS ===== */

        .topbar .menu {
            display: none !important;

        }

        .page-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 24px;
            padding: 30px 50px;

        }

        .sidebar {
            background: rgba(200,183,158,0.95);
            border-radius: 22px;
            padding: 20px 14px;
            min-height: 650px;
            position: sticky;
            top: 95px;
            align-self: start;

        }

        .sidebar-logo {
            text-align: center;
            margin-bottom: 24px;

        }

        .sidebar-logo img {
            width: 90px;

        }

        .main-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 13px 15px;
            margin-bottom: 8px;
            border-radius: 16px;
            text-decoration: none;
            color: #4b3b2a;
            font-size: 14px;
            font-weight: 600;
            transition: 0.25s ease;

        }

        .main-link img {
            width: 20px;
            transition: 0.25s ease;

        }

        .main-link:hover {
            background: rgba(255,255,255,0.35);
            transform: translateX(3px);

        }

        .main-link:hover img {
            filter: brightness(0.6);
            transform: scale(1.08);

        }

        .main-link.active {
            background: #7a5a3a;
            color: white;

        }

        .main-link.active img {
            filter: brightness(0) invert(1);

        }

        .submenu {
            margin: 4px 0 16px 34px;
            padding-left: 12px;
            border-left: 2px solid rgba(75,59,42,0.22);

        }

        .submenu-title {
            font-size: 12px;
            color: #6f5b47;
            margin: 8px 0 8px;
            font-weight: 700;

        }

        .sub-link {
            display: block;
            padding: 9px 12px;
            margin-bottom: 7px;
            border-radius: 999px;
            text-decoration: none;
            color: #4b3b2a;
            font-size: 13px;
            transition: 0.2s;

        }

        .sub-link:hover {
            background: rgba(255,255,255,0.38);

        }

        .sub-link.active {
            background: #7a5a3a;
            color: white;
            font-weight: 600;

        }

        .content {
            min-width: 0;

        }

        .content > .container {
            padding: 0 !important;

        }

        @media print {
            .sidebar,
            .topbar {
                display: none !important;

            }

            .page-layout {
                display: block !important;
                padding: 0 !important;

            }

        }

        @media (max-width: 1000px) {
            .page-layout {
                grid-template-columns: 1fr;
                padding: 20px;

            }

            .sidebar {
                position: static;
                min-height: auto;

            }

        }

        /* ===== ADMIN TOPBAR + PURCHASING SIDEBAR REVISION ===== */

        body {
            margin: 0 !important;
            font-family: 'Segoe UI', sans-serif !important;
            color: #4b3b2a !important;
            background: #f3ede4 !important;

        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background: rgba(255,255,255,0.25);
            z-index: -1;
            pointer-events: none;

        }

        /* TOPBAR - same direction as the uploaded Summary/Admin topbar */

        .topbar {
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            padding: 15px 30px !important;
            background: #c8b79e !important;
            height: auto !important;
            min-height: 86px !important;
            width: 100% !important;
            margin-left: 0 !important;
            box-sizing: border-box !important;
            position: relative !important;
            top: auto !important;
            left: auto !important;
            right: auto !important;
            z-index: 1000 !important;
            border-bottom: none !important;
            box-shadow: none !important;

        }

        .brand {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;

        }

        .brand img {
            width: 75px !important;
            height: auto !important;
            object-fit: contain !important;

        }

        .brand h2 {
            margin: 0 !important;
            font-size: 24px !important;
            font-weight: 700 !important;
            color: #4b3b2a !important;

        }

        .menu,
        .topbar .menu {
            display: flex !important;
            gap: 40px !important;
            align-items: center !important;

        }

        .menu-item,
        .topbar .menu-item {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            padding: 10px !important;
            min-width: 78px !important;
            min-height: 68px !important;
            border-radius: 20px !important;
            transition: 0.3s !important;
            text-decoration: none !important;
            color: #4b3b2a !important;
            font-size: 14px !important;
            gap: 5px !important;
            background: transparent !important;
            box-sizing: border-box !important;

        }

        .menu-item:hover,
        .topbar .menu-item:hover {
            background: #a89272 !important;

        }

        .menu-item.active,
        .topbar .menu-item.active {
            background: #b8a589 !important;
            border-radius: 25px !important;
            transform: scale(1.05) !important;

        }

        .menu-item img,
        .topbar .menu-item img {
            width: 24px !important;
            height: 24px !important;
            object-fit: contain !important;

        }

        .menu-item p,
        .topbar .menu-item p {
            margin: 0 !important;
            font-size: 14px !important;
            line-height: 1.2 !important;

        }

        /* LAYOUT */

        .page-layout {
            display: flex !important;
            align-items: stretch !important;
            min-height: calc(100vh - 86px) !important;
            padding: 0 !important;
            gap: 0 !important;
            margin: 0 !important;

        }

        /* SIDEBAR - Purchasing module only */

        .sidebar {
            width: 250px !important;
            background: #b8a589 !important;
            flex-shrink: 0 !important;
            padding: 25px 15px !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 16px !important;
            border-radius: 0 !important;
            min-height: calc(100vh - 86px) !important;
            height: auto !important;
            position: relative !important;
            top: auto !important;
            left: auto !important;
            bottom: auto !important;
            transform: none !important;
            box-shadow: none !important;
            overflow-y: auto !important;
            box-sizing: border-box !important;

        }

        .sidebar-logo,
        .sidebar-logo-po {
            display: none !important;

        }

        .sidebar-title {
            font-size: 18px !important;
            font-weight: 700 !important;
            margin: 0 10px 4px !important;
            color: #4b3b2a !important;

        }

        .side-pill,
        .main-link,
        .sub-link {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            padding: 14px 18px !important;
            border-radius: 18px !important;
            background: #d9cfc0 !important;
            color: #4b3b2a !important;
            text-decoration: none !important;
            font-size: 15px !important;
            font-weight: 500 !important;
            transition: 0.3s !important;
            margin: 0 10px !important;
            box-sizing: border-box !important;

        }

        .side-pill img,
        .main-link img {
            width: 20px !important;
            height: 20px !important;
            object-fit: contain !important;

        }

        .side-pill:hover,
        .main-link:hover,
        .sub-link:hover {
            background: #cbbba5 !important;
            transform: none !important;

        }

        .side-pill.active,
        .main-link.active,
        .sub-link.active {
            background: linear-gradient(to right, #5c3d24, #4b2f1b) !important;
            color: white !important;
            font-weight: 600 !important;

        }

        .side-pill.active img,
        .main-link.active img {
            filter: brightness(0) invert(1) !important;

        }

        .orders-submenu {
            display: flex !important;
            flex-direction: column !important;
            gap: 12px !important;
            margin: -4px 0 0 0 !important;
            padding: 0 !important;
            border-left: none !important;

        }

        .orders-submenu .side-pill {
            margin-left: 30px !important;
            margin-right: 10px !important;
            padding: 12px 15px !important;
            font-size: 14px !important;
            border-radius: 16px !important;

        }

        .content {
            flex: 1 !important;
            min-width: 0 !important;
            padding: 30px !important;
            background: url('icon/Background.png') no-repeat center center/cover !important;
            min-height: calc(100vh - 86px) !important;
            margin-left: 0 !important;
            box-sizing: border-box !important;

        }

        .content > .container {
            margin-left: 0 !important;
            padding-left: 0 !important;

        }

        @media print {
            .topbar,
            .sidebar {
                display: none !important;

            }

            .page-layout {
                display: block !important;

            }

            .content {
                padding: 0 !important;
                background: white !important;

            }

        }

        @media (max-width: 1000px) {
            .topbar {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 12px !important;

            }

            .menu,
            .topbar .menu {
                gap: 12px !important;
                flex-wrap: wrap !important;

            }

            .page-layout {
                flex-direction: column !important;

            }

            .sidebar {
                width: 100% !important;
                min-height: auto !important;

            }

            .content {
                min-height: auto !important;
                padding: 20px !important;

            }

        }

        /* ===== FINAL COMPACT PURCHASING SIDEBAR ===== */

        :root {
            --po-topbar-h: 86px;

            --po-sidebar-open: 250px;

            --po-sidebar-mini: 74px;

            --po-topbar-bg: #c8b79e;

            --po-sidebar-bg: #c8b79e;

            --po-text: #4b3b2a;

            --po-muted: #6f5b47;

            --po-brown: #8a623b;

            --po-brown-dark: #6f4d2a;

            --po-soft: rgba(255,255,255,0.42);

        }

        body {
            margin: 0 !important;
            padding-top: var(--po-topbar-h) !important;
            font-family: 'Segoe UI', Arial, sans-serif !important;
            color: var(--po-text) !important;
            background: url('icon/Background.png') no-repeat center center fixed !important;
            background-size: cover !important;

        }

        body::before {
            content: "" !important;
            position: fixed !important;
            inset: 0 !important;
            background: rgba(245,239,230,0.58) !important;
            z-index: -1 !important;
            pointer-events: none !important;

        }

        /* TOPBAR */

        .topbar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            height: var(--po-topbar-h) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            padding: 12px 28px !important;
            background: var(--po-topbar-bg) !important;
            border-bottom: 1px solid rgba(75,59,42,0.13) !important;
            z-index: 1200 !important;
            box-shadow: none !important;

        }

        .brand {
            display: flex !important;
            align-items: center !important;
            gap: 14px !important;

        }

        .brand img {
            width: 60px !important;
            height: 60px !important;
            object-fit: contain !important;

        }

        .brand h2 {
            margin: 0 !important;
            font-size: 25px !important;
            font-weight: 700 !important;
            color: var(--po-text) !important;
            white-space: nowrap !important;

        }

        .menu {
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
            justify-content: flex-end !important;

        }

        .menu-item {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            min-width: 72px !important;
            padding: 8px 10px !important;
            border-radius: 15px !important;
            color: var(--po-text) !important;
            text-decoration: none !important;
            font-weight: 500 !important;
            background: transparent !important;
            transition: .2s ease !important;

        }

        .menu-item img {
            width: 21px !important;
            height: 21px !important;
            object-fit: contain !important;

        }

        .menu-item p,
        .menu-item span {
            margin: 0 !important;
            font-size: 12px !important;
            line-height: 1.1 !important;
            font-weight: 500 !important;

        }

        .menu-item:hover,
        .menu-item.active {
            background: rgba(255,255,255,0.38) !important;
            transform: none !important;

        }

        /* LAYOUT */

        .page-layout {
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;

        }

        .content {
            margin-left: var(--po-sidebar-open) !important;
            padding: 26px 30px 34px !important;
            min-height: calc(100vh - var(--po-topbar-h)) !important;
            transition: margin-left .25s ease !important;
            min-width: 0 !important;

        }

        body.sidebar-mini .content {
            margin-left: var(--po-sidebar-mini) !important;

        }

        .content > .container {
            padding: 0 !important;

        }

        /* SIDEBAR */

        .sidebar {
            position: fixed !important;
            top: var(--po-topbar-h) !important;
            left: 0 !important;
            bottom: 0 !important;
            width: var(--po-sidebar-open) !important;
            background: var(--po-sidebar-bg) !important;
            padding: 22px 16px 24px !important;
            border-right: 1px solid rgba(75,59,42,0.12) !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            z-index: 1100 !important;
            transition: width .25s ease, padding .25s ease !important;
            box-shadow: none !important;

        }

        .sidebar-header {
            display: flex !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
            gap: 12px !important;
            margin-bottom: 24px !important;

        }

        .sidebar-title {
            margin: 0 !important;
            font-size: 19px !important;
            line-height: 1.22 !important;
            font-weight: 700 !important;
            color: var(--po-text) !important;

        }

        .sidebar-toggle {
            flex: 0 0 auto !important;
            width: 42px !important;
            height: 42px !important;
            border: none !important;
            border-radius: 13px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: var(--po-brown) !important;
            cursor: pointer !important;
            padding: 0 !important;
            transition: .2s ease !important;

        }

        .sidebar-toggle:hover {
            background: var(--po-brown-dark) !important;

        }

        .sidebar-toggle img {
            width: 21px !important;
            height: 21px !important;
            object-fit: contain !important;
            filter: brightness(0) invert(1) !important;

        }

        .side-pill {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            width: 100% !important;
            padding: 12px 14px !important;
            margin: 0 0 10px !important;
            border-radius: 15px !important;
            text-decoration: none !important;
            color: var(--po-text) !important;
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            line-height: 1.2 !important;
            transition: .18s ease !important;

        }

        .side-pill img {
            display: none !important;
            width: 22px !important;
            height: 22px !important;
            object-fit: contain !important;

        }

        .side-pill:hover {
            background: rgba(255,255,255,0.28) !important;
            transform: none !important;

        }

        .side-pill.main-active,
        .side-pill.active-main {
            background: var(--po-brown) !important;
            color: #fff !important;
            font-weight: 700 !important;

        }

        .orders-submenu {
            display: none !important;
            margin: 2px 0 18px 10px !important;
            padding-left: 14px !important;
            border-left: 1px solid rgba(75,59,42,0.20) !important;

        }

        .sidebar.orders-open .orders-submenu {
            display: block !important;

        }

        .orders-submenu .side-pill {
            padding: 9px 12px !important;
            margin-bottom: 6px !important;
            border-radius: 12px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            color: var(--po-text) !important;
            background: transparent !important;

        }

        .orders-submenu .side-pill.active {
            background: rgba(255,255,255,0.55) !important;
            color: var(--po-text) !important;
            font-weight: 600 !important;

        }

        .mini-nav {
            display: none !important;

        }

        /* MINI SIDEBAR */

        body.sidebar-mini .sidebar {
            width: var(--po-sidebar-mini) !important;
            padding: 18px 10px !important;

        }

        body.sidebar-mini .sidebar-header {
            justify-content: center !important;
            margin-bottom: 16px !important;

        }

        body.sidebar-mini .sidebar-title,
        body.sidebar-mini .open-nav,
        body.sidebar-mini .orders-submenu {
            display: none !important;

        }

        body.sidebar-mini .sidebar-toggle {
            width: 44px !important;
            height: 44px !important;
            border-radius: 13px !important;

        }

        body.sidebar-mini .mini-nav {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            gap: 12px !important;
            margin-top: 6px !important;

        }

        body.sidebar-mini .mini-link {
            width: 46px !important;
            height: 46px !important;
            border-radius: 14px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: transparent !important;
            text-decoration: none !important;
            transition: .18s ease !important;

        }

        body.sidebar-mini .mini-link:hover,
        body.sidebar-mini .mini-link.active {
            background: rgba(255,255,255,0.45) !important;

        }

        body.sidebar-mini .mini-link img {
            width: 24px !important;
            height: 24px !important;
            object-fit: contain !important;
            display: block !important;

        }

        @media print {
            .topbar, .sidebar { display: none !important; }

            body { padding-top: 0 !important; }

            .content { margin-left: 0 !important; padding: 0 !important; }

        }

        @media (max-width: 900px) {
            .brand h2 { font-size: 20px !important; white-space: normal !important; }

            .brand img { width: 52px !important; height: 52px !important; }

            .menu { gap: 6px !important; }

            .menu-item { min-width: 58px !important; padding: 7px 5px !important; }

            .menu-item p { font-size: 11px !important; }

            .content { padding: 20px 16px 28px !important; }

        }

</style>
</head>
<body>
<?php

$currentPage = basename($_SERVER['PHP_SELF']);
$currentFilter = $_GET['filter'] ?? 'all';
$orderPages = [

    'purchase_orders_po.php',
    'create_po.php',
    'edit_po.php',
    'view_po.php',
    'add_po_items.php',
    'ship_po.php',
    'receive_po.php',
    'qc_po.php',
    'preview_po.php'

];
$supplierPages = [

    'suppliers_po.php',
    'add_supplier_po.php',
    'edit_supplier_po.php'

];
$paymentPages = [

    'payment_po.php'

];
function directSidebarActive($pages, $currentPage) {
    if (is_array($pages)) {
        return in_array($currentPage, $pages) ? 'active' : '';

    }

    return $currentPage === $pages ? 'active' : '';

}

$ordersOpen = in_array($currentPage, $orderPages);

?>
<div class="topbar">
    <div class="brand">
        <img src="icon/logo.png" alt="Apotek Keluarga Logo">
        <h2>Apotek Keluarga - Admin</h2>
    </div>
    <div class="menu">
        <a href="dashboard.php" class="menu-item">
            <img src="icon/Dashboard.png" alt="Dashboard">
            <p>Dashboard</p>
        </a>
        <a href="inventory.php" class="menu-item">
            <img src="icon/file.png" alt="Inventory">
            <p>Inventory</p>
        </a>
        <a href="sales.php" class="menu-item">
            <img src="icon/cart.png" alt="Sales">
            <p>Sales</p>
        </a>
        <a href="dashboard_po.php" class="menu-item active">
            <img src="icon/purchase.png" alt="Purchase">
            <p>Purchase</p>
        </a>
        <a href="profile.php" class="menu-item">
            <img src="icon/profile.png" alt="Profile">
            <p>Profile</p>
        </a>
    </div>
</div>
<div class="page-layout">
    <aside class="sidebar <?= $ordersOpen ? 'orders-open' : ''; ?>" id="purchaseSidebar">
        <div class="sidebar-header">
            <a href="dashboard_po.php" class="sidebar-title sidebar-title-link">
    Purchasing<br>Management

</a>
            <button type="button" class="sidebar-toggle" onclick="togglePurchaseSidebar()" aria-label="Toggle sidebar">
                <img src="icon/sidebar.png" alt="Toggle sidebar">
            </button>
        </div>
        <nav class="open-nav">
            <a href="purchase_orders_po.php?filter=all" class="side-pill <?= $ordersOpen ? 'main-active' : ''; ?>">
                <span>Orders</span>
            </a>
            <div class="orders-submenu">
                <a href="purchase_orders_po.php?filter=all" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'all') ? 'active' : ''; ?>">All Orders</a>
                <a href="purchase_orders_po.php?filter=open" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'open') ? 'active' : ''; ?>">Open</a>
                <a href="purchase_orders_po.php?filter=released" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'released') ? 'active' : ''; ?>">Released</a>
                <a href="purchase_orders_po.php?filter=progress" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'progress') ? 'active' : ''; ?>">In Progress</a>
                <a href="purchase_orders_po.php?filter=completed" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'completed') ? 'active' : ''; ?>">Completed</a>
            </div>
            <a href="payment_po.php" class="side-pill <?= directSidebarActive($paymentPages, $currentPage); ?>">
                <span>Payment</span>
            </a>
            <a href="suppliers_po.php" class="side-pill <?= directSidebarActive($supplierPages, $currentPage); ?>">
                <span>Suppliers</span>
            </a>
            <a href="inventory_po.php" class="side-pill <?= directSidebarActive('inventory_po.php', $currentPage); ?>">
                <span>Summary</span>
            </a>
        </nav>
        <nav class="mini-nav">
            <a href="purchase_orders_po.php?filter=all" class="mini-link <?= $ordersOpen ? 'active' : ''; ?>" title="Orders">
                <img src="icon/clipboard.png" alt="Orders">
            </a>
            <a href="payment_po.php" class="mini-link <?= directSidebarActive($paymentPages, $currentPage); ?>" title="Payment">
                <img src="icon/payment.png" alt="Payment">
            </a>
            <a href="suppliers_po.php" class="mini-link <?= directSidebarActive($supplierPages, $currentPage); ?>" title="Suppliers">
                <img src="icon/supplier.png" alt="Suppliers">
            </a>
            <a href="inventory_po.php" class="mini-link <?= directSidebarActive('inventory_po.php', $currentPage); ?>" title="Summary">
                <img src="icon/summary.png" alt="Summary">
            </a>
        </nav>
    </aside>
    <div class="content">
<div class="toolbar">
    <button onclick="window.print()" class="btn btn-print">Print / Save PDF</button>
    <?php if (!empty($data['supplier_email'])) { ?>
        <a class="btn btn-email"

           href="mailto:<?= htmlspecialchars($data['supplier_email']); ?>?subject=Purchase Order <?= urlencode($data['reference_no'] ?? ('#'.$data['id'])); ?>&body=Dear Supplier,%0D%0A%0D%0APlease review our Purchase Order <?= urlencode($data['reference_no'] ?? ('#'.$data['id'])); ?>.%0D%0A%0D%0AThank you.">
            Send via Email

        </a>
    <?php } ?>
    <?php if (!empty($wa_phone)) { ?>
        <a class="btn btn-wa"

           target="_blank"

           href="https://wa.me/<?= $wa_phone; ?>?text=Hello,%20we%20would%20like%20to%20send%20Purchase%20Order%20<?= urlencode($data['reference_no'] ?? ('#'.$data['id'])); ?>.%20Please%20review%20the%20order.">
            Send via WhatsApp

        </a>
    <?php } ?>
    <a href="view_po.php?id=<?= $data['id']; ?>" class="btn btn-back">Back</a>
</div>
<div class="paper">
    <div class="header">
        <div>
            <img src="icon/logo2.png" class="logo">
        </div>
        <div>
            <div class="clinic-name">APOTEK KELUARGA</div>
            <div class="clinic-info">
                Jl. Danau Matano no.2, Sorowako, Kec. Nuha (Telp. 085346808006)<br>
                No. SIA : 301025000341250002<br>
                SIPA : 500.16.7.2/782/DPMPTSP-LT/X/2025<br>
                APJ : apt. NURUL MUJAHIDA MUNIR, S.Farm.

            </div>
        </div>
        <div></div>
    </div>
    <div class="doc-title">SURAT PESANAN OBAT REGULER</div>
    <div class="info-section">
        <div>
            <div>Mengajukan Pesanan Obat kepada :</div>
            <div class="info-line">
                <span>Nama PBF</span>
                <span>:</span>
                <span><?= htmlspecialchars($data['supplier_name'] ?? '-'); ?></span>
            </div>
            <div class="info-line">
                <span>Alamat</span>
                <span>:</span>
                <span><?= htmlspecialchars($data['supplier_address'] ?? '-'); ?></span>
            </div>
            <div class="info-line">
                <span>Telp.</span>
                <span>:</span>
                <span><?= htmlspecialchars($data['supplier_phone'] ?? '-'); ?></span>
            </div>
            <div>Jenis Obat yang dipesan adalah :</div>
        </div>
        <div>
            <div class="sp-line">
                <span>No. SP</span>
                <span>:</span>
                <span><?= htmlspecialchars($data['reference_no'] ?? '-'); ?></span>
            </div>
        </div>
    </div>
    <table>
        <tr>
            <th class="col-no">No.</th>
            <th>Nama Obat</th>
            <th class="col-form">Bentuk<br>Sediaan</th>
            <th class="col-qty">Jumlah<br>Pesan</th>
            <th class="col-unit">Satuan</th>
        </tr>
        <?php

        $no = 1;
        while($row = mysqli_fetch_assoc($items)) {
        ?>
            <tr>
                <td class="col-no"><?= $no++; ?></td>
                <td class="col-name"><?= htmlspecialchars(strtoupper($row['product_name'] ?? '-')); ?></td>
                <td class="col-form"><?= htmlspecialchars($row['category'] ?? '-'); ?></td>
                <td class="col-qty"><?= (int)$row['quantity']; ?></td>
                <td class="col-unit">PCS</td>
            </tr>
        <?php } ?>
    </table>
    <div class="signature">
        <div>Sorowako, <?= date('d-m-Y'); ?></div>
        <div>Apoteker Penanggung Jawab</div>
        <div class="signature-space"></div>
        <div>apt. Nurul Mujahida Munir, S.Farm.</div>
    </div>
</div>
    </div>
</div>
<script>
(function () {
    try {
        if (localStorage.getItem('poSidebarMini') === '1') {
            document.body.classList.add('sidebar-mini');

        }

    } catch (e) {}

})();
function togglePurchaseSidebar() {
    const mini = document.body.classList.toggle('sidebar-mini');
    try {
        localStorage.setItem('poSidebarMini', mini ? '1' : '0');

    } catch (e) {}

}

</script>
</body>
</html>