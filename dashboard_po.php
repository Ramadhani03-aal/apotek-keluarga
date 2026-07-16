<?php
include "db.php";
include 'driver_block.php';

/* ===== SUMMARY CARDS ===== */
$total_po_query = mysqli_query($conn, "SELECT COUNT(*) AS total_po FROM purchase_orders");
$total_po = mysqli_fetch_assoc($total_po_query)['total_po'];

$pending_po_query = mysqli_query($conn, "SELECT COUNT(*) AS pending_po FROM purchase_orders WHERE po_status = 'open'");
$pending_po = mysqli_fetch_assoc($pending_po_query)['pending_po'];

$received_po_query = mysqli_query($conn, "SELECT COUNT(*) AS received_po FROM purchase_orders WHERE receiving_status = 'received'");
$received_po = mysqli_fetch_assoc($received_po_query)['received_po'];

$on_way_query = mysqli_query($conn, "SELECT COUNT(*) AS on_way FROM purchase_orders WHERE shipment_status = 'on_the_way'");
$on_way_orders = mysqli_fetch_assoc($on_way_query)['on_way'];

/* ===== PAYMENT SUMMARY ===== */
$unpaid_payment_query = mysqli_query($conn, "
    SELECT COUNT(*) AS unpaid_payment
    FROM purchase_orders
    WHERE qc_status = 'checked'
    AND payment_status != 'paid'
");
$unpaid_payment = mysqli_fetch_assoc($unpaid_payment_query)['unpaid_payment'];

$paid_payment_query = mysqli_query($conn, "
    SELECT COUNT(*) AS paid_payment
    FROM purchase_orders
    WHERE payment_status = 'paid'
");
$paid_payment = mysqli_fetch_assoc($paid_payment_query)['paid_payment'];

$overdue_payment_query = mysqli_query($conn, "
    SELECT COUNT(*) AS overdue_payment
    FROM purchase_orders
    WHERE qc_status = 'checked'
    AND payment_status != 'paid'
    AND payment_due_date IS NOT NULL
    AND payment_due_date < CURDATE()
");
$overdue_payment = mysqli_fetch_assoc($overdue_payment_query)['overdue_payment'];

/* ===== MONTHLY SPENDING ===== */
$spending_query = mysqli_query($conn, "
    SELECT
        DATE_FORMAT(order_date, '%Y-%m') AS month,
        SUM(total_amount) AS total
    FROM purchase_orders
    WHERE total_amount IS NOT NULL
    GROUP BY DATE_FORMAT(order_date, '%Y-%m')
    ORDER BY month ASC
");

$months = [];
$monthly_totals = [];

while ($row = mysqli_fetch_assoc($spending_query)) {
    $months[] = $row['month'];
    $monthly_totals[] = (float)$row['total'];
}

/* ===== MOST PURCHASED MEDICINES ===== */
$top_items_query = mysqli_query($conn, "
    SELECT
        inv.product_name,
        SUM(pod.quantity) AS total_qty
    FROM purchase_order_details pod
    LEFT JOIN inventory inv ON pod.inventory_id = inv.id
    GROUP BY pod.inventory_id
    ORDER BY total_qty DESC
    LIMIT 5
");

$item_names = [];
$item_qty = [];

while ($row = mysqli_fetch_assoc($top_items_query)) {
    $item_names[] = $row['product_name'] ?? 'Unknown';
    $item_qty[] = (int)$row['total_qty'];
}

/* ===== RECENT PURCHASE ORDERS ===== */
$recent_po = mysqli_query($conn, "
    SELECT
        po.id,
        po.order_date,
        po.po_status,
        s.name AS supplier_name
    FROM purchase_orders po
    LEFT JOIN suppliers s ON po.supplier_id = s.id
    ORDER BY po.id DESC
    LIMIT 5
");

/* ===== SIDEBAR ACTIVE LOGIC ===== */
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
<title>Purchasing Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
* {
    box-sizing: border-box;
}

:root {
    --po-topbar-h: 112px;
    --po-sidebar-open: 250px;
    --po-sidebar-mini: 74px;
    --po-topbar-bg: #c8b79e;
    --po-sidebar-bg: #c8b79e;
    --po-text: #4b3b2a;
    --po-muted: #6f5b47;
    --po-brown: #8a623b;
    --po-brown-dark: #6f4d2a;
    --po-soft: rgba(255,255,255,0.42);
    --po-card: rgba(230,216,195,0.88);
}

html,
body {
    margin: 0;
    min-height: 100%;
    overflow-x: hidden;
}

body {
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
    padding: 16px 36px !important;
    background: var(--po-topbar-bg) !important;
    border-bottom: none !important;
    z-index: 1200 !important;
    box-shadow: 0 4px 18px rgba(75,59,42,0.08) !important;
}

.brand {
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
}

.brand img {
    width: 78px !important;
    height: auto !important;
    object-fit: contain !important;
}

.brand h2 {
    margin: 0 !important;
    font-family: 'Playfair Display', serif !important;
    font-size: 24px !important;
    font-weight: 700 !important;
    color: var(--po-text) !important;
    white-space: nowrap !important;
}

.menu {
    display: flex !important;
    align-items: center !important;
    gap: 28px !important;
    justify-content: flex-end !important;
}

.menu-item {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 74px !important;
    padding: 12px 10px !important;
    gap: 6px !important;
    border-radius: 22px !important;
    color: var(--po-text) !important;
    text-decoration: none !important;
    font-weight: 500 !important;
    background: transparent !important;
    cursor: pointer !important;
    transition: 0.25s ease !important;
}

.menu-item img {
    width: 24px !important;
    height: 24px !important;
    object-fit: contain !important;
}

.menu-item p,
.menu-item span {
    margin: 0 !important;
    font-size: 14px !important;
    line-height: 1.1 !important;
    font-weight: 500 !important;
}

.menu-item:hover {
    background: #b8a589 !important;
    transform: translateY(-2px) !important;
}

.menu-item.active {
    background: #b8a589 !important;
    border-radius: 22px !important;
    transform: scale(1.03) !important;
}

/* ===== MAIN LAYOUT ===== */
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

.container {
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
    padding: 20px 15px 24px !important;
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
    padding: 18px 20px !important;
    margin: 0 0 18px !important;
    border-radius: 22px !important;
    text-decoration: none !important;
    color: var(--po-text) !important;
    background: #d9cfc0 !important;
    border: none !important;
    box-shadow: none !important;
    font-size: 16px !important;
    font-weight: 500 !important;
    line-height: 1.2 !important;
    transition: .3s ease !important;
    box-sizing: border-box !important;
}

.side-pill img {
    display: none !important;
    width: 22px !important;
    height: 22px !important;
    object-fit: contain !important;
}

.side-pill:hover {
    background: #d9cfc0 !important;
    transform: translateX(4px) !important;
}

.side-pill.main-active,
.side-pill.active-main {
    background: linear-gradient(90deg,#6a4320,#5b3416) !important;
    color: white !important;
    font-weight: 600 !important;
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
    padding: 14px 16px !important;
    margin-bottom: 10px !important;
    border-radius: 18px !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    background: #d9cfc0 !important;
}

.orders-submenu .side-pill.active {
    background: rgba(255,255,255,0.75) !important;
    font-weight: 600 !important;
}

.mini-nav {
    display: none !important;
}

/* ===== MINI SIDEBAR ===== */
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

/* ===== DASHBOARD CONTENT ===== */
.page-header {
    margin-bottom: 20px;
}

.page-header h2 {
    margin: 0;
    font-size: 24px;
}

.page-header p {
    margin: 6px 0 0;
    font-size: 13px;
    color: #6f5b47;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}

.card-link {
    text-decoration: none;
    color: inherit;
}

.summary-card {
    background: rgba(230,216,195,0.88);
    border-radius: 20px;
    padding: 20px;
    transition: 0.25s ease;
    min-height: 115px;
}

.summary-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 18px rgba(75,59,42,0.10);
}

.summary-label {
    font-size: 13px;
    color: #6f5b47;
    margin-bottom: 10px;
}

.summary-value {
    font-size: 32px;
    font-weight: 700;
    color: #4b3b2a;
}

.summary-sub {
    margin-top: 8px;
    font-size: 12px;
    color: #816954;
}

.content-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 24px;
    align-items: start !important;
}

.section-box {
    background: rgba(230,216,195,0.88);
    border-radius: 24px;
    padding: 24px;
    height: auto !important;
    align-self: start !important;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.section-header h3 {
    margin: 0;
    font-size: 20px;
}

.small-link {
    text-decoration: none;
    font-size: 13px;
    color: #7a5a3a;
    font-weight: 600;
}

.small-link:hover {
    text-decoration: underline;
}

.analytics-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 20px;
    align-items: start !important;
}

.chart-card {
    position: relative;
    background: rgba(255,255,255,0.35);
    border-radius: 18px;
    padding: 18px;
    height: 330px !important;
    min-height: 330px !important;
    max-height: 330px !important;
    overflow: hidden !important;
}

.chart-card h4 {
    margin: 0 0 14px;
    font-size: 16px;
}

.chart-card canvas {
    width: 100% !important;
    height: 260px !important;
    max-height: 260px !important;
    display: block !important;
}

#topMedicineChart {
    height: 240px !important;
    max-height: 240px !important;
}

.empty-chart {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 240px;
    text-align: center;
    color: #6f5b47;
    font-size: 14px;
    background: rgba(255,255,255,0.18);
    border-radius: 14px;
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

.badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
}

.badge-open {
    background: #f8e7b8;
    color: #946200;
}

.badge-released {
    background: #dcecff;
    color: #2964a3;
}

.badge-closed {
    background: #d7f0dc;
    color: #2d7a3e;
}

.badge-cancelled {
    background: #f3d5d5;
    color: #a94442;
}

.badge-hold {
    background: #e5e5e5;
    color: #555;
}

.quick-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-top: 24px;
}

.quick-card {
    background: rgba(230,216,195,0.88);
    border-radius: 20px;
    padding: 22px;
    text-decoration: none;
    color: #4b3b2a;
    transition: 0.25s ease;
}

.quick-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 18px rgba(75,59,42,0.10);
}

.quick-card h4 {
    margin: 0 0 8px;
    font-size: 18px;
}

.quick-card p {
    margin: 0;
    font-size: 13px;
    color: #6f5b47;
}

.empty-text {
    font-size: 14px;
    color: #6f5b47;
    padding: 8px 0;
}

.mobile-top-toggle,
.mobile-bottom-nav,
.mobile-overlay,
.mobile-close-toggle {
    display: none !important;
}

/* ===== RESPONSIVE DESKTOP/TABLET ===== */
@media (max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }

    .content-grid,
    .analytics-grid {
        grid-template-columns: 1fr;
    }
}

/* ===== MOBILE ===== */
@media screen and (max-width:768px) {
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
        height: 86px !important;
        min-height: 86px !important;
        padding: 14px 18px !important;
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 12px !important;
    }

    .brand {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        justify-content: flex-start !important;
        gap: 10px !important;
    }

    .brand img {
        width: 50px !important;
    }

    .brand h2 {
        font-size: 14px !important;
        white-space: normal !important;
        line-height: 1.15 !important;
    }

    .menu {
        display: none !important;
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
        top: 86px !important;
        left: 0 !important;
        bottom: 88px !important;
        width: min(78vw, 335px) !important;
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

    .sidebar-title {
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

    .open-nav {
        display: block !important;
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

    .orders-submenu {
        display: block !important;
        margin: 2px 0 18px 16px !important;
        padding-left: 18px !important;
        border-left: 2px solid rgba(138,98,59,0.30) !important;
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
    }

    .mini-nav {
        display: none !important;
    }

    .content,
    body.sidebar-mini .content {
        margin-left: 0 !important;
        padding: 16px 14px 20px !important;
    }

    .container {
        padding: 0 !important;
    }

    .page-header {
        margin-bottom: 16px !important;
    }

    .page-header h2 {
        font-size: 22px !important;
        margin-bottom: 6px !important;
    }

    .page-header p {
        font-size: 12px !important;
        line-height: 1.35 !important;
        max-width: 250px !important;
    }

    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px !important;
        margin-bottom: 16px !important;
    }

    .summary-card {
        padding: 14px !important;
        min-height: 136px !important;
        border-radius: 18px !important;
    }

    .summary-label {
        font-size: 11px !important;
        margin-bottom: 8px !important;
    }

    .summary-value {
        font-size: 24px !important;
        line-height: 1 !important;
        margin-bottom: 6px !important;
    }

    .summary-sub {
        font-size: 11px !important;
        line-height: 1.3 !important;
    }

    .content-grid,
    .analytics-grid,
    .quick-actions {
        grid-template-columns: 1fr !important;
        gap: 14px !important;
    }

    .section-box,
    .quick-card {
        padding: 16px !important;
        border-radius: 20px !important;
    }

    .section-header h3 {
        font-size: 18px !important;
    }

    .chart-card {
        height: 230px !important;
        min-height: 230px !important;
        max-height: 230px !important;
        padding: 12px !important;
        border-radius: 14px !important;
        overflow: hidden !important;
    }

    .chart-card h4 {
        font-size: 12px !important;
        margin: 0 0 8px !important;
        line-height: 1.2 !important;
    }

    .chart-card canvas {
        width: 100% !important;
        height: 175px !important;
        max-height: 175px !important;
        display: block !important;
    }

    #topMedicineChart {
        height: 165px !important;
        max-height: 165px !important;
    }

    .empty-chart {
        height: 165px !important;
        font-size: 12px !important;
    }

    table {
        min-width: 620px !important;
    }

    .section-box {
        overflow-x: auto !important;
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

@media screen and (max-width:390px) {
    .cards {
        grid-template-columns: 1fr !important;
    }

    .chart-card {
        height: 205px !important;
        min-height: 205px !important;
        max-height: 205px !important;
    }

    .chart-card canvas {
        height: 145px !important;
        max-height: 145px !important;
    }

    #topMedicineChart {
        height: 135px !important;
        max-height: 135px !important;
    }
}

@media print {
    .topbar,
    .sidebar,
    .mobile-bottom-nav {
        display: none !important;
    }

    body {
        padding-top: 0 !important;
    }

    .content {
        margin-left: 0 !important;
        padding: 0 !important;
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
                <img src="icon/box.png" alt="Summary">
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
                <img src="icon/box.png" alt="Summary">
            </a>
        </nav>
    </aside>

    <div class="content">
        <div class="container">

            <div class="page-header">
                <h2>Dashboard</h2>
                <p>Overview of purchase orders, spending analytics, and quick actions.</p>
            </div>

            <!-- TOP CARDS -->
            <div class="cards">
                <a href="purchase_orders_po.php" class="card-link">
                    <div class="summary-card">
                        <div class="summary-label">Total Purchase Orders</div>
                        <div class="summary-value"><?= $total_po; ?></div>
                        <div class="summary-sub">Click to view all POs</div>
                    </div>
                </a>

                <a href="purchase_orders_po.php?filter=open" class="card-link">
                    <div class="summary-card">
                        <div class="summary-label">Pending Orders</div>
                        <div class="summary-value"><?= $pending_po; ?></div>
                        <div class="summary-sub">Current open purchase orders</div>
                    </div>
                </a>

                <a href="purchase_orders_po.php?filter=progress" class="card-link">
                    <div class="summary-card">
                        <div class="summary-label">Received Orders</div>
                        <div class="summary-value"><?= $received_po; ?></div>
                        <div class="summary-sub">Orders already received</div>
                    </div>
                </a>

                <a href="purchase_orders_po.php?filter=progress" class="card-link">
                    <div class="summary-card">
                        <div class="summary-label">Shipped / On The Way Orders</div>
                        <div class="summary-value"><?= $on_way_orders; ?></div>
                        <div class="summary-sub">Orders currently being delivered</div>
                    </div>
                </a>
            </div>

            <div class="content-grid">

                <!-- PURCHASE ANALYTICS -->
                <div class="section-box">
                    <div class="section-header">
                        <h3>Purchase Analytics</h3>
                        <a href="purchase_orders_po.php" class="small-link">View Orders</a>
                    </div>

                    <div class="analytics-grid">
                        <div class="chart-card">
                            <h4>Monthly Spending</h4>

                            <?php if (count($months) > 0 && count($monthly_totals) > 0) { ?>
                                <canvas id="monthlySpendingChart"></canvas>
                            <?php } else { ?>
                                <div class="empty-chart">No monthly spending data yet.</div>
                            <?php } ?>
                        </div>

                        <div class="chart-card">
                            <h4>Most Purchased Medicines</h4>

                            <?php if (count($item_names) > 0 && count($item_qty) > 0) { ?>
                                <canvas id="topMedicineChart"></canvas>
                            <?php } else { ?>
                                <div class="empty-chart">No purchased medicine data yet.</div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <!-- RECENT PURCHASE ORDERS -->
                <div class="section-box">
                    <div class="section-header">
                        <h3>Recent Purchase Orders</h3>
                        <a href="purchase_orders_po.php" class="small-link">View All</a>
                    </div>

                    <?php if (mysqli_num_rows($recent_po) > 0) { ?>
                        <table>
                            <tr>
                                <th>PO ID</th>
                                <th>Supplier</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>

                            <?php while($po = mysqli_fetch_assoc($recent_po)) { ?>
                                <tr onclick="window.location='view_po.php?id=<?= $po['id']; ?>'" style="cursor:pointer;">
                                    <td>#<?= $po['id']; ?></td>
                                    <td><?= htmlspecialchars($po['supplier_name'] ?? '-'); ?></td>
                                    <td><?= !empty($po['order_date']) ? date('Y-m-d', strtotime($po['order_date'])) : '-'; ?></td>
                                    <td>
                                        <span class="badge badge-<?= htmlspecialchars($po['po_status']); ?>">
                                            <?= ucfirst(str_replace('_', ' ', $po['po_status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php } ?>
                        </table>
                    <?php } else { ?>
                        <div class="empty-text">No purchase orders created yet.</div>
                    <?php } ?>
                </div>

            </div>

            <!-- QUICK ACTIONS -->
            <div class="quick-actions">
                <a href="create_po.php" class="quick-card">
                    <h4>+ Create Purchase Order</h4>
                    <p>Create a new purchase order header and continue the procurement process.</p>
                </a>

                <a href="add_supplier_po.php" class="quick-card">
                    <h4>+ Add Supplier</h4>
                    <p>Add a new supplier into the system for future purchase orders.</p>
                </a>
            </div>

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
const monthlyLabels = <?= json_encode($months); ?>;
const monthlyData = <?= json_encode($monthly_totals); ?>;

if (document.getElementById('monthlySpendingChart')) {
    new Chart(document.getElementById('monthlySpendingChart'), {
        type: 'line',
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: 'Monthly Spending (Rp)',
                data: monthlyData,
                borderWidth: 3,
                tension: 0.35,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

const itemLabels = <?= json_encode($item_names); ?>;
const itemData = <?= json_encode($item_qty); ?>;

if (document.getElementById('topMedicineChart')) {
    new Chart(document.getElementById('topMedicineChart'), {
        type: 'pie',
        data: {
            labels: itemLabels,
            datasets: [{
                data: itemData
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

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