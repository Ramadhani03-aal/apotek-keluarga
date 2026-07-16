<?php
include "db.php";

/* GET RECEIVED PO ITEMS */
$query = mysqli_query($conn, "
    SELECT 
        po.id AS po_id,
        po.reference_no,
        po.order_date,
        po.receiving_status,
        po.qc_status,
        s.name AS supplier_name,

        pod.quantity,
        pod.received_quantity,
        pod.damaged_quantity,
        pod.missing_quantity,
        pod.receiving_notes,

        i.product_name,
        i.category
    FROM purchase_orders po
    LEFT JOIN suppliers s ON po.supplier_id = s.id
    LEFT JOIN purchase_order_details pod ON po.id = pod.purchase_order_id
    LEFT JOIN inventory i ON pod.inventory_id = i.id
    WHERE po.receiving_status IN ('received', 'partially_received')
    ORDER BY po.id DESC, pod.id ASC
");

/* GROUP ITEMS BY PO */
$poGroups = [];

while ($row = mysqli_fetch_assoc($query)) {
    $poId = $row['po_id'];

    if (!isset($poGroups[$poId])) {
        $poGroups[$poId] = [
            'po_id' => $row['po_id'],
            'reference_no' => $row['reference_no'],
            'order_date' => $row['order_date'],
            'receiving_status' => $row['receiving_status'],
            'qc_status' => $row['qc_status'],
            'supplier_name' => $row['supplier_name'],
            'items' => []
        ];
    }

    $poGroups[$poId]['items'][] = $row;
}

/* SIDEBAR ACTIVE LOGIC */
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

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Receiving Summary</title>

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
    --po-card: rgba(230,216,195,0.88);
    --po-soft: rgba(255,255,255,0.42);
}

html,
body {
    margin: 0;
    min-height: 100%;
    font-family: 'Segoe UI', Arial, sans-serif;
    color: var(--po-text);
    background: url('icon/Background.png') no-repeat center center fixed;
    background-size: cover;
    overflow-x: hidden;
}

body {
    padding-top: var(--po-topbar-h);
}

body::before {
    content: "";
    position: fixed;
    inset: 0;
    background: rgba(245,239,230,0.58);
    z-index: -1;
    pointer-events: none;
}

/* ===== TOPBAR ===== */
.topbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: var(--po-topbar-h);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 28px;
    background: var(--po-topbar-bg);
    border-bottom: 1px solid rgba(75,59,42,0.13);
    z-index: 1200;
}

.brand {
    display: flex;
    align-items: center;
    gap: 14px;
}

.brand img {
    width: 60px;
    height: 60px;
    object-fit: contain;
}

.brand h2 {
    margin: 0;
    font-size: 25px;
    font-weight: 700;
    color: var(--po-text);
    white-space: nowrap;
}

.menu {
    display: flex;
    align-items: center;
    gap: 12px;
    justify-content: flex-end;
}

.menu-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    min-width: 72px;
    padding: 8px 10px;
    border-radius: 15px;
    color: var(--po-text);
    text-decoration: none;
    font-weight: 500;
    background: transparent;
    transition: 0.2s ease;
}

.menu-item img {
    width: 21px;
    height: 21px;
    object-fit: contain;
}

.menu-item p {
    margin: 0;
    font-size: 12px;
    line-height: 1.1;
}

.menu-item:hover,
.menu-item.active {
    background: rgba(255,255,255,0.38);
}

/* ===== LAYOUT ===== */
.page-layout {
    display: block;
    padding: 0;
    margin: 0;
}

.content {
    margin-left: var(--po-sidebar-open);
    padding: 26px 30px 34px;
    min-height: calc(100vh - var(--po-topbar-h));
    transition: margin-left 0.25s ease;
}

body.sidebar-mini .content {
    margin-left: var(--po-sidebar-mini);
}

.container {
    width: 100%;
}

/* ===== SIDEBAR ===== */
.sidebar {
    position: fixed;
    top: var(--po-topbar-h);
    left: 0;
    bottom: 0;
    width: var(--po-sidebar-open);
    background: var(--po-sidebar-bg);
    padding: 22px 16px 24px;
    border-right: 1px solid rgba(75,59,42,0.12);
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 1100;
    transition: width 0.25s ease, padding 0.25s ease;
}

