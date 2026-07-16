<?php

include "db.php";
/* CHECK ID */

if (!isset($_GET['id'])) {
    header("Location: purchase_orders_po.php");
    exit;
}

$id = $_GET['id'];
/* GET SUPPLIERS */

$suppliers = mysqli_query($conn, "SELECT id, name FROM suppliers ORDER BY name ASC");
/* GET CURRENT PO DATA */

$query = mysqli_query($conn, "

    SELECT *

    FROM purchase_orders

    WHERE id = '$id'

");
$data = mysqli_fetch_assoc($query);
if ($data['po_status'] == 'closed') {
    header("Location: purchase_orders_po.php");
    exit;
}

if (!$data) {
    header("Location: purchase_orders_po.php");
    exit;
}

/* UPDATE LOGIC */

if (isset($_POST['update'])) {
    $supplier_id = $_POST['supplier_id'];
    $order_date = $_POST['order_date'];
    $expected_arrival_date = !empty($_POST['expected_arrival_date']) ? $_POST['expected_arrival_date'] : NULL;
    $shipment_type = $_POST['shipment_type'];
    $reference_no = $_POST['reference_no'];
    $notes = $_POST['notes'];
    $budget_estimate = !empty($_POST['budget_estimate']) ? $_POST['budget_estimate'] : NULL;
    $expected_arrival_sql = $expected_arrival_date ? "'$expected_arrival_date'" : "NULL";
    $budget_estimate_sql = ($budget_estimate !== NULL && $budget_estimate !== '') ? "'$budget_estimate'" : "NULL";
    mysqli_query($conn, "

        UPDATE purchase_orders

        SET

            supplier_id = '$supplier_id',

            order_date = '$order_date',

            expected_arrival_date = $expected_arrival_sql,

            shipment_type = '$shipment_type',

            reference_no = '$reference_no',

            notes = '$notes',

            budget_estimate = $budget_estimate_sql

        WHERE id = '$id'

    ");
    header("Location: purchase_orders_po.php?updated=1");
    exit;
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Purchase Order</title>
    <style>
* {
            box-sizing: border-box;
        }

        body {
            margin:0;
            font-family:'Segoe UI';
            background: url('icon/Background.png') no-repeat center center fixed;
            background-size: cover;
            color:#4b3b2a;
        }

        body::before {
            content:"";
            position:fixed;
            inset:0;
            background:rgba(255,255,255,0.25);
            z-index:-1;
        }

        .topbar {
            display:flex;
            justify-content:space-between;
            align-items:center;
            padding:6px 30px;
            height:70px;
            background:rgba(200,183,158,0.9);
        }

        .brand img {
            width:80px;
        }

        .menu {
            display:flex;
            align-items:center;
            gap:30px;
        }

        .menu-item {
            display:flex;
            align-items:center;
            gap:6px;
            text-decoration:none;
            color:#4b3b2a;
            font-size:13px;
            padding:8px 10px;
            border-radius:10px;
            transition:all 0.25s ease;
        }

        .menu-item img {
            width:18px;
            transition:0.25s ease;
        }

        .menu-item:hover {
            background:rgba(75, 59, 42, 0.15);
            transform:translateY(-2px);
        }

        .menu-item:hover img {
            filter:brightness(0.6);
            transform:scale(1.1);
        }

        .menu-item:hover span {
            color:#2f2418;
            font-weight:500;
        }

        .profile img {
            width:28px;
        }

        .container {
            padding:30px 50px;
        }

        .page-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:20px;
        }

        .page-header h2 {
            margin:0;
            font-size:22px;
        }

        .main-box {
            background:rgba(230,216,195,0.88);
            border-radius:24px;
            padding:28px;
        }

        .section-title {
            margin-bottom:18px;
            padding-bottom:12px;
            border-bottom:1px solid rgba(75,59,42,0.12);
        }

        .section-title h3 {
            margin:0;
            font-size:20px;
        }

        .section-title p {
            margin:6px 0 0;
            font-size:13px;
            color:#6f5b47;
        }

        .content-grid {
            display:grid;
            grid-template-columns:2fr 1fr;
            gap:24px;
        }

        .left-side,

        .right-side {
            display:flex;
            flex-direction:column;
            gap:20px;
        }

        .card {
            background:rgba(255,255,255,0.35);
            border-radius:18px;
            padding:22px;
        }

        .card h4 {
            margin:0 0 16px;
            font-size:18px;
        }

        .form-grid {
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:16px 20px;
        }

        .form-group {
            display:flex;
            flex-direction:column;
        }

        .form-group.full {
            grid-column:1 / -1;
        }

        .form-group label {
            margin-bottom:6px;
            font-size:14px;
            font-weight:600;
        }

        .form-group input,

        .form-group select,

        .form-group textarea {
            width:100%;
            padding:10px 12px;
            border-radius:12px;
            border:1px solid rgba(75,59,42,0.15);
            background:rgba(255,255,255,0.55);
            font-family:'Segoe UI';
            color:#4b3b2a;
            font-size:14px;
            outline:none;
        }

        .form-group textarea {
            min-height:100px;
            resize:vertical;
        }

        .form-group input:focus,

        .form-group select:focus,

        .form-group textarea:focus {
            border-color:#9b7650;
            box-shadow:0 0 0 3px rgba(155,118,80,0.12);
        }

        .helper-text {
            margin-top:6px;
            font-size:12px;
            color:#75614d;
        }

        .status-list {
            display:flex;
            flex-direction:column;
            gap:12px;
        }

        .status-row {
            display:flex;
            justify-content:space-between;
            align-items:center;
            background:rgba(255,255,255,0.35);
            padding:12px 14px;
            border-radius:12px;
            font-size:14px;
        }

        .badge {
            padding:6px 10px;
            border-radius:999px;
            font-size:12px;
            font-weight:600;
        }

        .badge-open {
            background:#f8e7b8;
            color:#946200;
        }

        .badge-released {
            background:#dcecff;
            color:#2964a3;
        }

        .badge-closed {
            background:#d7f0dc;
            color:#2d7a3e;
        }

        .badge-cancelled {
            background:#f3d5d5;
            color:#a94442;
        }

        .badge-hold {
            background:#e5e5e5;
            color:#555;
        }

        .badge-ship {
            background:#e7e7e7;
            color:#555;
        }

        .badge-receive {
            background:#dcecff;
            color:#2964a3;
        }

        .badge-qc {
            background:#e9defd;
            color:#6744a3;
        }

        .actions {
            display:flex;
            justify-content:space-between;
            margin-top:24px;
        }

        .btn {
            padding:11px 18px;
            border:none;
            border-radius:18px;
            text-decoration:none;
            font-size:14px;
            cursor:pointer;
            transition:0.2s;
            display:inline-block;
        }

        .btn-save {
            background:#7a5a3a;
            color:white;
        }

        .btn-save:hover {
            background:#65472b;
        }

        .btn-cancel {
            background:#d8d0c5;
            color:#3f3125;
        }

        .btn-cancel:hover {
            background:#cfc4b6;
        }

        @media (max-width: 1000px) {
            .content-grid {
                grid-template-columns:1fr;
            }

            .form-grid {
                grid-template-columns:1fr;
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


        /* ===== MOBILE LAYOUT ONLY ===== */
        .mobile-top-toggle,
        .mobile-bottom-nav,
        .mobile-overlay,
        .mobile-close-toggle {
            display: none !important;
        }

        @media screen and (max-width:900px) {
            html,
            body {
                width: 100%;
                overflow-x: hidden !important;
            }

            body {
                padding-top: 86px !important;
                padding-bottom: 88px !important;
            }

            .topbar {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                height: 86px !important;
                min-height: 86px !important;
                padding: 14px 18px !important;
                display: flex !important;
                flex-direction: row !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 12px !important;
                z-index: 1200 !important;
                box-shadow: 0 4px 18px rgba(75,59,42,0.08) !important;
            }

            .topbar .menu,
            .menu {
                display: none !important;
            }

            .brand {
                flex: 1 1 auto !important;
                min-width: 0 !important;
                justify-content: flex-start !important;
                gap: 10px !important;
            }

            .brand img {
                width: 50px !important;
                height: auto !important;
            }

            .brand h2 {
                font-size: 14px !important;
                white-space: normal !important;
                line-height: 1.15 !important;
            }

            .mobile-top-toggle {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                width: 44px !important;
                height: 44px !important;
                border: none !important;
                border-radius: 12px !important;
                background: transparent !important;
                padding: 0 !important;
                margin: 0 !important;
                cursor: pointer !important;
                flex: 0 0 auto !important;
            }

            .mobile-top-toggle img {
                width: 28px !important;
                height: 28px !important;
                object-fit: contain !important;
            }

            .page-layout {
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
                min-height: auto !important;
            }

            .content {
                margin-left: 0 !important;
                padding: 16px 14px 20px !important;
                min-height: auto !important;
            }

            .content > .container {
                padding: 0 !important;
            }

            .mobile-overlay {
                position: fixed !important;
                inset: 86px 0 88px 0 !important;
                background: rgba(0,0,0,0.28) !important;
                z-index: 1098 !important;
            }

            body.mobile-sidebar-open .mobile-overlay {
                display: block !important;
            }

            .sidebar {
                position: fixed !important;
                top: 86px !important;
                left: 0 !important;
                bottom: 88px !important;
                width: min(82vw, 335px) !important;
                min-height: auto !important;
                height: auto !important;
                padding: 18px 16px 24px !important;
                background: var(--po-sidebar-bg) !important;
                overflow-y: auto !important;
                overflow-x: hidden !important;
                z-index: 1099 !important;
                transform: translateX(-105%) !important;
                transition: transform .25s ease !important;
                box-shadow: 8px 0 24px rgba(75,59,42,0.14) !important;
                border-right: 1px solid rgba(75,59,42,0.10) !important;
            }

            body.mobile-sidebar-open .sidebar {
                transform: translateX(0) !important;
            }

            .sidebar-header {
                display: flex !important;
                align-items: flex-start !important;
                justify-content: space-between !important;
                gap: 14px !important;
                margin-bottom: 20px !important;
            }

            .sidebar-title,
            .sidebar-title-link {
                display: block !important;
                font-size: 18px !important;
                line-height: 1.25 !important;
                margin-top: 22px !important;
            }

            .sidebar-toggle {
                display: none !important;
            }

            .mobile-close-toggle {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                width: 36px !important;
                height: 36px !important;
                border: none !important;
                background: transparent !important;
                color: var(--po-brown) !important;
                font-size: 34px !important;
                line-height: 1 !important;
                padding: 0 !important;
                cursor: pointer !important;
                flex: 0 0 auto !important;
            }

            .open-nav,
            body.sidebar-mini .open-nav {
                display: block !important;
            }

            .mini-nav {
                display: none !important;
            }

            .orders-submenu,
            .sidebar.orders-open .orders-submenu,
            body.sidebar-mini .orders-submenu {
                display: block !important;
                margin: 2px 0 18px 16px !important;
                padding-left: 18px !important;
                border-left: 2px solid rgba(138,98,59,0.30) !important;
            }

            .side-pill {
                display: flex !important;
                align-items: center !important;
                gap: 12px !important;
                padding: 16px 18px !important;
                margin: 0 0 14px !important;
                border-radius: 18px !important;
                font-size: 16px !important;
                font-weight: 600 !important;
            }

            .side-pill img {
                display: block !important;
                width: 21px !important;
                height: 21px !important;
                object-fit: contain !important;
                flex: 0 0 auto !important;
            }

            .orders-submenu .side-pill {
                background: transparent !important;
                border-radius: 15px !important;
                padding: 12px 14px !important;
                margin-bottom: 8px !important;
                font-size: 15px !important;
                font-weight: 600 !important;
            }

            .orders-submenu .side-pill.active {
                background: rgba(255,255,255,0.72) !important;
                color: var(--po-text) !important;
            }

            .page-header {
                margin-bottom: 14px !important;
            }

            .page-header h2 {
                font-size: 22px !important;
            }

            .main-box {
                padding: 0 !important;
                background: transparent !important;
                border-radius: 0 !important;
            }

            .section-title {
                border-bottom: none !important;
                padding-bottom: 0 !important;
                margin-bottom: 14px !important;
            }

            .section-title h3 {
                display: none !important;
            }

            .section-title p {
                font-size: 12px !important;
                line-height: 1.35 !important;
                margin: 0 !important;
            }

            .content-grid {
                display: block !important;
            }

            .left-side,
            .right-side {
                display: block !important;
            }

            .card {
                background: transparent !important;
                padding: 0 !important;
                border-radius: 0 !important;
            }

            .card h4 {
                display: none !important;
            }

            .form-grid {
                display: block !important;
            }

            .form-group {
                margin-bottom: 13px !important;
            }

            .form-group label {
                font-size: 13px !important;
                margin-bottom: 6px !important;
            }

            .form-group input,
            .form-group select,
            .form-group textarea {
                min-height: 38px !important;
                border-radius: 10px !important;
                font-size: 12px !important;
                padding: 9px 11px !important;
            }

            .form-group textarea {
                min-height: 62px !important;
            }

            .helper-text {
                font-size: 10px !important;
                line-height: 1.3 !important;
            }

            .right-side {
                margin-top: 16px !important;
            }

            .right-side .card {
                background: rgba(230,216,195,0.88) !important;
                padding: 14px !important;
                border-radius: 18px !important;
            }

            .right-side .card h4 {
                display: block !important;
                font-size: 15px !important;
                margin-bottom: 12px !important;
            }

            .status-list {
                gap: 8px !important;
            }

            .status-row {
                padding: 10px 12px !important;
                font-size: 12px !important;
            }

            .actions {
                margin-top: 16px !important;
                gap: 10px !important;
            }

            .actions .btn {
                flex: 1 !important;
                text-align: center !important;
                border-radius: 14px !important;
                font-size: 13px !important;
                padding: 11px 12px !important;
            }

            .mobile-bottom-nav {
                display: grid !important;
                grid-template-columns: repeat(6, 1fr) !important;
                align-items: center !important;
                gap: 2px !important;
                position: fixed !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                height: 88px !important;
                padding: 8px 6px 12px !important;
                background: var(--po-topbar-bg) !important;
                box-shadow: 0 -4px 18px rgba(75,59,42,0.08) !important;
                z-index: 1200 !important;
            }

            .mobile-bottom-item {
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 5px !important;
                min-height: 58px !important;
                text-decoration: none !important;
                color: var(--po-text) !important;
                border-radius: 16px !important;
                padding: 6px 2px !important;
                font-size: 10px !important;
                font-weight: 500 !important;
                background: transparent !important;
            }

            .mobile-bottom-item img {
                width: 22px !important;
                height: 22px !important;
                object-fit: contain !important;
            }

            .mobile-bottom-item.active {
                background: #a57b48 !important;
                color: #ffffff !important;
            }

            .mobile-bottom-item.active img {
                filter: brightness(0) invert(1) !important;
            }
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
    <button type="button" class="mobile-top-toggle" onclick="openMobileSidebar()" aria-label="Open sidebar">
        <img src="icon/sidebar.png" alt="Menu">
    </button>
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
        <a href="order_mgt.php" class="menu-item">
            <img src="icon/Delivery.png" alt="Delivery">
            <p>Delivery</p>
        </a>
        <a href="profile.php" class="menu-item">
            <img src="icon/profile.png" alt="Profile">
            <p>Profile</p>
        </a>
    </div>
</div>

<div class="mobile-overlay" onclick="closeMobileSidebar()"></div>

<div class="page-layout">
    <aside class="sidebar <?= $ordersOpen ? 'orders-open' : ''; ?>" id="purchaseSidebar">
        <div class="sidebar-header">
            <a href="dashboard_po.php" class="sidebar-title sidebar-title-link">

    Purchasing<br>Management

</a>
            <button type="button" class="mobile-close-toggle" onclick="closeMobileSidebar()" aria-label="Close sidebar">&times;</button>
            <button type="button" class="sidebar-toggle" onclick="togglePurchaseSidebar()" aria-label="Toggle sidebar">
                <img src="icon/sidebar.png" alt="Toggle sidebar">
            </button>
        </div>
        <nav class="open-nav">
            <a href="purchase_orders_po.php?filter=all" class="side-pill <?= $ordersOpen ? 'main-active' : ''; ?>">
                <img src="icon/clipboard.png" alt="Orders">
                <span>Orders</span>
            </a>
            <div class="orders-submenu">
                <a href="purchase_orders_po.php?filter=all" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'all') ? 'active' : ''; ?>">All Orders</a>
                <a href="purchase_orders_po.php?filter=open" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'open') ? 'active' : ''; ?>">Open</a>
                <a href="purchase_orders_po.php?filter=released" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'released') ? 'active' : ''; ?>">Released</a>
                <a href="purchase_orders_po.php?filter=progress" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'progress') ? 'active' : ''; ?>">In Progress</a>
                <a href="purchase_orders_po.php?filter=completed" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'completed') ? 'active' : ''; ?>">Completed</a>
            </div>
            <a href="suppliers_po.php" class="side-pill <?= directSidebarActive($supplierPages, $currentPage); ?>">
                <span>Suppliers</span>
            </a>
            <a href="inventory_po.php" class="side-pill <?= directSidebarActive('inventory_po.php', $currentPage); ?>">
                <img src="icon/summary.png" alt="Summary">
                <span>Summary</span>
            </a>
        </nav>
        <nav class="mini-nav">
            <a href="purchase_orders_po.php?filter=all" class="mini-link <?= $ordersOpen ? 'active' : ''; ?>" title="Orders">
                <img src="icon/purchase.png" alt="Orders">
            </a>
            <a href="payment_po.php" class="mini-link <?= directSidebarActive($paymentPages, $currentPage); ?>" title="Payment">
                <img src="icon/payment.png" alt="Payment">
            </a>
            <a href="suppliers_po.php" class="mini-link <?= directSidebarActive($supplierPages, $currentPage); ?>" title="Suppliers">
                <img src="icon/supplier.png" alt="Suppliers">
            </a>
            <a href="inventory_po.php" class="mini-link <?= directSidebarActive('inventory_po.php', $currentPage); ?>" title="Summary">
                <img src="icon/box.png" alt="Summary">
            </a>
        </nav>
    </aside>
    <div class="content">
