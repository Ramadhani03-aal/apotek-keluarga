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
        s.name AS supplier_name
    FROM purchase_orders po
    LEFT JOIN suppliers s ON po.supplier_id = s.id
    WHERE po.id = '$id'
");

$data = mysqli_fetch_assoc($query);

if (!$data) {
    header("Location: purchase_orders_po.php");
    exit;
}


if (isset($_POST['save_receive'])) {
    $has_problem = false;

    if (isset($_POST['received_quantity'])) {
        foreach ($_POST['received_quantity'] as $detail_id => $received_qty) {
            $received_qty = (int)$received_qty;
            $damaged_qty = isset($_POST['damaged_quantity'][$detail_id]) ? (int)$_POST['damaged_quantity'][$detail_id] : 0;
            $notes = isset($_POST['receiving_notes'][$detail_id]) ? $_POST['receiving_notes'][$detail_id] : '';

            if ($received_qty < 0) {
                $received_qty = 0;
            }

            if ($damaged_qty < 0) {
                $damaged_qty = 0;
            }

            $detail_check = mysqli_query($conn, "
                SELECT quantity

                FROM purchase_order_details
                WHERE id = '$detail_id'
                AND purchase_order_id = '$id'
            ");

            $detail_data = mysqli_fetch_assoc($detail_check);

            $ordered_qty = (int)$detail_data['quantity'];

            $missing_qty = $ordered_qty - $received_qty - $damaged_qty;

            if ($missing_qty < 0) {
                $missing_qty = 0;
            }

            if ($damaged_qty > 0 || $missing_qty > 0) {
                $has_problem = true;
            }

            mysqli_query($conn, "
                UPDATE purchase_order_details

                SET

                    received_quantity = '$received_qty',
                    damaged_quantity = '$damaged_qty',
                    missing_quantity = '$missing_qty',
                    receiving_notes = '$notes'
                WHERE id = '$detail_id'
                AND purchase_order_id = '$id'
            ");
        }
    }

    if ($has_problem) {
        $receiving_status = 'partially_received';
        $qc_status = 'pending_review';
    } else {

        $receiving_status = 'received';
        $qc_status = 'not_checked';
    }

    mysqli_query($conn, "
        UPDATE purchase_orders
        SET
            receiving_status = '$receiving_status',
            shipment_status = 'delivered',
            qc_status = '$qc_status'
        WHERE id = '$id'
    ");
    header("Location: view_po.php?id=$id&success=received");
    exit;
}

/* GET PO ITEMS */

$items = mysqli_query($conn, "
    SELECT

        pod.id,
        pod.quantity,
        pod.received_quantity,
        pod.damaged_quantity,
        pod.missing_quantity,
        pod.receiving_notes,
        pod.purchase_price,
        pod.subtotal,
        i.product_name,
        i.category

    FROM purchase_order_details pod
    LEFT JOIN inventory i ON pod.inventory_id = i.id
    WHERE pod.purchase_order_id = '$id'
    ORDER BY pod.id ASC

");

?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receive Purchase Order</title>
    <style>
        * {
            box-sizing:border-box;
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

            transition:0.25s;
        }

        .menu-item img {
            width:18px;
        }

        .menu-item:hover {
            background:rgba(75,59,42,0.15);

            transform:translateY(-2px);
        }

        .profile img {
            width:28px;
        }

        .container {
            padding:30px 50px;
        }

        .page-header {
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

        .summary-grid {
            display:grid;

            grid-template-columns:repeat(4, 1fr);

            gap:14px;

            margin-bottom:24px;
        }

        .summary-card {
            background:rgba(255,255,255,0.35);

            border-radius:14px;

            padding:14px;
        }

        .summary-label {
            font-size:12px;

            color:#7a6551;

            margin-bottom:5px;
        }

        .summary-value {
            font-size:14px;

            font-weight:600;
        }

        table {
            width:100%;

            border-collapse:collapse;

            background:rgba(255,255,255,0.35);

            border-radius:16px;

            overflow:hidden;
        }

        th, td {
            padding:14px;

            text-align:left;

            font-size:14px;

            vertical-align:top;
        }

        th {
            border-bottom:1px solid rgba(75,59,42,0.12);

            color:#5f4a37;

            font-size:13px;
        }

        tr:not(:last-child) td {
            border-bottom:1px solid rgba(75,59,42,0.07);
        }

        input[type="number"] {
            width:90px;

            padding:8px 10px;

            border-radius:10px;

            border:1px solid rgba(75,59,42,0.15);

            background:rgba(255,255,255,0.6);

            font-family:'Segoe UI';

            color:#4b3b2a;
        }

        textarea {
            width:180px;

            min-height:45px;

            padding:8px 10px;

            border-radius:10px;

            border:1px solid rgba(75,59,42,0.15);

            background:rgba(255,255,255,0.6);

            font-family:'Segoe UI';

            color:#4b3b2a;

            resize:vertical;
        }

        .missing-box {
            font-weight:600;

            color:#a94442;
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

        .btn-back {
            background:#d8d0c5;

            color:#3f3125;
        }

        .btn-save {
            background:#7a5a3a;

            color:white;
        }

        .btn-save:hover {
            background:#65472b;
        }

        .note-box {
            background:rgba(255,255,255,0.35);

            border-radius:14px;

            padding:14px;

            font-size:13px;

            color:#6f5b47;

            margin-bottom:18px;
        }

        @media (max-width: 1000px) {
            .summary-grid {
                grid-template-columns:1fr;
            }

            .container {
                padding:20px;
            }

            table {
                display:block;

                overflow-x:auto;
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

        /* ===== CLICKABLE PURCHASING MANAGEMENT TITLE ===== */

        .sidebar-title-link {
            text-decoration: none !important;

            display: block !important;

            cursor: pointer !important;

            color: var(--po-text, #4b3b2a) !important;
        }

        .sidebar-title-link:hover {
            color: var(--po-brown-dark, #6f4d2a) !important;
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

            .mobile-overlay {
                position: fixed !important;
                inset: 86px 0 88px 0 !important;
                background: rgba(0,0,0,0.28) !important;
                z-index: 1098 !important;
            }

            body.mobile-sidebar-open .mobile-overlay {
                display: block !important;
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

/* ===== RECEIVE_PO MOBILE FORM STYLE ===== */
.mobile-receive-list {
    display: none;
}

@media screen and (max-width:900px) {
    .content {
        margin-left: 0 !important;
        padding: 26px 28px 28px !important;
        min-height: auto !important;
    }

    .content > .container,
    .container {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
    }

    .page-header {
        margin: 0 0 18px !important;
    }

    .page-header h2 {
        font-size: 32px !important;
        line-height: 1.12 !important;
        font-weight: 800 !important;
        margin: 0 !important;
        color: var(--po-text) !important;
    }

    .main-box {
        background: transparent !important;
        padding: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }

    .section-title {
        border-bottom: none !important;
        margin-bottom: 20px !important;
        padding-bottom: 0 !important;
    }

    .section-title h3 {
        font-size: 24px !important;
        line-height: 1.15 !important;
        font-weight: 800 !important;
        margin: 0 0 10px !important;
        color: var(--po-text) !important;
    }

    .section-title p {
        font-size: 15px !important;
        line-height: 1.45 !important;
        margin: 0 !important;
        color: var(--po-muted) !important;
    }

    .summary-grid {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 12px !important;
        margin-bottom: 18px !important;
    }

    .summary-card {
        background: rgba(230,216,195,0.88) !important;
        border-radius: 18px !important;
        padding: 14px !important;
        box-shadow: none !important;
    }

    .summary-label {
        font-size: 11px !important;
        color: var(--po-muted) !important;
        margin-bottom: 5px !important;
    }

    .summary-value {
        font-size: 13px !important;
        font-weight: 700 !important;
        color: var(--po-text) !important;
        word-break: break-word !important;
    }

    table {
        display: none !important;
    }

    .mobile-receive-list {
        display: flex !important;
        flex-direction: column !important;
        gap: 14px !important;
    }

    .mobile-receive-card {
        background: rgba(230,216,195,0.88) !important;
        border-radius: 18px !important;
        padding: 16px !important;
        color: var(--po-text) !important;
    }

    .mobile-receive-title {
        margin-bottom: 12px !important;
    }

    .mobile-receive-title strong {
        display: block !important;
        font-size: 18px !important;
        line-height: 1.2 !important;
        margin-bottom: 3px !important;
    }

    .mobile-receive-title span {
        display: block !important;
        font-size: 12px !important;
        color: var(--po-muted) !important;
    }

    .mobile-receive-row {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 10px !important;
        margin-bottom: 12px !important;
    }

    .mobile-field label,
    .mobile-notes label {
        display: block !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        margin-bottom: 6px !important;
        color: var(--po-text) !important;
    }

    .mobile-field input {
        width: 100% !important;
        min-height: 44px !important;
        border-radius: 13px !important;
        border: 1px solid rgba(75,59,42,0.12) !important;
        background: rgba(255,255,255,0.72) !important;
        padding: 10px 12px !important;
        font-size: 14px !important;
        color: var(--po-text) !important;
        outline: none !important;
        box-sizing: border-box !important;
    }

    .mobile-notes textarea {
        width: 100% !important;
        min-height: 64px !important;
        border-radius: 13px !important;
        border: 1px solid rgba(75,59,42,0.12) !important;
        background: rgba(255,255,255,0.72) !important;
        padding: 10px 12px !important;
        font-size: 13px !important;
        color: var(--po-text) !important;
        outline: none !important;
        box-sizing: border-box !important;
        resize: vertical !important;
    }

    .mobile-receive-meta {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 8px !important;
        margin-top: 12px !important;
        padding-top: 12px !important;
        border-top: 1px solid rgba(75,59,42,0.09) !important;
        font-size: 12px !important;
    }

    .mobile-receive-meta div {
        background: rgba(255,255,255,0.35) !important;
        border-radius: 12px !important;
        padding: 9px 10px !important;
    }

    .mobile-receive-meta span {
        display: block !important;
        color: var(--po-muted) !important;
        font-size: 11px !important;
        margin-bottom: 3px !important;
    }

    .mobile-receive-meta strong {
        display: block !important;
        color: var(--po-text) !important;
        font-size: 12px !important;
    }

    .missing-box,
    .mobile-missing-box {
        font-weight: 700 !important;
        color: #a94442 !important;
    }

    .actions {
        display: flex !important;
        flex-direction: row !important;
        gap: 12px !important;
        margin-top: 18px !important;
    }

    .actions .btn {
        flex: 1 !important;
        text-align: center !important;
        border-radius: 16px !important;
        padding: 13px 12px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
    }

    .btn-back {
        background: rgba(255,255,255,0.52) !important;
        color: var(--po-text) !important;
    }

    .btn-save {
        background: var(--po-brown) !important;
        color: #fff !important;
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
            <img src="icon/file.png" alt="Summary">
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
            <a href="payment_po.php" class="side-pill <?= directSidebarActive($paymentPages, $currentPage); ?>">
                <img src="icon/payment.png" alt="Payment">
                <span>Payment</span>
            </a>
            <a href="suppliers_po.php" class="side-pill <?= directSidebarActive($supplierPages, $currentPage); ?>">
                <img src="icon/supplier.png" alt="Suppliers">
                <span>Suppliers</span>
            </a>
            <a href="inventory_po.php" class="side-pill <?= directSidebarActive('inventory_po.php', $currentPage); ?>">
                <img src="icon/summary.png" alt="Summary">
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
<div class="container">
    <div class="page-header">
        <h2>Receive Purchase Order</h2>
    </div>
    <form method="POST" class="main-box">
        <div class="section-title">
            <h3>Goods Receipt Note - PO #<?= $data['id']; ?></h3>
            <p>Enter the actual quantity received, damaged quantity, and receiving notes.</p>
        </div>
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-label">Supplier</div>
                <div class="summary-value"><?= htmlspecialchars($data['supplier_name'] ?? '-'); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">PO Status</div>
                <div class="summary-value"><?= ucfirst(str_replace('_', ' ', $data['po_status'])); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Shipment Status</div>
                <div class="summary-value"><?= ucfirst(str_replace('_', ' ', $data['shipment_status'])); ?></div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Receiving Status</div>
                <div class="summary-value"><?= ucfirst(str_replace('_', ' ', $data['receiving_status'])); ?></div>
            </div>
        </div>
        <div class="mobile-receive-list">
            <?php mysqli_data_seek($items, 0); ?>
            <?php while($item = mysqli_fetch_assoc($items)) {
                $ordered = (int)$item['quantity'];
                $received = $item['received_quantity'] !== null ? (int)$item['received_quantity'] : $ordered;
                $damaged = $item['damaged_quantity'] !== null ? (int)$item['damaged_quantity'] : 0;
                $missing = $ordered - $received - $damaged;

                if ($missing < 0) {
                    $missing = 0;
                }
            ?>
                <div class="mobile-receive-card">
                    <div class="mobile-receive-title">
                        <strong><?= htmlspecialchars($item['product_name'] ?? '-'); ?></strong>
                        <span><?= htmlspecialchars($item['category'] ?? '-'); ?></span>
                    </div>

                    <div class="mobile-receive-row">
                        <div class="mobile-field">
                            <label>Received Qty</label>
                            <input
                                type="number"
                                name="received_quantity[<?= $item['id']; ?>]"
                                class="mobile-received-input"
                                data-ordered="<?= $ordered; ?>"
                                data-target="mobile-missing-<?= $item['id']; ?>"
                                min="0"
                                max="<?= $ordered; ?>"
                                value="<?= $received; ?>"
                                required>
                        </div>

                        <div class="mobile-field">
                            <label>Damaged Qty</label>
                            <input
                                type="number"
                                name="damaged_quantity[<?= $item['id']; ?>]"
                                class="mobile-damaged-input"
                                data-ordered="<?= $ordered; ?>"
                                data-target="mobile-missing-<?= $item['id']; ?>"
                                min="0"
                                max="<?= $ordered; ?>"
                                value="<?= $damaged; ?>"
                                required>
                        </div>
                    </div>

                    <div class="mobile-notes">
                        <label>Receiving Notes</label>
                        <textarea
                            name="receiving_notes[<?= $item['id']; ?>]"
                            placeholder="Example: broken box, short delivery..."><?= htmlspecialchars($item['receiving_notes'] ?? ''); ?></textarea>
                    </div>

                    <div class="mobile-receive-meta">
                        <div>
                            <span>Ordered</span>
                            <strong><?= $ordered; ?></strong>
                        </div>

                        <div>
                            <span>Missing</span>
                            <strong id="mobile-missing-<?= $item['id']; ?>" class="mobile-missing-box"><?= $missing; ?></strong>
                        </div>

                        <div>
                            <span>Purchase Price</span>
                            <strong>Rp <?= number_format($item['purchase_price'], 0, ',', '.'); ?></strong>
                        </div>

                        <div>
                            <span>Subtotal</span>
                            <strong>Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?></strong>
                        </div>
                    </div>
                </div>
            <?php } ?>
            <?php mysqli_data_seek($items, 0); ?>
        </div>

        <table>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Ordered Qty</th>
                <th>Received Qty</th>
                <th>Damaged Qty</th>
                <th>Missing Qty</th>
                <th>Notes</th>
                <th>Purchase Price</th>
                <th>Subtotal</th>
            </tr>
            <?php while($item = mysqli_fetch_assoc($items)) {
                $ordered = (int)$item['quantity'];

                $received = $item['received_quantity'] !== null ? (int)$item['received_quantity'] : $ordered;

                $damaged = $item['damaged_quantity'] !== null ? (int)$item['damaged_quantity'] : 0;

                $missing = $ordered - $received - $damaged;

                if ($missing < 0) {
                    $missing = 0;
                }

            ?>
            <tr>
                <td><?= htmlspecialchars($item['product_name'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($item['category'] ?? '-'); ?></td>
                <td class="ordered-qty"><?= $ordered; ?></td>
                <td>
                    <input

                        type="number"
                        name="received_quantity[<?= $item['id']; ?>]"
                        class="received-input"
                        min="0"
                        max="<?= $ordered; ?>"
                        value="<?= $received; ?>"
                        required>
                </td>
                <td>
                    <input

                        type="number"
                        name="damaged_quantity[<?= $item['id']; ?>]"
                        class="damaged-input"
                        min="0"
                        max="<?= $ordered; ?>"
                        value="<?= $damaged; ?>"
                        required>
                </td>
                <td>
                    <span class="missing-box"><?= $missing; ?></span>
                </td>
                <td>
                    <textarea

                        name="receiving_notes[<?= $item['id']; ?>]"
                        placeholder="Example: broken box, short delivery..."><?= htmlspecialchars($item['receiving_notes'] ?? ''); ?></textarea>
                </td>
                <td>Rp <?= number_format($item['purchase_price'], 0, ',', '.'); ?></td>
                <td>Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?></td>
            </tr>
            <?php } ?>
        </table>
        <div class="actions">
            <a href="view_po.php?id=<?= $data['id']; ?>" class="btn btn-back">Cancel</a>
            <button type="submit" name="save_receive" class="btn btn-save">Save Receiving</button>
        </div>
    </form>
</div>
<script>
function updateMissing(row) {

    const ordered = parseInt(row.querySelector('.ordered-qty').textContent) || 0;
    const receivedInput = row.querySelector('.received-input');
    const damagedInput = row.querySelector('.damaged-input');
    const missingBox = row.querySelector('.missing-box');

    let received = parseInt(receivedInput.value) || 0;
    let damaged = parseInt(damagedInput.value) || 0;

    if (received < 0) received = 0;
    if (damaged < 0) damaged = 0;
    if (received > ordered) {
        received = ordered;
        receivedInput.value = ordered;
    }

    if (damaged > ordered) {
        damaged = ordered;
        damagedInput.value = ordered;
    }

    let missing = ordered - received - damaged;
    
    if (missing < 0) {
        missing = 0;
    }

    missingBox.textContent = missing;
}

document.querySelectorAll('table tr').forEach(row => {
    const receivedInput = row.querySelector('.received-input');
    const damagedInput = row.querySelector('.damaged-input');

    if (receivedInput && damagedInput) {
        receivedInput.addEventListener('input', () => updateMissing(row));
        damagedInput.addEventListener('input', () => updateMissing(row));
    }
});

function updateMobileMissing(input) {
    const card = input.closest('.mobile-receive-card');
    if (!card) return;

    const receivedInput = card.querySelector('.mobile-received-input');
    const damagedInput = card.querySelector('.mobile-damaged-input');
    const targetId = input.dataset.target;
    const missingBox = document.getElementById(targetId);
    const ordered = parseInt(input.dataset.ordered) || 0;

    let received = parseInt(receivedInput.value) || 0;
    let damaged = parseInt(damagedInput.value) || 0;

    if (received < 0) received = 0;
    if (damaged < 0) damaged = 0;

    if (received > ordered) {
        received = ordered;
        receivedInput.value = ordered;
    }

    if (damaged > ordered) {
        damaged = ordered;
        damagedInput.value = ordered;
    }

    let missing = ordered - received - damaged;

    if (missing < 0) {
        missing = 0;
    }

    if (missingBox) {
        missingBox.textContent = missing;
    }
}

document.querySelectorAll('.mobile-received-input, .mobile-damaged-input').forEach(input => {
    input.addEventListener('input', () => updateMobileMissing(input));
});
</script>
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