.sidebar-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 24px;
}

.sidebar-title,
.sidebar-title-link {
    margin: 0;
    font-size: 19px;
    line-height: 1.22;
    font-weight: 700;
    color: var(--po-text);
    text-decoration: none;
}

.sidebar-title-link:hover {
    color: var(--po-brown-dark);
}

.sidebar-toggle {
    flex: 0 0 auto;
    width: 42px;
    height: 42px;
    border: none;
    border-radius: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--po-brown);
    cursor: pointer;
    padding: 0;
    transition: 0.2s ease;
}

.sidebar-toggle:hover {
    background: var(--po-brown-dark);
}

.sidebar-toggle img {
    width: 21px;
    height: 21px;
    object-fit: contain;
    filter: brightness(0) invert(1);
}

.side-pill {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 12px 14px;
    margin: 0 0 10px;
    border-radius: 15px;
    text-decoration: none;
    color: var(--po-text);
    background: transparent;
    border: none;
    font-size: 15px;
    font-weight: 600;
    line-height: 1.2;
    transition: 0.18s ease;
}

.side-pill img {
    display: none;
    width: 22px;
    height: 22px;
    object-fit: contain;
}

.side-pill:hover {
    background: rgba(255,255,255,0.28);
}

.side-pill.main-active,
.side-pill.active {
    background: var(--po-brown);
    color: white;
    font-weight: 700;
}

.orders-submenu {
    display: none;
    margin: 2px 0 18px 10px;
    padding-left: 14px;
    border-left: 1px solid rgba(75,59,42,0.20);
}

.sidebar.orders-open .orders-submenu {
    display: block;
}

.orders-submenu .side-pill {
    padding: 9px 12px;
    margin-bottom: 6px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 500;
    color: var(--po-text);
    background: transparent;
}

.orders-submenu .side-pill.active {
    background: rgba(255,255,255,0.55);
    color: var(--po-text);
    font-weight: 600;
}

.mini-nav {
    display: none;
}

/* MINI SIDEBAR */
body.sidebar-mini .sidebar {
    width: var(--po-sidebar-mini);
    padding: 18px 10px;
}

body.sidebar-mini .sidebar-header {
    justify-content: center;
    margin-bottom: 16px;
}

body.sidebar-mini .sidebar-title,
body.sidebar-mini .open-nav,
body.sidebar-mini .orders-submenu {
    display: none;
}

body.sidebar-mini .sidebar-toggle {
    width: 44px;
    height: 44px;
    border-radius: 13px;
}

body.sidebar-mini .mini-nav {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    margin-top: 6px;
}

body.sidebar-mini .mini-link {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    text-decoration: none;
    transition: 0.18s ease;
}

body.sidebar-mini .mini-link:hover,
body.sidebar-mini .mini-link.active {
    background: rgba(255,255,255,0.45);
}

body.sidebar-mini .mini-link img {
    width: 24px;
    height: 24px;
    object-fit: contain;
    display: block;
}

/* ===== PAGE CONTENT ===== */
.page-header {
    margin-bottom: 20px;
}

.page-header h2 {
    margin: 0;
    font-size: 26px;
    font-weight: 800;
}

.page-header p {
    margin: 6px 0 0;
    font-size: 13px;
    color: var(--po-muted);
}

.po-box {
    background: var(--po-card);
    border-radius: 24px;
    padding: 24px;
    margin-bottom: 24px;
}

.po-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(75,59,42,0.15);
}

.po-title h3 {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
}

.po-title p {
    margin: 6px 0 0;
    font-size: 13px;
    color: var(--po-muted);
}

.status-group {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    width: fit-content;
}

.badge.received,
.badge.checked {
    background: #c8f2d2;
    color: #1f7a3d;
}

.badge.partially_received,
.badge.pending_review {
    background: #ffd6d6;
    color: #a94442;
}

.desktop-table-wrap {
    display: block;
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: rgba(255,255,255,0.35);
    border-radius: 16px;
    overflow: hidden;
}

th,
td {
    padding: 14px;
    text-align: left;
    font-size: 14px;
    vertical-align: top;
}

