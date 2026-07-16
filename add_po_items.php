<?php
include "db.php";
if (!isset($_GET['id'])) {
    header("Location: purchase_orders_po.php");
    exit;
}

$po_id = $_GET['id'];
$po_query = mysqli_query($conn, "
    SELECT po.*, s.name AS supplier_name
    FROM purchase_orders po
    LEFT JOIN suppliers s ON po.supplier_id = s.id
    WHERE po.id = '$po_id'
");

$po = mysqli_fetch_assoc($po_query);
if (!$po) {
    header("Location: purchase_orders_po.php");
    exit;
}

if ($po['po_status'] == 'closed') {
    header("Location: purchase_orders_po.php");
    exit;
}

$safe_stock = 10;
$inventory_query = mysqli_query($conn, "
    SELECT id, product_name, category, stock, stock_limit, price
    FROM inventory
    ORDER BY category ASC, product_name ASC

");

function recalculatePoTotal($conn, $po_id) {
    $po_id = (int)$po_id;
    $total_query = mysqli_query($conn, "
        SELECT SUM(subtotal) AS grand_total
        FROM purchase_order_details
        WHERE purchase_order_id = '$po_id'
    ");

    $total_data = mysqli_fetch_assoc($total_query);
    $grand_total = $total_data['grand_total'] ? $total_data['grand_total'] : 0;
    mysqli_query($conn, "

        UPDATE purchase_orders
        SET total_amount = '$grand_total'
        WHERE id = '$po_id'
    ");
}

function addOrUpdatePoItem($conn, $po_id, $inventory_id, $quantity, $purchase_price) {
    $po_id = (int)$po_id;
    $inventory_id = (int)$inventory_id;
    $quantity = (int)$quantity;
    $purchase_price = (float)$purchase_price;
    if ($inventory_id <= 0 || $quantity <= 0 || $purchase_price < 0) {
        return false;
    }

    $existing_query = mysqli_query($conn, "

        SELECT id, quantity
        FROM purchase_order_details
        WHERE purchase_order_id = '$po_id'
        AND inventory_id = '$inventory_id'
        LIMIT 1
    ");

    if ($existing = mysqli_fetch_assoc($existing_query)) {
        $detail_id = (int)$existing['id'];
        $new_quantity = (int)$existing['quantity'] + $quantity;
        $new_subtotal = $new_quantity * $purchase_price;
        mysqli_query($conn, "

            UPDATE purchase_order_details
            SET quantity = '$new_quantity',
                purchase_price = '$purchase_price',
                subtotal = '$new_subtotal'
            WHERE id = '$detail_id'
            AND purchase_order_id = '$po_id'
        ");

    } else {

        $subtotal = $quantity * $purchase_price;
        mysqli_query($conn, "
            INSERT INTO purchase_order_details
            (purchase_order_id, inventory_id, quantity, purchase_price, subtotal)
            VALUES
            ('$po_id', '$inventory_id', '$quantity', '$purchase_price', '$subtotal')
        ");
    }

    recalculatePoTotal($conn, $po_id);
    return true;
}

if (isset($_POST['auto_add_recommendation'])) {
    $inventory_id = (int)($_POST['inventory_id'] ?? 0);
    $quantity = (int)($_POST['suggested_quantity'] ?? 0);
    $purchase_price = (float)($_POST['purchase_price'] ?? 0);
    if (addOrUpdatePoItem($conn, $po_id, $inventory_id, $quantity, $purchase_price)) {
        header("Location: add_po_items.php?id=" . $po_id . "&recommended=1");
        exit;
    }

}

if (isset($_POST['auto_add_all_recommendations'])) {
    $recommendation_query = mysqli_query($conn, "
        SELECT id, stock, stock_limit, price
        FROM inventory
        WHERE stock < IF(stock_limit > 0, stock_limit, '$safe_stock')
    ");

    while ($rec = mysqli_fetch_assoc($recommendation_query)) {
        $target_stock = ((int)$rec['stock_limit'] > 0) ? (int)$rec['stock_limit'] : $safe_stock;
        $suggested_quantity = $target_stock - (int)$rec['stock'];
        if ($suggested_quantity > 0) {
            addOrUpdatePoItem($conn, $po_id, (int)$rec['id'], $suggested_quantity, (float)$rec['price']);
        }

    }

    header("Location: add_po_items.php?id=" . $po_id . "&recommended_all=1");
    exit;
}

if (isset($_POST['save_item'])) {
    $inventory_id = (int)($_POST['inventory_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $purchase_price = (float)($_POST['purchase_price'] ?? 0);
    if (addOrUpdatePoItem($conn, $po_id, $inventory_id, $quantity, $purchase_price)) {
        header("Location: add_po_items.php?id=" . $po_id);
        exit;
    }

}

if (isset($_GET['delete_detail'])) {
    $detail_id = $_GET['delete_detail'];
    mysqli_query($conn, "
        DELETE FROM purchase_order_details
        WHERE id = '$detail_id' AND purchase_order_id = '$po_id'

    ");
    recalculatePoTotal($conn, $po_id);
    header("Location: add_po_items.php?id=" . $po_id . "&deleted=1");
    exit;
}

if (isset($_GET['delete_all'])) {
    mysqli_query($conn, "
        DELETE FROM purchase_order_details
        WHERE purchase_order_id = '$po_id'
    ");

    recalculatePoTotal($conn, $po_id);
    header("Location: add_po_items.php?id=" . $po_id . "&deleted_all=1");
    exit;
}

$detail_query = mysqli_query($conn, "

    SELECT
        pod.id,
        pod.quantity,
        pod.purchase_price,
        pod.subtotal,
        i.product_name,
        i.category
    FROM purchase_order_details pod
    LEFT JOIN inventory i ON pod.inventory_id = i.id
    WHERE pod.purchase_order_id = '$po_id'
    ORDER BY pod.id DESC
");

$current_total_query = mysqli_query($conn, "
    SELECT total_amount
    FROM purchase_orders
    WHERE id = '$po_id'
");

$current_total = mysqli_fetch_assoc($current_total_query);
$total_amount = $current_total['total_amount'] ? $current_total['total_amount'] : 0;

$inventory_items = [];
$low_stock_items = [];
$categories = [];
while ($item = mysqli_fetch_assoc($inventory_query)) {
    $item['stock'] = (int)($item['stock'] ?? 0);
    $item['stock_limit'] = (int)($item['stock_limit'] ?? 0);
    $item['target_stock'] = $item['stock_limit'] > 0 ? $item['stock_limit'] : $safe_stock;
    $item['suggested_quantity'] = max(0, $item['target_stock'] - $item['stock']);
    $inventory_items[] = $item;
    if ($item['suggested_quantity'] > 0) {
        $low_stock_items[] = $item;
    }

    if (!empty($item['category']) && !in_array($item['category'], $categories)) {
        $categories[] = $item['category'];
    }

}

sort($categories);
?>

<!DOCTYPE html>

<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add PO Items</title>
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
            flex-direction:column;
            align-items:center;
            gap:4px;
            text-decoration:none;
            color:#4b3b2a;
            font-size:11px;
            padding:8px 10px;
            border-radius:12px;
            transition:all 0.25s ease;
            min-width:70px;
        }

        .menu-item img {
            width:22px;
            transition:0.25s ease;
        }

        .menu-item span {
            font-size:11px;
            text-align:center;
        }

        .menu-item:hover {
            background:rgba(75, 59, 42, 0.15);
            transform:translateY(-2px);
        }

        .menu-item:hover img {
            filter:brightness(0.6);
            transform:scale(1.1);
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

        .content-grid {
            display:grid;
            grid-template-columns:1.5fr 1fr;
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

        .info-grid {
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:14px 18px;
        }

        .info-item {
            display:flex;
            flex-direction:column;
            background:rgba(255,255,255,0.35);
            border-radius:12px;
            padding:12px 14px;
        }

        .info-label {
            font-size:12px;
            color:#7a6551;
            margin-bottom:5px;
        }

        .info-value {
            font-size:14px;
            font-weight:600;
            color:#4b3b2a;
        }

        .toolbar {
            display:flex;
            flex-direction:column;
            gap:14px;
            margin-bottom:16px;
        }

        .search-box input {
            width:100%;
            padding:12px 14px;
            border-radius:14px;
            border:1px solid rgba(75,59,42,0.15);
            background:rgba(255,255,255,0.60);
            font-family:'Segoe UI';
            font-size:14px;
            color:#4b3b2a;
            outline:none;
        }

        .category-filters {
            display:flex;
            flex-wrap:wrap;
            gap:10px;
        }

        .filter-btn {
            padding:8px 14px;
            border:none;
            border-radius:999px;
            background:rgba(255,255,255,0.55);
            color:#4b3b2a;
            cursor:pointer;
            font-size:13px;
            transition:0.2s;
        }

        .filter-btn.active,

        .filter-btn:hover {
            background:#7a5a3a;
            color:white;
        }

        .medicine-list {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:14px;
            max-height:360px;
            overflow-y:auto;
            padding-right:4px;
        }

        .medicine-card {
            background:rgba(255,255,255,0.45);
            border:1px solid transparent;
            border-radius:16px;
            padding:14px;
            cursor:pointer;
            transition:0.2s ease;
        }

        .medicine-card:hover {
            transform:translateY(-2px);
            border-color:rgba(122,90,58,0.25);
            box-shadow:0 6px 14px rgba(75,59,42,0.08);
        }

        .medicine-card.selected {
            border-color:#7a5a3a;
            background:rgba(255,255,255,0.70);
            box-shadow:0 0 0 3px rgba(122,90,58,0.12);
        }

        .medicine-name {
            font-size:15px;
            font-weight:600;
            margin-bottom:6px;
            color:#3f3125;
        }

        .medicine-category {
            display:inline-block;
            font-size:12px;
            padding:4px 10px;
            border-radius:999px;
            background:#eee4d8;
            color:#6b5540;
            margin-bottom:8px;
        }

        .medicine-price {
            font-size:14px;
            color:#6f5b47;
            font-weight:600;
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

        .form-group input {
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

        .form-note {
            font-size:12px;
            color:#75614d;
            margin-top:6px;
        }

        .subtotal-box {
            background:rgba(255,255,255,0.35);
            border-radius:12px;
            padding:12px 14px;
            font-size:14px;
            font-weight:600;
            color:#4b3b2a;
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
        }

        th {
            border-bottom:1px solid rgba(75,59,42,0.12);
            color:#5f4a37;
            font-size:13px;
        }

        tr:not(:last-child) td {
            border-bottom:1px solid rgba(75,59,42,0.07);
        }

        .total-box {
            background:rgba(255,255,255,0.35);
            border-radius:14px;
            padding:16px;
        }

        .total-box p {
            margin:0 0 8px;
            font-size:13px;
            color:#6f5b47;
        }

        .total-box h3 {
            margin:0;
            font-size:28px;
            color:#4b3b2a;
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

        .btn-back {
            background:#d8d0c5;
            color:#3f3125;
        }

        .btn-delete {
            padding:7px 12px;
            border:none;
            border-radius:12px;
            text-decoration:none;
            font-size:12px;
            font-weight:600;
            background:#a94442;
            color:white;
            cursor:pointer;
        }

        .card-header-row {
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:14px;
            margin-bottom:16px;
        }

        .card-header-row h4 {
            margin:0;
        }

        .btn-delete-all {
            padding:9px 14px;
            border:none;
            border-radius:14px;
            background:#a94442;
            color:white;
            cursor:pointer;
            font-size:13px;
            font-weight:700;
            white-space:nowrap;
        }

        .btn-delete-all:hover {
            background:#8f3432;
        }

        .actions {
            display:flex;
            justify-content:space-between;
            margin-top:24px;
        }

        .message {
            background:rgba(215,240,220,0.9);
            color:#2d7a3e;
            padding:12px 14px;
            border-radius:12px;
            margin-bottom:16px;
            font-size:14px;
        }

        .recommendation-header {
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:16px;
            margin-bottom:14px;
        }

        .recommendation-header h4 {
            margin:0 0 6px;
        }

        .recommendation-header p {
            margin:0;
            font-size:13px;
            color:#6f5b47;
            line-height:1.4;
        }

        .btn-auto-all {
            background:#2d7a3e;
            color:white;
            white-space:nowrap;
        }

        .btn-auto-all:hover {
            background:#236532;
        }

        .recommendation-table input[type="number"] {
            width:82px;
            padding:8px 10px;
            border-radius:10px;
            border:1px solid rgba(75,59,42,0.15);
            background:rgba(255,255,255,0.65);
            font-family:'Segoe UI';
            color:#4b3b2a;
            outline:none;
        }

        .stock-warning {
            color:#a94442;
            font-weight:700;
        }

        .stock-target {
            color:#2d7a3e;
            font-weight:700;
        }

        .btn-small-add {
            padding:8px 12px;
            border:none;
            border-radius:12px;
            background:#7a5a3a;
            color:white;
            cursor:pointer;
            font-size:12px;
        }

        .btn-small-add:hover {
            background:#65472b;
        }

        .low-stock-card {
            position: relative;
            overflow: visible;
        }

        .blink-alert {
            position: absolute;
            top: 12px;
            right: 14px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #a94442;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 15px;
            animation: blinkImportant 1s infinite;
            box-shadow: 0 0 0 rgba(169,68,66,0.45);
        }

        @keyframes blinkImportant {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(169,68,66,0.45);
            }

            50% {
                opacity: 0.45;
                transform: scale(1.12);
                box-shadow: 0 0 0 7px rgba(169,68,66,0);
            }

        }

        .compact-alert-header {
            padding-right: 34px;
        }

        .low-stock-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 390px;
            overflow-y: auto;
            padding-right: 4px;
        }

        .low-stock-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: rgba(255,255,255,0.35);
            border-radius: 14px;
            padding: 12px;
        }

        .low-stock-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .low-stock-info strong {
            font-size: 14px;
            color: #3f3125;
        }

        .low-stock-info span,

        .low-stock-info small {
            font-size: 12px;
            color: #6f5b47;
        }

        .low-stock-action {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .low-stock-action input[type="number"] {
            width: 72px;
            padding: 8px 9px;
            border-radius: 10px;
            border: 1px solid rgba(75,59,42,0.15);
            background: rgba(255,255,255,0.65);
            font-family: 'Segoe UI';
            color: #4b3b2a;
            outline: none;
        }

        .empty-text,

        .empty-result {
            font-size:14px;
            color:#6f5b47;
            padding:8px 0;
        }

        .hidden {
            display:none;
        }

        /* ===== CUSTOM DELETE POPUP ===== */

        .popup-overlay {
            display:none;
            position:fixed;
            inset:0;
            background:rgba(0,0,0,0.35);
            justify-content:center;
            align-items:center;
            z-index:9999;
        }

        .popup-box {
            background:rgba(230,216,195,0.96);
            padding:28px;
            border-radius:22px;
            width:360px;
            text-align:center;
            box-shadow:0 8px 25px rgba(0,0,0,0.2);
            color:#4b3b2a;
        }

        .popup-box h3 {
            margin:0 0 10px;
        }

        .popup-box p {
            font-size:14px;
            color:#6f5b47;
            margin-bottom:22px;
        }

        .popup-actions {
            display:flex;
            justify-content:center;
            gap:14px;
        }

        .btn-popup {
            padding:10px 18px;
            border:none;
            border-radius:16px;
            text-decoration:none;
            font-size:14px;
            cursor:pointer;
        }

        .btn-popup.cancel {
            background:#d8d0c5;
            color:#3f3125;
        }

        .btn-popup.delete {
            background:#a94442;
            color:white;
        }

        @media (max-width: 1000px) {
            .content-grid,
            .form-grid,
            .info-grid,
            .medicine-list {
                grid-template-columns:1fr;
            }
            .container {
                padding:20px;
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
                padding: 16px !important;
                border-radius: 20px !important;
            }

            .section-title {
                padding-bottom: 12px !important;
                margin-bottom: 14px !important;
            }

            .section-title h3 {
                font-size: 18px !important;
            }

            .section-title p {
                font-size: 12px !important;
                line-height: 1.35 !important;
            }

            .content-grid,
            .info-grid,
            .form-grid,
            .medicine-list {
                grid-template-columns: 1fr !important;
                gap: 14px !important;
            }

            .left-side,
            .right-side {
                gap: 14px !important;
            }

            .card {
                padding: 16px !important;
                border-radius: 18px !important;
            }

            .card h4 {
                font-size: 16px !important;
                margin-bottom: 12px !important;
            }

            .toolbar {
                gap: 12px !important;
            }

            .category-filters {
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                padding-bottom: 4px !important;
            }

            .filter-btn {
                flex: 0 0 auto !important;
            }

            .medicine-list {
                max-height: 320px !important;
            }

            .low-stock-row,
            .low-stock-action {
                align-items: flex-start !important;
            }

            .low-stock-row {
                flex-direction: column !important;
            }

            .low-stock-action {
                width: 100% !important;
            }

            .low-stock-action input[type="number"] {
                flex: 1 !important;
                width: auto !important;
            }

            .recommendation-header {
                flex-direction: column !important;
                gap: 10px !important;
            }

            .card-header-row {
                align-items: flex-start !important;
                flex-direction: column !important;
            }

            table {
                display: block !important;
                min-width: 620px !important;
                overflow-x: auto !important;
            }

            th,
            td {
                padding: 10px !important;
                font-size: 12px !important;
            }

            .actions {
                flex-direction: column !important;
                gap: 10px !important;
            }

            .actions .btn,
            .actions button {
                width: 100% !important;
                text-align: center !important;
            }

            .popup-box {
                width: calc(100vw - 34px) !important;
                padding: 22px !important;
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
        <h2>Add Purchase Order Items</h2>
    </div>

    <?php if (isset($_GET['deleted'])) { ?>
        <div class="message">Item deleted successfully.</div>
    <?php } ?>

    <?php if (isset($_GET['deleted_all'])) { ?>
        <div class="message">All purchase order items deleted successfully.</div>
    <?php } ?>

    <?php if (isset($_GET['recommended'])) { ?>
        <div class="message">Recommended low-stock item added to this purchase order.</div>
    <?php } ?>

    <?php if (isset($_GET['recommended_all'])) { ?>
        <div class="message">All low-stock recommendations have been added to this purchase order.</div>
    <?php } ?>

    <div class="main-box">

        <div class="section-title">
            <h3>Purchase Order #<?= $po['id']; ?></h3>
            <p>Select medicines by category or search, then add them into this purchase order.</p>
        </div>

        <div class="content-grid">
            <div class="left-side">
                <div class="card">
                    <h4>PO Header Summary</h4>
                    <div class="info-grid">

                        <div class="info-item">
                            <div class="info-label">Supplier</div>
                            <div class="info-value"><?= htmlspecialchars($po['supplier_name'] ?? '-'); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Order Date</div>
                            <div class="info-value">
                                <?= !empty($po['order_date']) ? date('Y-m-d', strtotime($po['order_date'])) : '-'; ?>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">PO Status</div>
                            <div class="info-value"><?= ucfirst(str_replace('_', ' ', $po['po_status'])); ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Budget Estimate</div>
                            <div class="info-value">
                                <?= !empty($po['budget_estimate']) ? 'Rp ' . number_format($po['budget_estimate'], 0, ',', '.') : '-'; ?>
                            </div>
                        </div>

                    </div>

                </div>

                <div class="card">

                    <h4>Select Medicine</h4>
                    <div class="toolbar">
                        <div class="search-box">
                            <input type="text" id="searchInput" placeholder="Search medicine name...">
                        </div>

                        <div class="category-filters">
                            <button type="button" class="filter-btn active" data-category="all">All</button>
                            <?php foreach ($categories as $category) { ?>
                                <button type="button" class="filter-btn" data-category="<?= htmlspecialchars($category); ?>">
                                    <?= htmlspecialchars($category); ?>
                                </button>
                            <?php } ?>
                        </div>

                    </div>

                    <div class="medicine-list" id="medicineList">
                        <?php foreach ($inventory_items as $item) { ?>
                            <div class="medicine-card"
                                 data-id="<?= $item['id']; ?>"
                                 data-name="<?= htmlspecialchars($item['product_name']); ?>"
                                 data-category="<?= htmlspecialchars($item['category']); ?>"
                                 data-price="<?= $item['price']; ?>"
                                 data-stock="<?= (int)$item['stock']; ?>"
                                 data-target="<?= (int)$item['target_stock']; ?>"
                                 data-suggested="<?= (int)$item['suggested_quantity']; ?>">
                                <div class="medicine-name"><?= htmlspecialchars($item['product_name']); ?></div>
                                <div class="medicine-category"><?= htmlspecialchars($item['category']); ?></div>
                                <div class="medicine-price">Rp <?= number_format($item['price'], 0, ',', '.'); ?></div>
                                <div class="form-note">Stock: <?= (int)$item['stock']; ?> | Min: <?= (int)$item['target_stock']; ?></div>
                            </div>
                        <?php } ?>
                    </div>

                    <div class="empty-result hidden" id="emptyResult">
                        No medicines found.
                    </div>

                </div>

                <div class="card">
                    <h4>Add Selected Item</h4>
                    <form method="POST">
                        <input type="hidden" name="inventory_id" id="inventory_id" required>
                        <div class="form-grid">

                            <div class="form-group full">
                                <label>Selected Medicine</label>
                                <input type="text" id="selected_medicine" placeholder="Please select a medicine above" readonly>
                            </div>

                            <div class="form-group">
                                <label>Quantity *</label>
                                <input type="number" name="quantity" id="quantity" min="1" required>
                            </div>

                            <div class="form-group">
                                <label>Purchase Price *</label>
                                <input type="number" name="purchase_price" id="purchase_price" step="0.01" min="0" required>
                                <div class="form-note">Default price is taken from inventory, but you can change it.</div>
                            </div>

                            <div class="form-group full">
                                <label>Subtotal</label>
                                <div class="subtotal-box" id="subtotal_display">Rp 0</div>
                            </div>

                        </div>

                        <div class="actions" style="margin-top:20px;">
                            <a href="view_po.php?id=<?= $po['id']; ?>" class="btn btn-back">Confirm</a>
                            <button type="submit" name="save_item" class="btn btn-save">Add Item</button>
                        </div>

                    </form>

                </div>

            </div>

            <div class="right-side">

                <div class="card">
                    <h4>Current PO Total</h4>
                    <div class="total-box">
                        <p>Actual Total Amount</p>
                        <h3>Rp <?= number_format($total_amount, 0, ',', '.'); ?></h3>
                    </div>
                </div>

                <div class="card low-stock-card">
                    <span class="blink-alert">!</span>
                    <div class="recommendation-header compact-alert-header">
                        <div>
                            <h4>Low Stock Alert</h4>
                            <p>System recommends items where current stock is below the minimum stock.</p>
                        </div>
                    </div>

                    <?php if (count($low_stock_items) > 0) { ?>
                        <form method="POST" style="margin-bottom:14px;">
                            <button type="submit" name="auto_add_all_recommendations" class="btn btn-auto-all">
                                Add All Recommendations
                            </button>
                        </form>
                        
                        <div class="low-stock-list">
                            <?php foreach ($low_stock_items as $lowItem) { ?>
                                <div class="low-stock-row">
                                    <div class="low-stock-info">
                                        <strong><?= htmlspecialchars($lowItem['product_name']); ?></strong>
                                        <span><?= htmlspecialchars($lowItem['category']); ?></span>
                                        <small>
                                            Stock: <b class="stock-warning"><?= (int)$lowItem['stock']; ?></b>
                                            &nbsp;|&nbsp;
                                            Min: <b class="stock-target"><?= (int)$lowItem['target_stock']; ?></b>
                                        </small>
                                    </div>

                                    <form method="POST" class="low-stock-action">
                                        <input type="hidden" name="inventory_id" value="<?= (int)$lowItem['id']; ?>">
                                        <input type="hidden" name="purchase_price" value="<?= (float)$lowItem['price']; ?>">
                                        <input type="number" name="suggested_quantity" min="1" value="<?= (int)$lowItem['suggested_quantity']; ?>" title="You can reduce or add more before adding.">
                                        <button type="submit" name="auto_add_recommendation" class="btn-small-add">
                                            Add
                                        </button>
                                    </form>

                                </div>
                            <?php } ?>
                        </div>

                    <?php } else { ?>
                        <div class="empty-text">No low-stock products right now.</div>
                    <?php } ?>

                </div>

            </div>

        </div>

        <div style="height:24px;"></div>

        <div class="card">

            <div class="card-header-row">
                <h4>Current PO Items</h4>
                <?php if (mysqli_num_rows($detail_query) > 0) { ?>
                    <button type="button" class="btn-delete-all" onclick="openDeleteAllPopup()">
                        Delete All
                    </button>
                <?php } ?>
            </div>

            <?php if (mysqli_num_rows($detail_query) > 0) { ?>
                <table>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Purchase Price</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>

                    <?php while($detail = mysqli_fetch_assoc($detail_query)) { ?>

                    <tr>
                        <td><?= htmlspecialchars($detail['product_name'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($detail['category'] ?? '-'); ?></td>
                        <td><?= (int)$detail['quantity']; ?></td>
                        <td>Rp <?= number_format($detail['purchase_price'], 0, ',', '.'); ?></td>
                        <td>Rp <?= number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                        <td>

                            <button type="button"
                                    class="btn-delete"
                                    onclick="openDeletePopup(<?= $detail['id']; ?>)">
                                Delete
                            </button>

                        </td>
                    </tr>

                    <?php } ?>

                </table>

            <?php } else { ?>
                <div class="empty-text">No items added yet for this purchase order.</div>
            <?php } ?>

        </div>

    </div>

</div>

<div id="deletePopup" class="popup-overlay">

    <div class="popup-box">
        <h3 id="deletePopupTitle">Delete Item?</h3>
        <p id="deletePopupText">Are you sure you want to remove this item from the purchase order?</p>
        <div class="popup-actions">
            <button type="button" onclick="closeDeletePopup()" class="btn-popup cancel">Cancel</button>
            <a id="confirmDeleteBtn" href="#" class="btn-popup delete">Delete</a>
        </div>

</div>

</div>

<script>

const medicineCards = document.querySelectorAll('.medicine-card');
const searchInput = document.getElementById('searchInput');
const filterButtons = document.querySelectorAll('.filter-btn');
const inventoryIdInput = document.getElementById('inventory_id');
const selectedMedicineInput = document.getElementById('selected_medicine');
const quantityInput = document.getElementById('quantity');
const priceInput = document.getElementById('purchase_price');
const subtotalDisplay = document.getElementById('subtotal_display');
const emptyResult = document.getElementById('emptyResult');
let activeCategory = 'all';

function formatRupiah(number) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(number || 0);
}

function calculateSubtotal() {
    const qty = parseFloat(quantityInput.value) || 0;
    const price = parseFloat(priceInput.value) || 0;
    const subtotal = qty * price;
    subtotalDisplay.textContent = formatRupiah(subtotal);
}

function filterMedicines() {
    const searchValue = searchInput.value.toLowerCase().trim();
    let visibleCount = 0;
    medicineCards.forEach(card => {
        const name = card.dataset.name.toLowerCase();
        const category = card.dataset.category;
        const matchSearch = name.includes(searchValue);
        const matchCategory = activeCategory === 'all' || category === activeCategory;
        if (matchSearch && matchCategory) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }

    });
    emptyResult.classList.toggle('hidden', visibleCount !== 0);
}

medicineCards.forEach(card => {
    card.addEventListener('click', function() {
        medicineCards.forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        inventoryIdInput.value = this.dataset.id;
        selectedMedicineInput.value = this.dataset.name;
        priceInput.value = this.dataset.price;
        const suggestedQty = parseInt(this.dataset.suggested || '0', 10);
        if (suggestedQty > 0) {
            quantityInput.value = suggestedQty;
        }

        calculateSubtotal();
    });
});
filterButtons.forEach(button => {
    button.addEventListener('click', function() {
        filterButtons.forEach(btn => btn.classList.remove('active'));
        this.classList.add('active');
        activeCategory = this.dataset.category;
        filterMedicines();
    });
});
searchInput.addEventListener('input', filterMedicines);
quantityInput.addEventListener('input', calculateSubtotal);
priceInput.addEventListener('input', calculateSubtotal);
function openDeletePopup(detailId) {
    const popup = document.getElementById('deletePopup');
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    document.getElementById('deletePopupTitle').innerText = "Delete Item?";
    document.getElementById('deletePopupText').innerText = "Are you sure you want to remove this item from the purchase order?";
    confirmBtn.innerText = "Delete";
    confirmBtn.href = "add_po_items.php?id=<?= $po_id; ?>&delete_detail=" + detailId;
    popup.style.display = "flex";
}

function openDeleteAllPopup() {
    const popup = document.getElementById('deletePopup');
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    document.getElementById('deletePopupTitle').innerText = "Delete All Items?";
    document.getElementById('deletePopupText').innerText = "Are you sure you want to remove all items from this purchase order?";
    confirmBtn.innerText = "Delete All";
    confirmBtn.href = "add_po_items.php?id=<?= $po_id; ?>&delete_all=1";
    popup.style.display = "flex";
}

function closeDeletePopup() {
    document.getElementById('deletePopup').style.display = "none";
}

filterMedicines();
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