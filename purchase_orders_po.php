<?php
include "db.php";

/* ===== FILTER LOGIC ===== */

$filter = $_GET['filter'] ?? 'all';

$search = trim($_GET['search'] ?? '');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$where = "";

if ($filter == 'open') {

    $where = "WHERE po.po_status = 'open'";

} elseif ($filter == 'released') {

    $where = "WHERE po.po_status = 'released'
              AND po.shipment_status = 'not_shipped'";

} elseif ($filter == 'progress') {

    $where = "WHERE
              po.shipment_status = 'on_the_way'
              OR po.receiving_status IN ('received','partially_received')
              OR po.qc_status = 'pending_review'";

} elseif ($filter == 'completed') {

    $where = "WHERE po.po_status = 'closed'";
}


/* SEARCH PO NUMBER */

if (!empty($search)) {

    $search = mysqli_real_escape_string($conn, $search);

    if ($where == "") {

        $where = "WHERE po.id LIKE '%$search%'";

    } else {

        $where .= " AND po.id LIKE '%$search%'";
    }
}


/* DATE FROM */

if (!empty($date_from)) {

    if ($where == "") {

        $where = "WHERE po.order_date >= '$date_from'";

    } else {

        $where .= " AND po.order_date >= '$date_from'";
    }
}


/* DATE TO */

if (!empty($date_to)) {

    if ($where == "") {

        $where = "WHERE po.order_date <= '$date_to'";

    } else {

        $where .= " AND po.order_date <= '$date_to'";
    }
}


/* SORTING */

$orderBy = "ORDER BY po.id DESC";

switch ($sort) {

    case 'oldest':
        $orderBy = "ORDER BY po.id ASC";
        break;

    case 'supplier_asc':
        $orderBy = "ORDER BY s.name ASC";
        break;

    case 'supplier_desc':
        $orderBy = "ORDER BY s.name DESC";
        break;

    case 'amount_high':
        $orderBy = "ORDER BY po.total_amount DESC";
        break;

    case 'amount_low':
        $orderBy = "ORDER BY po.total_amount ASC";
        break;

    default:
        $orderBy = "ORDER BY po.id DESC";
}

/* ===== MAIN QUERY ===== */