th {
    border-bottom: 1px solid rgba(75,59,42,0.12);
    color: #5f4a37;
    font-size: 13px;
}

tr:not(:last-child) td {
    border-bottom: 1px solid rgba(75,59,42,0.07);
}

tr:hover {
    background: rgba(255,255,255,0.22);
}

.qty-ok {
    color: #1f7a3d;
    font-weight: 700;
}

.qty-problem {
    color: #a94442;
    font-weight: 700;
}

.mobile-received-list {
    display: none;
}

.empty-box {
    background: var(--po-card);
    border-radius: 24px;
    padding: 24px;
    color: var(--po-muted);
}

/* ===== MOBILE ===== */
.mobile-top-toggle,
.mobile-bottom-nav,
.mobile-overlay,
.mobile-close-toggle {
    display: none;
}

@media screen and (max-width: 900px) {
    body {
        padding-top: 86px;
        padding-bottom: 88px;
    }

    .topbar {
        height: 86px;
        min-height: 86px;
        padding: 14px 18px;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 4px 18px rgba(75,59,42,0.08);
    }

    .topbar .menu,
    .menu {
        display: none;
    }

    .brand {
        flex: 1 1 auto;
        min-width: 0;
        justify-content: flex-start;
        gap: 10px;
    }

    .brand img {
        width: 50px;
        height: auto;
    }

    .brand h2 {
        font-size: 14px;
        white-space: normal;
        line-height: 1.15;
    }

    .mobile-top-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border: none;
        border-radius: 12px;
        background: transparent;
        padding: 0;
        margin: 0;
        cursor: pointer;
        flex: 0 0 auto;
    }

    .mobile-top-toggle img {
        width: 28px;
        height: 28px;
        object-fit: contain;
    }

    .page-layout {
        display: block;
        padding: 0;
        margin: 0;
        min-height: auto;
    }

    .content,
    body.sidebar-mini .content {
        margin-left: 0;
        padding: 26px 28px 28px;
        min-height: auto;
    }

    .container {
        padding: 0;
        margin: 0;
        width: 100%;
    }

    .sidebar {
        position: fixed;
        top: 86px;
        left: 0;
        bottom: 88px;
        width: min(82vw, 335px);
        min-height: auto;
        height: auto;
        padding: 18px 16px 24px;
        background: var(--po-sidebar-bg);
        overflow-y: auto;
        overflow-x: hidden;
        z-index: 1099;
        transform: translateX(-105%);
        transition: transform 0.25s ease;
        box-shadow: 8px 0 24px rgba(75,59,42,0.14);
        border-right: 1px solid rgba(75,59,42,0.10);
    }

    body.mobile-sidebar-open .sidebar {
        transform: translateX(0);
    }

    .mobile-overlay {
        position: fixed;
        inset: 86px 0 88px 0;
        background: rgba(0,0,0,0.28);
        z-index: 1098;
    }

    body.mobile-sidebar-open .mobile-overlay {
        display: block;
    }

    .sidebar-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 20px;
    }

    .sidebar-title,
    .sidebar-title-link {
        display: block;
        font-size: 18px;
        line-height: 1.25;
        margin-top: 22px;
    }

    .sidebar-toggle {
        display: none;
    }

    .mobile-close-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border: none;
        background: transparent;
        color: var(--po-brown);
        font-size: 34px;
        line-height: 1;
        padding: 0;
        cursor: pointer;
        flex: 0 0 auto;
    }

    .open-nav,
    body.sidebar-mini .open-nav {
        display: block;
    }

    .mini-nav {
        display: none;
    }

    .orders-submenu,
    .sidebar.orders-open .orders-submenu,
    body.sidebar-mini .orders-submenu {
        display: block;
        margin: 2px 0 18px 16px;
        padding-left: 18px;
        border-left: 2px solid rgba(138,98,59,0.30);
    }

    .side-pill {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px 18px;
        margin: 0 0 14px;
        border-radius: 18px;
        font-size: 16px;
        font-weight: 600;
    }

    .side-pill img {
        display: block;
        width: 21px;
        height: 21px;
        object-fit: contain;
        flex: 0 0 auto;
    }

    .orders-submenu .side-pill {
        background: transparent;
        border-radius: 15px;
        padding: 12px 14px;
        margin-bottom: 8px;
        font-size: 15px;
        font-weight: 600;
    }

    .orders-submenu .side-pill.active {
        background: rgba(255,255,255,0.72);
        color: var(--po-text);
    }

    .page-header {
        margin: 0 0 18px;
    }

    .page-header h2 {
        font-size: 32px;
        line-height: 1.12;
        font-weight: 800;
        margin: 0;
    }

    .page-header p {
        font-size: 15px;
        line-height: 1.45;
        margin: 8px 0 0;
    }

    .po-box {
        border-radius: 18px;
        padding: 16px;
        margin-bottom: 16px;
    }

    .po-header {
        display: block;
        padding-bottom: 14px;
        margin-bottom: 14px;
    }

    .po-title h3 {
        font-size: 21px;
        line-height: 1.2;
        margin: 0 0 7px;
    }

    .po-title p {
        font-size: 13px;
        line-height: 1.45;
        margin: 0;
    }

    .status-group {
        justify-content: flex-start;
        margin-top: 12px;
        gap: 8px;
    }

    .badge {
        font-size: 11px;
        padding: 6px 10px;
    }

    .desktop-table-wrap {
        display: none;
    }

    .mobile-received-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .mobile-received-card {
        background: rgba(255,255,255,0.46);
        border-radius: 14px;
        padding: 14px;
        color: var(--po-text);
    }

    .mobile-received-title {
        margin-bottom: 10px;
    }

    .mobile-received-title strong {
        display: block;
        font-size: 16px;
        line-height: 1.2;
        color: var(--po-text);
        margin-bottom: 3px;
        word-break: break-word;
    }

    .mobile-received-title span {
        display: block;
        font-size: 12px;
        color: var(--po-muted);
    }

    .mobile-received-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .mobile-received-meta div {
        background: rgba(255,255,255,0.36);
        border-radius: 12px;
        padding: 9px 10px;
    }

    .mobile-received-meta span {
        display: block;
        color: var(--po-muted);
        font-size: 11px;
        margin-bottom: 3px;
    }

    .mobile-received-meta strong {
        display: block;
        color: var(--po-text);
        font-size: 12px;
        word-break: break-word;
    }

    .mobile-bottom-nav {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        align-items: center;
        gap: 2px;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        height: 88px;
        padding: 8px 6px 12px;
        background: var(--po-topbar-bg);
        box-shadow: 0 -4px 18px rgba(75,59,42,0.08);
        z-index: 1200;
    }

    .mobile-bottom-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        min-height: 58px;
        text-decoration: none;
        color: var(--po-text);
        border-radius: 16px;
        padding: 6px 2px;
        font-size: 10px;
        font-weight: 500;
        background: transparent;
    }

    .mobile-bottom-item img {
        width: 22px;
        height: 22px;
        object-fit: contain;
    }

    .mobile-bottom-item.active {
        background: #a57b48;
        color: white;
    }

    .mobile-bottom-item.active img {
        filter: brightness(0) invert(1);
    }
}

