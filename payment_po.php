<?php

include "db.php";

function paymentTermLabel($term) {
    if ($term === 'credit_21_working_days') {
        return 'Credit Payment - 21 Working Days';
    }
    return 'Direct Payment after QC';
}

function paymentStatusInfo($status, $dueDate = null) {
    if ($status === 'paid') {
        return ['label' => 'Paid', 'class' => 'paid'];
    }
    if ($status === 'overdue') {
        return ['label' => 'Overdue', 'class' => 'overdue'];
    }
    if (!empty($dueDate) && strtotime($dueDate) < strtotime(date('Y-m-d')) && $status !== 'paid') {
        return ['label' => 'Overdue', 'class' => 'overdue'];
    }
    return ['label' => 'Unpaid', 'class' => 'unpaid'];
}

function formatDateValue($date) {
    if (empty($date)) {
        return '-';
    }
    return date('Y-m-d', strtotime($date));
}

function formatMoney($amount) {
    return 'Rp ' . number_format((float)($amount ?? 0), 0, ',', '.');
}

function normalizeWhatsAppPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone ?? '');
    if ($phone === '') {
        return '';
    }
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }
    return $phone;
}

function paymentConfirmationMessage($data) {
    $supplierName = $data['supplier_name'] ?? 'Supplier';
    $poId = (int)($data['id'] ?? 0);
    $referenceNo = $data['reference_no'] ?? '-';
    $paymentMethod = $data['payment_method'] ?? '-';
    $paymentDate = formatDateValue($data['payment_date'] ?? null);
    $paymentReference = !empty($data['payment_reference']) ? $data['payment_reference'] : '-';
    $amountPaid = formatMoney($data['amount_paid'] ?? 0);
    $paymentTerm = paymentTermLabel($data['payment_term'] ?? 'direct_after_qc');
    return "Hello {$supplierName},\n\n"
        . "We would like to confirm that payment for the purchase order below has been completed.\n\n"
        . "PO ID: #{$poId}\n"
        . "PO Reference: {$referenceNo}\n"
        . "Payment Term: {$paymentTerm}\n"
        . "Payment Method: {$paymentMethod}\n"
        . "Payment Date: {$paymentDate}\n"
        . "Payment Reference: {$paymentReference}\n"
        . "Amount Paid: {$amountPaid}\n\n"
        . "Please check and confirm the payment.\n\n"
        . "Thank you,\n"
        . "Apotek Keluarga";
}

$mode = isset($_GET['id']) ? 'form' : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$filter = $_GET['filter'] ?? 'all';
$error_message = '';
$success_message = '';
$data = null;
$query = null;

if (isset($_GET['success']) && $_GET['success'] === 'payment_recorded') {
    $success_message = 'Payment has been recorded successfully.';
}

/* SAVE PAYMENT FOR ONE PO */

if ($mode === 'form' && isset($_POST['save_payment'])) {
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? '');
    $payment_date = mysqli_real_escape_string($conn, $_POST['payment_date'] ?? '');
    $payment_reference = mysqli_real_escape_string($conn, $_POST['payment_reference'] ?? '');
    $amount_paid = (float)($_POST['amount_paid'] ?? 0);
    $payment_notes = mysqli_real_escape_string($conn, $_POST['payment_notes'] ?? '');
    if ($payment_method !== '' && $payment_date !== '' && $amount_paid > 0) {
        mysqli_query($conn, "
            UPDATE purchase_orders
            SET
                payment_status = 'paid',
                payment_method = '$payment_method',
                payment_date = '$payment_date',
                payment_reference = '$payment_reference',
                amount_paid = '$amount_paid',
                payment_notes = '$payment_notes'
            WHERE id = '$id'
        ");
        header("Location: payment_po.php?id=$id&success=payment_recorded&show_notify=1");
        exit;
    } else {
        $error_message = 'Please fill payment method, payment date, and amount paid.';
    }
}

/* FORM MODE: GET ONE PO */