<div class="container">
    <div class="page-header">
        <h2>Edit Purchase Order</h2>
    </div>
    <form method="POST" class="main-box">
        <div class="section-title">
            <h3>Edit Purchase Order #<?= $data['id']; ?></h3>
            <p>Update purchase order header information. Process statuses are shown for reference and should be changed by workflow actions later.</p>
        </div>
        <div class="content-grid">
            <div class="left-side">
                <div class="card">
                    <h4>PO Header Information</h4>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Supplier *</label>
                            <select name="supplier_id" required>
                                <option value="">-- Choose Supplier --</option>
                                <?php while($supplier = mysqli_fetch_assoc($suppliers)) { ?>
                                    <option value="<?= $supplier['id']; ?>"

                                        <?= ($supplier['id'] == $data['supplier_id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($supplier['name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Order Date *</label>
                            <input type="date" name="order_date"

                                value="<?= !empty($data['order_date']) ? date('Y-m-d', strtotime($data['order_date'])) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Expected Arrival Date</label>
                            <input type="date" name="expected_arrival_date"

                                value="<?= !empty($data['expected_arrival_date']) ? date('Y-m-d', strtotime($data['expected_arrival_date'])) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Shipment Type *</label>
                            <select name="shipment_type" required>
                                <option value="">-- Choose Shipment Type --</option>
                                <option value="Regular Delivery" <?= ($data['shipment_type'] == 'Regular Delivery') ? 'selected' : ''; ?>>Regular Delivery</option>
                                <option value="Express Delivery" <?= ($data['shipment_type'] == 'Express Delivery') ? 'selected' : ''; ?>>Express Delivery</option>
                                <option value="Pickup" <?= ($data['shipment_type'] == 'Pickup') ? 'selected' : ''; ?>>Pickup</option>
                                <option value="Cold Chain" <?= ($data['shipment_type'] == 'Cold Chain') ? 'selected' : ''; ?>>Cold Chain</option>
                            </select>
                        </div>
                        <div class="form-group full">
                            <label>Reference / Supplier PO No.</label>
                            <input type="text" name="reference_no"

                                value="<?= htmlspecialchars($data['reference_no'] ?? ''); ?>"

                                placeholder="Enter supplier reference number">
                        </div>
                        <div class="form-group full">
                            <label>Budget Estimate</label>
                            <input type="number" name="budget_estimate" step="0.01" min="0"

                                value="<?= htmlspecialchars($data['budget_estimate'] ?? ''); ?>"

                                placeholder="0.00">
                            <div class="helper-text">Optional early estimate before detailed item calculation is added.</div>
                        </div>
                        <div class="form-group full">
                            <label>Notes / Remarks</label>
                            <textarea name="notes" placeholder="Enter notes or special instructions..."><?= htmlspecialchars($data['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="right-side">
                <div class="card">
                    <h4>Current Status</h4>
                    <div class="status-list">
                        <div class="status-row">
                            <span>PO Status</span>
                            <span class="badge badge-<?= htmlspecialchars($data['po_status']); ?>">
                                <?= ucfirst(str_replace('_', ' ', $data['po_status'])); ?>
                            </span>
                        </div>
                        <div class="status-row">
                            <span>Shipment Status</span>
                            <span class="badge badge-ship">
                                <?= ucfirst(str_replace('_', ' ', $data['shipment_status'])); ?>
                            </span>
                        </div>
                        <div class="status-row">
                            <span>Receiving Status</span>
                            <span class="badge badge-receive">
                                <?= ucfirst(str_replace('_', ' ', $data['receiving_status'])); ?>
                            </span>
                        </div>
                        <div class="status-row">
                            <span>QC Status</span>
                            <span class="badge badge-qc">
                                <?= ucfirst(str_replace('_', ' ', $data['qc_status'])); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="actions">
            <a href="view_po.php?id=<?= $data['id']; ?>" class="btn btn-cancel">Cancel</a>
            <button type="submit" name="update" class="btn btn-save">Update Purchase Order</button>
        </div>
    </form>
</div>
    </div>
</div>

<nav class="mobile-bottom-nav">
    <a href="dashboard.php" class="mobile-bottom-item">
        <img src="icon/Dashboard.png" alt="Dashboard">
        <span>Dashboard</span>
    </a>

    <a href="inventory.php" class="mobile-bottom-item">
        <img src="icon/file.png" alt="Inventory">
        <span>Inventory</span>
    </a>

    <a href="sales.php" class="mobile-bottom-item">
        <img src="icon/cart.png" alt="Sales">
        <span>Sales</span>
    </a>

    <a href="dashboard_po.php" class="mobile-bottom-item active">
        <img src="icon/purchase.png" alt="Purchase">
        <span>Purchase</span>
    </a>

    <a href="order_mgt.php" class="mobile-bottom-item">
        <img src="icon/Delivery.png" alt="Delivery">
        <span>Delivery</span>
    </a>

    <a href="profile.php" class="mobile-bottom-item">
        <img src="icon/profile.png" alt="Profile">
        <span>Profile</span>
    </a>
</nav>

<script>
(function () {
    if (window.innerWidth > 768) {
        try {
            if (localStorage.getItem('poSidebarMini') === '1') {
                document.body.classList.add('sidebar-mini');
            }
        } catch (e) {}
    }
})();

function openMobileSidebar() {
    if (window.innerWidth <= 768) {
        document.body.classList.add('mobile-sidebar-open');
    }
}

function closeMobileSidebar() {
    if (window.innerWidth <= 768) {
        document.body.classList.remove('mobile-sidebar-open');
    }
}

function togglePurchaseSidebar() {
    if (window.innerWidth <= 768) {
        openMobileSidebar();
        return;
    }

    const mini = document.body.classList.toggle('sidebar-mini');

    try {
        localStorage.setItem('poSidebarMini', mini ? '1' : '0');
    } catch (e) {}
}

window.addEventListener('resize', function () {
    if (window.innerWidth > 768) {
        document.body.classList.remove('mobile-sidebar-open');
    }
});
</script>
</body>
</html>