@media print {
    .topbar,
    .sidebar,
    .mobile-bottom-nav {
        display: none;
    }

    body {
        padding-top: 0;
    }

    .content {
        margin-left: 0;
        padding: 0;
        background: white;
    }
}
</style>
</head>

<body>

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

            <button type="button" class="mobile-close-toggle" onclick="closeMobileSidebar()" aria-label="Close sidebar">
                &times;
            </button>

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
                <h2>Receiving Summary</h2>
                <p>Items received from purchase orders, grouped by PO number.</p>
            </div>

            <?php if (empty($poGroups)) { ?>

                <div class="empty-box">
                    No received purchase orders yet.
                </div>

            <?php } else { ?>

                <?php foreach ($poGroups as $po) { ?>

                    <div class="po-box">
                        <div class="po-header">
                            <div class="po-title">
                                <h3>
                                    PO #<?= (int)$po['po_id']; ?>
                                    <?= !empty($po['reference_no']) ? '- ' . htmlspecialchars($po['reference_no']) : ''; ?>
                                </h3>

                                <p>
                                    Supplier: <?= htmlspecialchars($po['supplier_name'] ?? '-'); ?> |
                                    Date: <?= !empty($po['order_date']) ? date('Y-m-d', strtotime($po['order_date'])) : '-'; ?>
                                </p>
                            </div>

                            <div class="status-group">
                                <span class="badge <?= htmlspecialchars($po['receiving_status']); ?>">
                                    Receive: <?= ucfirst(str_replace('_', ' ', $po['receiving_status'])); ?>
                                </span>

                                <span class="badge <?= htmlspecialchars($po['qc_status']); ?>">
                                    QC: <?= ucfirst(str_replace('_', ' ', $po['qc_status'])); ?>
                                </span>
                            </div>
                        </div>

                        <!-- DESKTOP TABLE -->
                        <div class="desktop-table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Category</th>
                                        <th>Ordered</th>
                                        <th>Arrived / Received</th>
                                        <th>Damaged</th>
                                        <th>Missing</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($po['items'] as $item) { ?>
                                        <tr>
                                            <td><?= htmlspecialchars($item['product_name'] ?? '-'); ?></td>
                                            <td><?= htmlspecialchars($item['category'] ?? '-'); ?></td>
                                            <td><?= (int)$item['quantity']; ?></td>
                                            <td class="qty-ok"><?= (int)$item['received_quantity']; ?></td>

                                            <td class="<?= (int)$item['damaged_quantity'] > 0 ? 'qty-problem' : ''; ?>">
                                                <?= (int)$item['damaged_quantity']; ?>
                                            </td>

                                            <td class="<?= (int)$item['missing_quantity'] > 0 ? 'qty-problem' : ''; ?>">
                                                <?= (int)$item['missing_quantity']; ?>
                                            </td>

                                            <td>
                                                <?= !empty($item['receiving_notes']) ? htmlspecialchars($item['receiving_notes']) : '-'; ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- MOBILE CARD LIST -->
                        <div class="mobile-received-list">
                            <?php foreach ($po['items'] as $item) { ?>
                                <div class="mobile-received-card">
                                    <div class="mobile-received-title">
                                        <strong><?= htmlspecialchars($item['product_name'] ?? '-'); ?></strong>
                                        <span><?= htmlspecialchars($item['category'] ?? '-'); ?></span>
                                    </div>

                                    <div class="mobile-received-meta">
                                        <div>
                                            <span>Ordered</span>
                                            <strong><?= (int)$item['quantity']; ?></strong>
                                        </div>

                                        <div>
                                            <span>Received</span>
                                            <strong class="qty-ok"><?= (int)$item['received_quantity']; ?></strong>
                                        </div>

                                        <div>
                                            <span>Damaged</span>
                                            <strong class="<?= (int)$item['damaged_quantity'] > 0 ? 'qty-problem' : ''; ?>">
                                                <?= (int)$item['damaged_quantity']; ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span>Missing</span>
                                            <strong class="<?= (int)$item['missing_quantity'] > 0 ? 'qty-problem' : ''; ?>">
                                                <?= (int)$item['missing_quantity']; ?>
                                            </strong>
                                        </div>

                                        <div style="grid-column: 1 / -1;">
                                            <span>Notes</span>
                                            <strong>
                                                <?= !empty($item['receiving_notes']) ? htmlspecialchars($item['receiving_notes']) : '-'; ?>
                                            </strong>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>

                    </div>

                <?php } ?>

            <?php } ?>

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
    if (window.innerWidth <= 900) {
        document.body.classList.add('mobile-sidebar-open');
    }
}

function closeMobileSidebar() {
    if (window.innerWidth <= 900) {
        document.body.classList.remove('mobile-sidebar-open');
    }
}

function togglePurchaseSidebar() {
    if (window.innerWidth <= 900) {
        openMobileSidebar();
        return;
    }

    const mini = document.body.classList.toggle('sidebar-mini');

    try {
        localStorage.setItem('poSidebarMini', mini ? '1' : '0');
    } catch (e) {}
}

window.addEventListener('resize', function () {
    if (window.innerWidth > 900) {
        document.body.classList.remove('mobile-sidebar-open');
    }
});
</script>

</body>
</html>