if ($mode === 'form') {
    $po_query = mysqli_query($conn, "
        SELECT
            po.*,
            s.name AS supplier_name,
            s.phone AS supplier_phone,
            s.email AS supplier_email
        FROM purchase_orders po
        LEFT JOIN suppliers s ON po.supplier_id = s.id
        WHERE po.id = '$id'
        LIMIT 1
    ");
    $data = mysqli_fetch_assoc($po_query);
    if (!$data) {
        header("Location: payment_po.php");
        exit;
    }
    if ($data['qc_status'] !== 'checked') {
        header("Location: view_po.php?id=$id&error=payment_before_qc");
        exit;
    }
}

/* LIST MODE: GET ALL PAYMENT-READY POS */

if ($mode === 'list') {
    $where = "WHERE po.qc_status = 'checked' AND po.receiving_status IN ('received', 'partially_received')";
    if ($filter === 'unpaid') {
        $where .= "
            AND po.payment_status != 'paid'
            AND (
                po.payment_due_date IS NULL
                OR po.payment_due_date >= CURDATE()
            )
        ";
    } elseif ($filter === 'paid') {
        $where .= " AND po.payment_status = 'paid'";
    } elseif ($filter === 'overdue') {
        $where .= "
            AND po.payment_status != 'paid'
            AND po.payment_due_date IS NOT NULL
            AND po.payment_due_date < CURDATE()
        ";
    } elseif ($filter === 'due_soon') {
        $where .= "
            AND po.payment_status != 'paid'
            AND po.payment_due_date IS NOT NULL
            AND po.payment_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ";
    }

    $query = mysqli_query($conn, "
        SELECT
            po.*,
            s.name AS supplier_name
        FROM purchase_orders po
        LEFT JOIN suppliers s ON po.supplier_id = s.id
        $where
        ORDER BY
            CASE
                WHEN po.payment_status != 'paid'
                AND po.payment_due_date IS NOT NULL
                AND po.payment_due_date < CURDATE()
                THEN 0
                ELSE 1
            END,
            po.payment_due_date ASC,
            po.id DESC
    ");
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment</title>
    <style>
        * { box-sizing: border-box; }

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
            margin: 0;
            padding-top: var(--po-topbar-h);
            font-family: 'Segoe UI', Arial, sans-serif;
            color: var(--po-text);
            background: url('icon/Background.png') no-repeat center center fixed;
            background-size: cover;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background: rgba(245,239,230,0.58);
            z-index: -1;
            pointer-events: none;
        }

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
            transition: .2s ease;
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
            font-weight: 500;
        }

        .menu-item:hover,
        .menu-item.active {
            background: rgba(255,255,255,0.38);
        }

        .page-layout {
            display: block;
            padding: 0;
            margin: 0;
        }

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
            transition: width .25s ease, padding .25s ease;
        }

        .sidebar-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 24px;
        }

        .sidebar-title {
            margin: 0;
            font-size: 19px;
            line-height: 1.22;
            font-weight: 700;
            color: var(--po-text);
        }

        .sidebar-title-link {
            text-decoration: none;
            display: block;
            cursor: pointer;
            color: var(--po-text);
        }

        .sidebar-title-link:hover { color: var(--po-brown-dark); }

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
            transition: .2s ease;
        }

        .sidebar-toggle:hover { background: var(--po-brown-dark); }

        .sidebar-toggle img {
            width: 21px;
            height: 21px;
            object-fit: contain;
            filter: brightness(0) invert(1);
        }

        .side-pill {

            display:flex !important;
            align-items:center !important;
            gap:10px !important;

            width:100% !important;

            height:auto !important;
            min-height:48px !important;
            max-height:48px !important;

            flex:none !important;
            flex-grow:0 !important;
            flex-shrink:0 !important;

            padding:12px 14px !important;
            margin:0 0 10px !important;

            border-radius:15px !important;

            text-decoration:none !important;
            color: var(--po-text) !important;
            background: transparent !important;
            font-size:15px !important;
            font-weight:600 !important;
        }

        .open-nav .side-pill img {
    display: none !important;
}

        .side-pill:hover { background: rgba(255,255,255,0.28); }


        .side-pill.active-main,
        .side-pill.main-active {

            background: var(--po-brown) !important;
            color:#fff !important;

            height:auto !important;
            min-height:48px !important;
            max-height:48px !important;

            flex:none !important;
        }

        .orders-submenu .side-pill.active {
            background: rgba(255,255,255,0.55) !important;
            color: var(--po-text) !important;
            font-weight: 600 !important;
        }

        /* FIX: active class for submenu children */
        .orders-submenu .side-pill.active {
            background: rgba(255,255,255,0.55) !important;
            color: var(--po-text) !important;
            font-weight: 600 !important;
        }

        /* FIX: submenu only shows when $ordersOpen is true (set dynamically in PHP) */
        .orders-submenu {
            display: none;
            margin: 2px 0 18px 10px;
            padding-left: 14px;
            border-left: 1px solid rgba(75,59,42,0.20);
        }

        .sidebar.orders-open .orders-submenu {
            display: block !important;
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

        .mini-nav { display: none; }

        .mini-link img { width: 24px; height: 24px; object-fit: contain; }

        body.sidebar-mini .sidebar { width: var(--po-sidebar-mini); padding: 18px 10px; }

        body.sidebar-mini .sidebar-header { justify-content: center; margin-bottom: 16px; }

        body.sidebar-mini .sidebar-title { display: none; }

        body.sidebar-mini .sidebar-toggle { width: 44px; height: 44px; border-radius: 13px; }

        body.sidebar-mini .mini-nav{
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:flex-start;
            width:100%;
            gap:12px;
            margin-top:6px;
        }

        body.sidebar-mini .side-pill{
            display:none !important;
        }

        body.sidebar-mini .mini-link{
            display:flex;
            align-items:center;
            justify-content:center;

            width:46px;
            height:46px;
            flex:0 0 46px;

            border-radius:12px;
            overflow:hidden;
        }

        body.sidebar-mini .mini-link img{
            width:24px;
            height:24px;
            object-fit:contain;
            display:block;
        }

        body.sidebar-mini .mini-link:hover,
        body.sidebar-mini .mini-link.active { background: rgba(255,255,255,0.45); }

        .content {
            margin-left: var(--po-sidebar-open);
            padding: 26px 30px 34px;
            min-height: calc(100vh - var(--po-topbar-h));
            transition: margin-left .25s ease;
        }

        body.sidebar-mini .content { margin-left: var(--po-sidebar-mini); }

        .page-header { margin-bottom: 20px; }

        .page-header h2 { margin: 0; font-size: 24px; }

        .page-header p { margin: 6px 0 0; font-size: 13px; color: var(--po-muted); }

        .main-box {
            background: rgba(230,216,195,0.88);
            border-radius: 24px;
            padding: 28px;
        }

        .section-title {
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(75,59,42,0.12);
        }

        .section-title h3 { margin: 0; font-size: 20px; }

        .section-title p { margin: 6px 0 0; font-size: 13px; color: var(--po-muted); }

        .filter-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .filter-pill {
            padding: 9px 14px;
            border-radius: 999px;
            text-decoration: none;
            color: var(--po-text);
            background: rgba(255,255,255,0.42);
            font-size: 13px;
            font-weight: 600;
            transition: .2s ease;
        }

        .filter-pill:hover,
        .filter-pill.active {
            background: var(--po-brown);
            color: white;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .card {
            background: rgba(255,255,255,0.35);
            border-radius: 18px;
            padding: 22px;
        }

        .card h4 { margin: 0 0 16px; font-size: 18px; }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            background: rgba(255,255,255,0.35);
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .info-label { color: #7a6551; font-weight: 500; }

        .info-value { font-weight: 700; text-align: right; }

        table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255,255,255,0.35);
            border-radius: 16px;
            overflow: hidden;
        }

        th, td {
            padding: 14px;
            text-align: left;
            font-size: 14px;
            vertical-align: middle;
        }

        th {
            border-bottom: 1px solid rgba(75,59,42,0.12);
            color: #5f4a37;
            font-size: 13px;
        }

        tr:not(:last-child) td { border-bottom: 1px solid rgba(75,59,42,0.07); }

        tr:hover { background: rgba(255,255,255,0.22); }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-paid { background: #c8f2d2; color: #1f7a3d; }

        .badge-unpaid { background: #f8e7b8; color: #946200; }

        .badge-overdue { background: #ffd6d6; color: #a94442; }

        .badge-term { background: rgba(255,255,255,0.55); color: var(--po-text); }

        .amount { font-weight: 700; white-space: nowrap; }

        .form-group { margin-bottom: 16px; }

        .form-group label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 600; }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid rgba(75,59,42,0.15);
            background: rgba(255,255,255,0.55);
            font-family: 'Segoe UI';
            color: var(--po-text);
            font-size: 14px;
            outline: none;
        }

        .form-group textarea { min-height: 100px; resize: vertical; }

        .actions {
            display: flex;
            justify-content: space-between;
            margin-top: 24px;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 16px;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
            transition: 0.2s;
            display: inline-block;
        }

        .btn-save,
        .btn-pay { background: #7a5a3a; color: white; }

        .btn-save:hover,
        .btn-pay:hover { background: #65472b; }

        .btn-back,
        .btn-view { background: #d8d0c5; color: #3f3125; }

        .btn-back:hover,
        .btn-view:hover { background: #cfc4b6; }

        .message {
            padding: 12px 14px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .message.success { background: rgba(215,240,220,0.9); color: #2d7a3e; }

        .message.error { background: rgba(243,213,213,0.9); color: #a94442; }

        .note-box {
            background: rgba(255,255,255,0.35);
            border-radius: 14px;
            padding: 14px;
            font-size: 13px;
            color: var(--po-muted);
            margin-bottom: 18px;
            line-height: 1.5;
        }

        .notify-box {
            background: rgba(255,255,255,0.42);
            border: 1px solid rgba(122,90,58,0.18);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 18px;
        }

        .notify-box h4 {
            margin: 0 0 8px;
            font-size: 16px;
        }

        .notify-box p {
            margin: 0 0 12px;
            font-size: 13px;
            color: var(--po-muted);
            line-height: 1.45;
        }

        .notify-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-whatsapp {
            background: #7a5a3a;
            color: white;
        }

        .btn-whatsapp:hover {
            background: #65472b;
        }

        .btn-email {
            background: #7a5a3a;
            color: white;
        }

        .btn-email:hover {
            background: #65472b;
        }

        .btn-disabled {
            background: #d8d0c5;
            color: #8a7a67;
            cursor: not-allowed;
            pointer-events: none;
        }

        .empty-text { font-size: 14px; color: var(--po-muted); padding: 10px 0; }

        /* ===== MOBILE LAYOUT ONLY ===== */
        .mobile-top-toggle,
        .mobile-bottom-nav,
        .mobile-overlay,
        .mobile-close-toggle {
            display: none !important;
        }

        @media screen and (max-width:750px) {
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

            .open-nav {
                display:block !important;
                height:auto !important;
                flex:none !important;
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

                display:flex !important;
                align-items:center !important;

                width:100% !important;

                height:auto !important;
                min-height:48px !important;
                max-height:48px !important;

                flex:none !important;
                flex-grow:0 !important;
                flex-shrink:0 !important;

                padding:12px 14px !important;
                margin:0 0 10px !important;

                border-radius:15px !important;
            }

            .side-pill img {
                width: 20px !important;
                height: 20px !important;
                min-width: 20px !important;
                max-width: 20px !important;
                min-height: 20px !important;
                max-height: 20px !important;
                object-fit: contain !important;
                display: block !important;
                overflow: hidden !important;
            }

            .mini-link img {
                width: 22px !important;
                height: 22px !important;
                min-width: 22px !important;
                max-width: 22px !important;
                min-height: 22px !important;
                max-height: 22px !important;
                object-fit: contain !important;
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

        /* ===== PAYMENT_PO MOBILE STYLE ===== */
        .mobile-payment-list {
            display: none;
        }

        @media screen and (max-width:750px) {
            .content {
                margin-left: 0 !important;
                padding: 26px 28px 28px !important;
                min-height: auto !important;
            }

            body.sidebar-mini .content {
                margin-left: 0 !important;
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

            .page-header p {
                font-size: 15px !important;
                line-height: 1.45 !important;
                margin: 8px 0 0 !important;
                color: var(--po-muted) !important;
            }

            .main-box {
                background: transparent !important;
                padding: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            .section-title {
                border-bottom: none !important;
                margin-bottom: 18px !important;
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

            .filter-bar {
                display: flex !important;
                flex-wrap: nowrap !important;
                gap: 8px !important;
                overflow-x: auto !important;
                padding-bottom: 8px !important;
                margin-bottom: 16px !important;
                -webkit-overflow-scrolling: touch !important;
            }

            .filter-pill {
                flex: 0 0 auto !important;
                padding: 9px 14px !important;
                border-radius: 999px !important;
                font-size: 12px !important;
                white-space: nowrap !important;
            }

            table {
                display: none !important;
            }

            .mobile-payment-list {
                display: flex !important;
                flex-direction: column !important;
                gap: 14px !important;
            }

            .mobile-payment-card {
                background: rgba(230,216,195,0.88) !important;
                border-radius: 18px !important;
                padding: 16px !important;
                color: var(--po-text) !important;
            }

            .mobile-payment-top {
                display: flex !important;
                justify-content: space-between !important;
                align-items: flex-start !important;
                gap: 10px !important;
                margin-bottom: 12px !important;
            }

            .mobile-payment-id small {
                display: block !important;
                color: var(--po-muted) !important;
                font-size: 11px !important;
                margin-bottom: 2px !important;
            }

            .mobile-payment-id strong {
                display: block !important;
                font-size: 24px !important;
                line-height: 1 !important;
                color: var(--po-text) !important;
            }

            .mobile-payment-row {
                display: grid !important;
                grid-template-columns: 100px 1fr !important;
                gap: 8px !important;
                padding: 8px 0 !important;
                border-top: 1px solid rgba(75,59,42,0.08) !important;
                font-size: 12px !important;
            }

            .mobile-payment-row span:first-child {
                color: var(--po-muted) !important;
            }

            .mobile-payment-row span:last-child {
                font-weight: 700 !important;
                text-align: right !important;
                color: var(--po-text) !important;
                word-break: break-word !important;
            }

            .mobile-payment-footer {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                gap: 10px !important;
                padding-top: 12px !important;
                margin-top: 6px !important;
                border-top: 1px solid rgba(75,59,42,0.08) !important;
            }

            .mobile-payment-footer .btn {
                width: 100% !important;
                text-align: center !important;
                border-radius: 14px !important;
                padding: 10px 12px !important;
                font-size: 12px !important;
                font-weight: 700 !important;
            }

            .content-grid {
                display: grid !important;
                grid-template-columns: 1fr !important;
                gap: 16px !important;
            }

            .card,
            .notify-box,
            .message,
            .note-box {
                background: rgba(230,216,195,0.88) !important;
                border-radius: 18px !important;
                padding: 16px !important;
                box-shadow: none !important;
            }

            .card h4,
            .notify-box h4 {
                font-size: 20px !important;
                margin: 0 0 14px !important;
                color: var(--po-text) !important;
            }

            .info-row {
                display: grid !important;
                grid-template-columns: 1fr !important;
                gap: 4px !important;
                background: rgba(255,255,255,0.46) !important;
                border-radius: 14px !important;
                padding: 12px 14px !important;
                margin-bottom: 10px !important;
            }

            .info-label {
                font-size: 12px !important;
                color: var(--po-muted) !important;
                font-weight: 600 !important;
            }

            .info-value {
                font-size: 15px !important;
                font-weight: 700 !important;
                color: var(--po-text) !important;
                text-align: left !important;
                word-break: break-word !important;
            }

            .form-group {
                margin-bottom: 16px !important;
            }

            .form-group label {
                display: block !important;
                font-size: 15px !important;
                font-weight: 700 !important;
                margin-bottom: 8px !important;
                color: var(--po-text) !important;
            }

            .form-group input,
            .form-group select,
            .form-group textarea {
                width: 100% !important;
                min-height: 52px !important;
                border-radius: 15px !important;
                border: 1px solid rgba(75,59,42,0.12) !important;
                background: rgba(255,255,255,0.72) !important;
                padding: 13px 15px !important;
                font-size: 14px !important;
                color: var(--po-text) !important;
                outline: none !important;
                box-sizing: border-box !important;
            }

            .form-group textarea {
                min-height: 92px !important;
                resize: vertical !important;
            }

            .notify-actions,
            .actions {
                display: flex !important;
                flex-direction: column !important;
                gap: 10px !important;
                margin-top: 18px !important;
            }

            .notify-actions .btn,
            .actions .btn,
            .actions button {
                width: 100% !important;
                text-align: center !important;
                border-radius: 16px !important;
                padding: 13px 12px !important;
                font-size: 13px !important;
                font-weight: 700 !important;
            }

            .btn-back,
            .btn-view {
                background: rgba(255,255,255,0.52) !important;
                color: var(--po-text) !important;
            }

            .btn-save,
            .btn-pay,
            .btn-whatsapp,
            .btn-email {
                background: var(--po-brown) !important;
                color: #fff !important;
            }

            .empty-text {
                background: rgba(230,216,195,0.88) !important;
                border-radius: 18px !important;
                padding: 16px !important;
                font-size: 13px !important;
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
        return in_array($currentPage, $pages) ? 'active-main' : '';
    }
    return $currentPage === $pages ? 'active-main' : '';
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
            <!-- FIX 2: Orders parent pill now gets active-main when on any order page -->
            <a href="purchase_orders_po.php?filter=all"
               class="side-pill <?= directSidebarActive($orderPages, $currentPage); ?>">
                <img src="icon/clipboard.png" alt="Orders">
                <span>Orders</span>
            </a>

            <div class="orders-submenu">
                <a href="purchase_orders_po.php?filter=all"   class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'all')      ? 'active' : ''; ?>">All Orders</a>
                <a href="purchase_orders_po.php?filter=open"  class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'open')     ? 'active' : ''; ?>">Open</a>
                <a href="purchase_orders_po.php?filter=released" class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'released') ? 'active' : ''; ?>">Released</a>
                <a href="purchase_orders_po.php?filter=progress"  class="side-pill <?= ($currentPage === 'purchase_orders_po.php' && $currentFilter == 'progress') ? 'active' : ''; ?>">In Progress</a>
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
            <a href="purchase_orders_po.php?filter=all" class="mini-link <?= directSidebarActive($orderPages, $currentPage); ?>" title="Orders">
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
        <div class="page-header">
            <h2>Payment</h2>
            <p><?= $mode === 'list' ? 'Track supplier payments after purchase orders pass QC.' : 'Record supplier payment for the selected purchase order.'; ?></p>
        </div>

        <?php if (!empty($success_message)) { ?>
            <div class="message success"><?= htmlspecialchars($success_message); ?></div>
        <?php } ?>

        <?php if (!empty($error_message)) { ?>
            <div class="message error"><?= htmlspecialchars($error_message); ?></div>
        <?php } ?>

        <?php if ($mode === 'list') { ?>
            <div class="main-box">
                <div class="section-title">
                    <h3>Supplier Payment List</h3>
                    <p>Only purchase orders that have already been received and passed QC are shown here.</p>
                </div>

                <div class="filter-bar">
                    <a href="payment_po.php?filter=all"      class="filter-pill <?= $filter === 'all'      ? 'active' : ''; ?>">All</a>
                    <a href="payment_po.php?filter=unpaid"   class="filter-pill <?= $filter === 'unpaid'   ? 'active' : ''; ?>">Unpaid</a>
                    <a href="payment_po.php?filter=paid"     class="filter-pill <?= $filter === 'paid'     ? 'active' : ''; ?>">Paid</a>
                    <a href="payment_po.php?filter=overdue"  class="filter-pill <?= $filter === 'overdue'  ? 'active' : ''; ?>">Overdue</a>
                    <a href="payment_po.php?filter=due_soon" class="filter-pill <?= $filter === 'due_soon' ? 'active' : ''; ?>">Credit Due Soon</a>
                </div>

                <?php if ($query && mysqli_num_rows($query) > 0) { ?>

                    <div class="mobile-payment-list">
                        <?php mysqli_data_seek($query, 0); ?>
                        <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                            <?php $status = paymentStatusInfo($row['payment_status'] ?? 'unpaid', $row['payment_due_date'] ?? null); ?>
                            <div class="mobile-payment-card">
                                <div class="mobile-payment-top">
                                    <div class="mobile-payment-id">
                                        <small>PO ID</small>
                                        <strong>#<?= (int)$row['id']; ?></strong>
                                    </div>
                                    <span class="badge badge-<?= htmlspecialchars($status['class']); ?>">
                                        <?= htmlspecialchars($status['label']); ?>
                                    </span>
                                </div>

                                <div class="mobile-payment-row">
                                    <span>Supplier</span>
                                    <span><?= htmlspecialchars($row['supplier_name'] ?? '-'); ?></span>
                                </div>
                                <div class="mobile-payment-row">
                                    <span>Payment Term</span>
                                    <span><?= paymentTermLabel($row['payment_term'] ?? 'direct_after_qc'); ?></span>
                                </div>
                                <div class="mobile-payment-row">
                                    <span>Total Amount</span>
                                    <span><?= formatMoney($row['total_amount'] ?? 0); ?></span>
                                </div>
                                <div class="mobile-payment-row">
                                    <span>Due Date</span>
                                    <span><?= formatDateValue($row['payment_due_date'] ?? null); ?></span>
                                </div>
                                <div class="mobile-payment-row">
                                    <span>Payment Date</span>
                                    <span><?= formatDateValue($row['payment_date'] ?? null); ?></span>
                                </div>

                                <div class="mobile-payment-footer">
                                    <?php if (($row['payment_status'] ?? 'unpaid') === 'paid') { ?>
                                        <a href="payment_po.php?id=<?= (int)$row['id']; ?>" class="btn btn-view">View / Edit</a>
                                    <?php } else { ?>
                                        <a href="payment_po.php?id=<?= (int)$row['id']; ?>" class="btn btn-pay">Record Payment</a>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                        <?php mysqli_data_seek($query, 0); ?>
                    </div>

                    <table>
                        <tr>
                            <th>PO ID</th>
                            <th>Supplier</th>
                            <th>Payment Term</th>
                            <th>Total Amount</th>
                            <th>Payment Status</th>
                            <th>Due Date</th>
                            <th>Payment Date</th>
                            <th>Action</th>
                        </tr>
                        <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                            <?php $status = paymentStatusInfo($row['payment_status'] ?? 'unpaid', $row['payment_due_date'] ?? null); ?>
                            <tr>
                                <td>#<?= (int)$row['id']; ?></td>
                                <td><?= htmlspecialchars($row['supplier_name'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge badge-term">
                                        <?= paymentTermLabel($row['payment_term'] ?? 'direct_after_qc'); ?>
                                    </span>
                                </td>
                                <td class="amount"><?= formatMoney($row['total_amount'] ?? 0); ?></td>
                                <td>
                                    <span class="badge badge-<?= htmlspecialchars($status['class']); ?>">
                                        <?= htmlspecialchars($status['label']); ?>
                                    </span>
                                </td>
                                <td><?= formatDateValue($row['payment_due_date'] ?? null); ?></td>
                                <td><?= formatDateValue($row['payment_date'] ?? null); ?></td>
                                <td>
                                    <?php if (($row['payment_status'] ?? 'unpaid') === 'paid') { ?>
                                        <a href="payment_po.php?id=<?= (int)$row['id']; ?>" class="btn btn-view">View / Edit</a>
                                    <?php } else { ?>
                                        <a href="payment_po.php?id=<?= (int)$row['id']; ?>" class="btn btn-pay">Record Payment</a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </table>

                <?php } else { ?>
                    <div class="empty-text">No payment-ready purchase orders found for this filter.</div>
                <?php } ?>

            </div>

        <?php } else { ?>

            <?php $payment_status_display = paymentStatusInfo($data['payment_status'] ?? 'unpaid', $data['payment_due_date'] ?? null); ?>
            <div class="main-box">
                <div class="section-title">
                    <h3>Payment - PO #<?= (int)$data['id']; ?></h3>
                    <p>Fill in the supplier payment details below.</p>
                </div>

                <?php
                    $showNotify = (($data['payment_status'] ?? '') === 'paid');
                    $supplierWaPhone = normalizeWhatsAppPhone($data['supplier_phone'] ?? '');
                    $supplierEmail = $data['supplier_email'] ?? '';
                    $paymentMessage = paymentConfirmationMessage($data);
                    $paymentSubject = 'Payment Confirmation for PO #' . (int)$data['id'];
                    $whatsappLink = $supplierWaPhone !== '' ? 'https://wa.me/' . $supplierWaPhone . '?text=' . rawurlencode($paymentMessage) : '';
                    $emailLink = $supplierEmail !== '' ? 'mailto:' . rawurlencode($supplierEmail) . '?subject=' . rawurlencode($paymentSubject) . '&body=' . rawurlencode($paymentMessage) : '';
                ?>

                <?php if ($showNotify) { ?>
                    <div class="notify-box">
                        <h4>Notify Supplier</h4>
                        <p>This PO has been paid. You can notify the supplier using WhatsApp or Email.</p>
                        <div class="notify-actions">
                            <?php if ($whatsappLink !== '') { ?>
                                <a href="<?= htmlspecialchars($whatsappLink); ?>" target="_blank" class="btn btn-whatsapp">Chat Supplier via WhatsApp</a>
                            <?php } else { ?>
                                <span class="btn btn-disabled">WhatsApp unavailable</span>
                            <?php } ?>

                            <?php if ($emailLink !== '') { ?>
                                <a href="<?= htmlspecialchars($emailLink); ?>" class="btn btn-email">Send Email to Supplier</a>
                            <?php } else { ?>
                                <span class="btn btn-disabled">Email unavailable</span>
                            <?php } ?>

                            <a href="payment_po.php" class="btn btn-back">Back to Payment List</a>
                        </div>
                    </div>
                <?php } ?>

                <div class="content-grid">
                    <div class="card">
                        <h4>Purchase Order Payment Summary</h4>
                        <div class="info-row">
                            <span class="info-label">PO ID</span>
                            <span class="info-value">#<?= (int)$data['id']; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Supplier</span>
                            <span class="info-value"><?= htmlspecialchars($data['supplier_name'] ?? '-'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Payment Term</span>
                            <span class="info-value"><?= paymentTermLabel($data['payment_term'] ?? 'direct_after_qc'); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Total Amount</span>
                            <span class="info-value"><?= formatMoney($data['total_amount'] ?? 0); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Payment Status</span>
                            <span class="info-value">
                                <span class="badge badge-<?= htmlspecialchars($payment_status_display['class']); ?>">
                                    <?= htmlspecialchars($payment_status_display['label']); ?>
                                </span>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Payment Due Date</span>
                            <span class="info-value"><?= formatDateValue($data['payment_due_date'] ?? null); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Payment Date</span>
                            <span class="info-value"><?= formatDateValue($data['payment_date'] ?? null); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Amount Paid</span>
                            <span class="info-value"><?= formatMoney($data['amount_paid'] ?? 0); ?></span>
                        </div>
                    </div>

                    <div class="card">
                        <h4>Payment Form</h4>
                        <?php if (($data['payment_status'] ?? 'unpaid') === 'paid') { ?>
                            <div class="note-box">
                                This purchase order has already been marked as <strong>Paid</strong>.
                                You can update the payment record by saving this form again.
                            </div>
                        <?php } ?>

                        <form method="POST">
                            <div class="form-group">
                                <label>Payment Method *</label>
                                <select name="payment_method" required>
                                    <option value="">-- Choose Payment Method --</option>
                                    <option value="Bank Transfer" <?= ($data['payment_method'] ?? '') === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                    <option value="Cash"          <?= ($data['payment_method'] ?? '') === 'Cash'          ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Debit"         <?= ($data['payment_method'] ?? '') === 'Debit'         ? 'selected' : ''; ?>>Debit</option>
                                    <option value="Other"         <?= ($data['payment_method'] ?? '') === 'Other'         ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Payment Date *</label>
                                <input type="date" name="payment_date" value="<?= !empty($data['payment_date']) ? htmlspecialchars($data['payment_date']) : date('Y-m-d'); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Payment Reference</label>
                                <input type="text" name="payment_reference" placeholder="Example: BCA-TRX-00192" value="<?= htmlspecialchars($data['payment_reference'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Amount Paid *</label>
                                <input type="number" name="amount_paid" min="0" step="0.01" value="<?= !empty($data['amount_paid']) ? htmlspecialchars($data['amount_paid']) : htmlspecialchars($data['total_amount'] ?? 0); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Payment Notes</label>
                                <textarea name="payment_notes" placeholder="Write payment notes if needed..."><?= htmlspecialchars($data['payment_notes'] ?? ''); ?></textarea>
                            </div>

                            <div class="actions">
                                <a href="payment_po.php" class="btn btn-back">Back to Payment List</a>
                                <a href="view_po.php?id=<?= (int)$data['id']; ?>" class="btn btn-view">View PO</a>
                                <button type="submit" name="save_payment" class="btn btn-save">Save Payment</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php } ?>
    </div>
</div>

<nav class="mobile-bottom-nav">
    <a href="dashboard.php"   class="mobile-bottom-item"><img src="icon/Dashboard.png" alt="Dashboard"><span>Dashboard</span></a>
    <a href="inventory.php"   class="mobile-bottom-item"><img src="icon/file.png"      alt="Inventory"><span>Inventory</span></a>
    <a href="sales.php"       class="mobile-bottom-item"><img src="icon/cart.png"      alt="Sales"><span>Sales</span></a>
    <a href="dashboard_po.php" class="mobile-bottom-item active"><img src="icon/purchase.png" alt="Purchase"><span>Purchase</span></a>
    <a href="order_mgt.php"   class="mobile-bottom-item"><img src="icon/Delivery.png"  alt="Delivery"><span>Delivery</span></a>
    <a href="profile.php"     class="mobile-bottom-item"><img src="icon/profile.png"   alt="Profile"><span>Profile</span></a>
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

// FIX 3: togglePurchaseSidebar now properly toggles both ways
function togglePurchaseSidebar() {
    if (window.innerWidth <= 768) {
        openMobileSidebar();
        return;
    }
    const isMini = document.body.classList.toggle('sidebar-mini');
    try {
        localStorage.setItem('poSidebarMini', isMini ? '1' : '0');
    } catch (e) {}
}

window.addEventListener('resize', function () {
    if (window.innerWidth > 768) {
        document.body.classList.remove('mobile-sidebar-open');
    } else {
        document.body.classList.remove('sidebar-mini');
    }
});
</script>
</body>
</html>