$query = mysqli_query($conn, "

    SELECT 
        po.id,
        po.order_date,
        po.po_status,
        po.shipment_status,
        po.receiving_status,
        po.qc_status,
        po.payment_term,
        po.payment_status,
        po.payment_due_date,
        po.total_amount,
        s.name AS supplier_name,
        u.name AS user_name
    FROM purchase_orders po
    LEFT JOIN suppliers s ON po.supplier_id = s.id
    LEFT JOIN users u ON po.user_id = u.id
    $where
    $orderBy
");

?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Orders</title>

    <style>
* {
            box-sizing: border-box;
        }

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

        /* ===== TOPBAR ===== */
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
            justify-content: flex-end !important;
            gap: 12px !important;
        }

        .menu-item {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 2px !important;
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

        /* ===== LAYOUT ===== */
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

        /* ===== SIDEBAR ===== */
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

        .sidebar-title,
        .sidebar-title-link {
            margin: 0 !important;
            font-size: 19px !important;
            line-height: 1.22 !important;
            font-weight: 700 !important;
            color: var(--po-text) !important;
            text-decoration: none !important;
            cursor: pointer !important;
        }

        .sidebar-title-link:hover {
            color: var(--po-brown-dark) !important;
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
        .side-pill.active-main,
        .side-pill.active {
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

        /* ===== PAGE CONTENT ===== */
        .filter-card{
            background: rgba(230,216,195,0.88);
            border-radius: 20px;
            padding: 16px 18px;
            margin-bottom: 22px;

            display:flex;
            flex-wrap:wrap;
            gap:12px;
            align-items:center;
        }

        .filter-group{
            display:flex;
            flex-direction:column;
            gap:5px;
        }

        .filter-label{
            font-size:12px;
            font-weight:600;
            color:#6f5b47;
        }

        .filter-input,
        .filter-select{

            min-width:180px;
            padding:11px 14px;
            border:none;
            border-radius:14px;
            background:rgba(255,255,255,0.75);
            color:#4b3b2a;
            font-size:14px;
            outline:none;
        }

        .filter-input:focus,
        .filter-select:focus{
            box-shadow:0 0 0 2px rgba(122,90,58,0.15);
        }

        .filter-btn{
            margin-top:18px;
            padding:11px 20px;
            border:none;
            border-radius:14px;
            background:#7a5a3a;
            color:white;
            font-weight:600;
            cursor:pointer;
            transition:.2s;
        }

        .filter-btn:hover{
            background:#65472b;
        }

        .clear-btn{
            margin-top:18px;
            padding:11px 20px;
            border:none;
            border-radius:14px;
            background:#d6c2a6;
            color:#4b3b2a;
            text-decoration:none;
            font-weight:600;
        }

        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
        }

        .header-row h2 {
            margin: 0;
            font-size: 24px;
        }

        .btn {
            padding: 10px 18px;
            background: #7a5a3a;
            color: white;
            border-radius: 20px;
            text-decoration: none;
            font-size: 14px;
            display: inline-block;
        }

        .btn:hover {
            background: #65472b;
        }

        table {
            width: 100%;
            background: rgba(230,216,195,0.88);
            border-radius: 20px;
            border-collapse: collapse;
            overflow: hidden;
        }

        th,
        td {
            padding: 14px;
            text-align: left;
            vertical-align: middle;
            font-size: 14px;
        }

        th {
            border-bottom: 2px solid rgba(75,59,42,0.2);
            color: #5f4a37;
        }

        tr:hover {
            background: rgba(255,255,255,0.3);
        }

        .action {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-view,
        .btn-edit {
            padding: 6px 12px;
            color: white;
            border-radius: 12px;
            text-decoration: none;
            font-size: 12px;
        }

        .btn-view {
            background: #5bc0de;
        }

        .btn-edit {
            background: #b89c74;
        }

        .completed-text {
            color: #6f5b47;
            font-size: 13px;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            width: fit-content;
            margin-bottom: 4px;
        }

        .badge-main.open {
            background: #ead8b8;
            color: #7a5a3a;
        }

        .badge-main.released {
            background: #d7c3a4;
            color: #6b4d2f;
        }

        .badge-main.closed {
            background: #8a623b;
            color: #ffffff;
        }

        .badge-main.cancelled {
            background: #b99292;
            color: #5c2f2f;
        }

        .badge-sub.not_shipped,
        .badge-sub.not_received,
        .badge-sub.not_checked {

            background: #e7dfd2;
            color: #6f5b47;
        }

        .badge-sub.on_the_way {

            background: #e7d8bd;
            color: #8a623b;
        }

        .badge-sub.delivered,
        .badge-sub.received,
        .badge-sub.checked {

            background: #d8e7d7;
            color: #49604a;
        }

        .badge-sub.partially_received {

            background: #f0d8cf;
            color: #8a5546;
        }

        .badge-sub.pending_review {

            background: #e8d8c2;
            color: #7a5a3a;
        }

        .badge-payment-paid {
            background: #d8e7d7;
            color: #49604a;
        }

        .badge-payment-unpaid {
            background: #ead8b8;
            color: #7a5a3a;
        }

        .badge-payment-overdue {
            background: #f0d8cf;
            color: #8a5546;
        }

        .empty-box {
            background: rgba(230,216,195,0.88);
            border-radius: 20px;
            padding: 24px;
            color: #6f5b47;
        }

        @media print {
            .topbar,
            .sidebar {
                display: none !important;
            }

            body {
                padding-top: 0 !important;
            }

            .content {
                margin-left: 0 !important;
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

            .menu {
                gap: 12px !important;
                flex-wrap: wrap !important;
            }

            .content {
                min-height: auto !important;
                padding: 20px !important;
            }

            table {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 900px) {
            .brand h2 {
                font-size: 20px !important;
                white-space: normal !important;
            }

            .brand img {
                width: 52px !important;
                height: 52px !important;
            }

            .menu {
                gap: 6px !important;
            }

            .menu-item {
                min-width: 58px !important;
                padding: 7px 5px !important;
            }

            .menu-item p {
                font-size: 10px !important;
            }

            .content {
                padding: 20px 16px 28px !important;
            }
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


        /* ===== MOBILE PURCHASE ORDER CARDS ===== */
        .mobile-po-list {
            display: none;
        }

        @media screen and (max-width:900px) {
            .header-row {
                align-items: flex-start !important;
                gap: 12px !important;
                margin-bottom: 16px !important;
            }

            .header-row h2 {
                font-size: 22px !important;
                line-height: 1.1 !important;
            }

            .header-row .btn {
                padding: 10px 16px !important;
                border-radius: 15px !important;
                font-size: 13px !important;
                white-space: nowrap !important;
            }

            table {
                display: none !important;
            }

            .mobile-po-list {
                display: flex !important;
                flex-direction: column !important;
                gap: 14px !important;
            }

            .mobile-po-card {
                background: rgba(230,216,195,0.88);
                border-radius: 18px;
                padding: 14px;
                text-decoration: none;
                color: var(--po-text);
                display: block;
            }

            .mobile-po-top {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 10px;
                margin-bottom: 12px;
            }

            .mobile-po-id small {
                display: block;
                color: var(--po-muted);
                font-size: 11px;
                margin-bottom: 2px;
            }

            .mobile-po-id strong {
                display: block;
                font-size: 24px;
                line-height: 1;
            }

            .mobile-po-row {
                display: grid;
                grid-template-columns: 95px 1fr;
                gap: 8px;
                padding: 7px 0;
                border-top: 1px solid rgba(75,59,42,0.08);
                font-size: 12px;
            }

            .mobile-po-row span:first-child {
                color: var(--po-muted);
            }

            .mobile-po-row span:last-child {
                font-weight: 600;
                text-align: right;
            }

            .mobile-po-footer {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
                padding-top: 10px;
                margin-top: 4px;
                border-top: 1px solid rgba(75,59,42,0.08);
                color: var(--po-muted);
                font-size: 12px;
            }

            .mobile-po-action {
                display: flex;
                gap: 8px;
                align-items: center;
            }

            .mobile-po-action .btn-view,
            .mobile-po-action .btn-edit {
                padding: 6px 10px !important;
                border-radius: 10px !important;
                font-size: 10px !important;
            }

            .empty-box {
                border-radius: 18px !important;
                padding: 18px !important;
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
        <div class="header-row">
            <h2>Purchase Orders</h2>
            <a href="create_po.php" class="btn">+ Create Purchase Order</a>
        </div>

       <form method="GET" class="filter-card">

            <input type="hidden"
                name="filter"
                value="<?= $filter ?>">

            <div class="filter-group">

                <label class="filter-label">
                    Search PO
                </label>

                <input
                    type="text"
                    name="search"
                    class="filter-input"
                    placeholder="PO Number..."
                    value="<?= htmlspecialchars($search); ?>">
            </div>

            <div class="filter-group">

                <label class="filter-label">
                    Order Date
                </label>

                <input
                    type="date"
                    name="date_from"
                    class="filter-input"
                    value="<?= htmlspecialchars($date_from); ?>">
            </div>

            <div class="filter-group">

                <label class="filter-label">
                    Sort By
                </label>

                <select name="sort" class="filter-select">

                    <option value="newest">Newest First</option>

                    <option value="oldest">Oldest First</option>

                    <option value="supplier_asc">Supplier A-Z</option>

                    <option value="supplier_desc">Supplier Z-A</option>

                    <option value="amount_high">Highest Amount</option>

                    <option value="amount_low">Lowest Amount</option>

                </select>

            </div>

            <button type="submit" class="filter-btn">
                Apply Filter
            </button>

            <a href="purchase_orders_po.php?filter=<?= $filter ?>"
            class="clear-btn">
                Reset
            </a>

        </form>

        <?php if (mysqli_num_rows($query) > 0) { ?>

            <div class="mobile-po-list">
                <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                    <?php
                        $paymentLabel = 'Unpaid';
                        $paymentClass = 'badge-payment-unpaid';

                        if (($row['payment_status'] ?? 'unpaid') == 'paid') {
                            $paymentLabel = 'Paid';
                            $paymentClass = 'badge-payment-paid';
                        } elseif (!empty($row['payment_due_date']) && strtotime($row['payment_due_date']) < strtotime(date('Y-m-d'))) {
                            $paymentLabel = 'Overdue';
                            $paymentClass = 'badge-payment-overdue';
                        }
                    ?>

                    <div class="mobile-po-card">
                        <div class="mobile-po-top">
                            <div class="mobile-po-id">
                                <small>PO ID</small>
                                <strong>#<?= $row['id']; ?></strong>
                            </div>

                            <span class="badge badge-main <?= htmlspecialchars($row['po_status']); ?>">
                                <?= ucfirst(str_replace('_', ' ', $row['po_status'])); ?>
                            </span>
                        </div>

                        <div class="mobile-po-row">
                            <span>Supplier</span>
                            <span><?= htmlspecialchars($row['supplier_name'] ?? '-'); ?></span>
                        </div>

                        <div class="mobile-po-row">
                            <span>Order Date</span>
                            <span><?= !empty($row['order_date']) ? date('Y-m-d', strtotime($row['order_date'])) : '-'; ?></span>
                        </div>

                        <div class="mobile-po-row">
                            <span>Payment Term</span>
                            <span><?= ($row['payment_term'] ?? 'direct_after_qc') == 'credit_21_working_days' ? 'Credit Payment 21 Working Days' : 'Direct Payment after QC'; ?></span>
                        </div>

                        <div class="mobile-po-row">
                            <span>Amount</span>
                            <span><?= !empty($row['total_amount']) ? 'Rp ' . number_format($row['total_amount'], 0, ',', '.') : 'Rp 0'; ?></span>
                        </div>

                        <div class="mobile-po-row">
                            <span>Payment</span>
                            <span><span class="badge <?= $paymentClass; ?>"><?= $paymentLabel; ?></span></span>
                        </div>

                        <div class="mobile-po-footer">
                            <span>Tap to view details</span>
                            <div class="mobile-po-action">
                                <a href="view_po.php?id=<?= $row['id']; ?>" class="btn-view">View</a>
                                <?php if ($row['po_status'] == 'open') { ?>
                                    <a href="edit_po.php?id=<?= $row['id']; ?>" class="btn-edit">Edit</a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <?php mysqli_data_seek($query, 0); ?>
            </div>

            <table>
                <tr>
                    <th>PO ID</th>
                    <th>Supplier</th>
                    <th>Created By</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                    <th>Main Status</th>
                    <th>Process Status</th>
                    <th>Payment</th>
                    <th>Action</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($query)) { ?>

                    <tr>
                        <td>#<?= $row['id']; ?></td>
                        <td><?= htmlspecialchars($row['supplier_name'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['user_name'] ?? '-'); ?></td>
                        <td>
                            <?= !empty($row['order_date']) ? date('Y-m-d', strtotime($row['order_date'])) : '-'; ?>
                        </td>

                        <td>
                            <?= !empty($row['total_amount'])
                                ? 'Rp ' . number_format($row['total_amount'], 0, ',', '.')
                                : 'Rp 0';
                            ?>
                        </td>

                        <td>
                            <span class="badge badge-main <?= htmlspecialchars($row['po_status']); ?>">
                                <?= ucfirst(str_replace('_', ' ', $row['po_status'])); ?>
                            </span>
                        </td>

                        <td>
                            <span class="badge badge-sub <?= htmlspecialchars($row['shipment_status']); ?>">
                                Ship: <?= ucfirst(str_replace('_', ' ', $row['shipment_status'])); ?>
                            </span>
                            <br>

                            <span class="badge badge-sub <?= htmlspecialchars($row['receiving_status']); ?>">
                                Receive: <?= ucfirst(str_replace('_', ' ', $row['receiving_status'])); ?>
                            </span>

                            <br>
                            <span class="badge badge-sub <?= htmlspecialchars($row['qc_status']); ?>">
                                QC: <?= ucfirst(str_replace('_', ' ', $row['qc_status'])); ?>
                            </span>
                        </td>

                        <td>

                            <?php

                                $paymentLabel = 'Unpaid';
                                $paymentClass = 'badge-payment-unpaid';
                                if (($row['payment_status'] ?? 'unpaid') == 'paid') {
                                    $paymentLabel = 'Paid';
                                    $paymentClass = 'badge-payment-paid';
                                } elseif (!empty($row['payment_due_date']) && strtotime($row['payment_due_date']) < strtotime(date('Y-m-d'))) {
                                    $paymentLabel = 'Overdue';
                                    $paymentClass = 'badge-payment-overdue';
                                }

                            ?>

                            <span class="badge <?= $paymentClass; ?>">
                                <?= $paymentLabel; ?>
                            </span>

                            <br>
                            <small>
                                <?= ($row['payment_term'] ?? 'direct_after_qc') == 'credit_21_working_days' ? 'Credit 21 days' : 'Direct after QC'; ?>
                            </small>
                        </td>

                        <td>

                            <div class="action">
                                <a href="view_po.php?id=<?= $row['id']; ?>" class="btn-view">View</a>
                                <?php if ($row['po_status'] == 'open') { ?>
                                    <a href="edit_po.php?id=<?= $row['id']; ?>" class="btn-edit">Edit</a>
                                <?php } else { ?>
                                    <span class="completed-text">Locked</span>
                                <?php } ?>
                            </div>
                        </td>
                    </tr>
                <?php } ?>

            </table>

        <?php } else { ?>
            <div class="empty-box">
                No purchase orders found for this filter.
            </div>
        <?php } ?>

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
