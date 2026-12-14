<?php
require_once '../../config/config.php';

requireRole('manager');

// Session
//session_start();

// Determine current section
$section = $_GET['section'] ?? 'dashboard';

// Dashboard
if ($section === 'dashboard') {
    require 'dashboard.php';
    exit;
}

// CRUD Operations
$action = $_GET['action'] ?? '';

// ==================== CLIENTS ====================

// Fetch clients
if ($section === 'clients') {
    $stmt = $pdo->query("
        SELECT *
        FROM clients
        ORDER BY client_id DESC
    ");

    $clients = $stmt->fetchAll();
}

// Create Client
if ($section === 'clients' && $action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $firstName = trim($_POST['client_first_name'] ?? '');
        $lastName = trim($_POST['client_last_name'] ?? '');
        $contact = trim($_POST['client_contact'] ?? '');

        if ($firstName !== '' && $lastName !== '' && $contact !== '') {

            $sql = "
                INSERT INTO clients (
                    client_first_name,
                    client_last_name,
                    client_contact
                )
                VALUES (?, ?, ?)
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $firstName,
                $lastName,
                $contact,
            ]);

            header("Location: index.php?section=clients");
            exit;
        }
    }
}

// Update Client
if ($section === 'clients' && $action === 'update') {
    $clientId = (int) ($_GET['id'] ?? 0);

    // Retrieve Client Information
    $stmt = $pdo->prepare("
        SELECT *
        FROM clients
        WHERE client_id = ?
    ");

    $stmt->execute([$clientId]);

    $client = $stmt->fetch();

    // Update Client Information 
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $firstName = trim($_POST['client_first_name'] ?? '');
        $lastName = trim($_POST['client_last_name'] ?? '');
        $contact = trim($_POST['client_contact'] ?? '');

        if ($firstName !== '' && $lastName !== '' && $contact !== '') {

            $sql = "
                UPDATE clients
                SET
                    client_first_name = ?,
                    client_last_name = ?,
                    client_contact = ?
                WHERE client_id = ?
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $firstName,
                $lastName,
                $contact,
                $clientId
            ]);

            $_SESSION['alert'] = 'Client Updated Successfully';

            header("Location: index.php?section=clients");
            exit;
        }
    }
} 

// ==================== LOTS ====================

// Fetch lots
if ($section === 'lots') {
    $stmt = $pdo->query("
        SELECT *
        FROM lots
        ORDER BY lot_id DESC
    ");

    $lots = $stmt->fetchAll();
}

// Create lots
if ($section === 'lots' && $action === 'create') {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $title = trim($_POST['deceased_name'] ?? '');
        $author = trim($_POST['lot_owner'] ?? '');
        $category = trim($_POST['lot_category'] ?? '');

        if ($title !== '' && $author !== '' && $category !== '') {

            $stmt = $pdo->prepare("
                INSERT INTO lots (
                    deceased_name,
                    lot_owner,
                    lot_category,
                    lot_status,
                    approved_at
                )
                VALUES (?, ?, ?, 'Approved', CURRENT_TIMESTAMP)
            ");

            $stmt->execute([
                $title,
                $author,
                $category,
            ]);

            $_SESSION['alert'] = 'Lot Created and Approved SuccessFully';

            header("Location: index.php?section=lots");
            exit;
        }
    }
}
    // Approve Lot
    if ($section === 'lots' && $action === 'approve'){
        $lotId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo-> prepare("
            UPDATE lots
            SET 
                lot_status =
                'Approved',
                approved_at = CURRENT_TIMESTAMP
            WHERE lot_id = ?
            AND 
                lot_status = 'Pending'
            ");
        $stmt->execute([$lotId]);

        $_SESSION['alert'] = ($stmt->rowCount() > 0)
            ? 'Lot Approved!'
            : 'Lot is already proccessed or not found.';
        header("Location: index.php?section=lots");
        exit;
    }

    //Reject Lot
    if ($section === 'lots' && $action === 'reject'){
        $lotId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo-> prepare("
            UPDATE lots
            SET
                lot_status = 'Rejected'
            WHERE lot_id = ?
            AND
                lot_status = 'Pending'
            ");
        
        $stmt->execute([$lotId]);

        $_SESSION['alert'] = ($stmt->rowCount() > 0)
            ? 'Lot Rejected!'
            : 'Lot is already processed or not found.';
        header("Location: index.php?section=lots");
        exit;
    }
    


// Lot Update
if ($section === 'lots' && $action === 'update') {

    $lot_id = (int) ($_GET['id'] ?? 0);
    
    // Retrieve lot info by default
    $stmt = $pdo->prepare("
        SELECT *
        FROM lots
        WHERE lot_id = ?
    ");

    $stmt->execute([$lot_id]);

    $lot = $stmt->fetch();

    // Update Lot Info
     
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $title = trim($_POST['deceased_name'] ?? '');
        $author = trim($_POST['lot_owner'] ?? '');
        $category = trim($_POST['lot_category'] ?? '');

        if($title !== '' && $author !='' && $category !==''){

      $stmt=$pdo->prepare ("
            UPDATE lots
            SET
                deceased_name = ?,
                lot_owner = ?,
                lot_category = ?
            WHERE lot_id = ? 
        ");

        $stmt->execute([
            $title,
            $author,
            $category,
            $lot_id
        ]);

        $_SESSION['alert'] = 'Lot Updated Successfully';

        header("Location: index.php?section=lots");
        exit;
        }
    }
}

// ==================== PAYMENT ====================

// Fetch Payment Records
if ($section === 'payment') { 

    // Fetch clients for payment form
    $stmt = $pdo->query("
        SELECT 
            client_id, 
            client_first_name,
            client_last_name
        FROM clients
        ORDER BY client_last_name, client_first_name
    ");

    $clients = $stmt->fetchAll();

    // Fetch lots for payment form
    $stmt = $pdo->query("
        SELECT
            lot_id,
            deceased_name,
            lot_owner
        FROM lots
        ORDER BY deceased_name
    ");

    $lots = $stmt->fetchAll();
}

    // Pay for a Lot
 if($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST'){
        
        $clientId = (int)($_POST['client_id'] ?? 0);
        $lotid = (int)($_POST['lot_id'] ?? 0);

        if($clientId > 0 && $lotid > 0){
            
            // Check if client has an unverified reservation
            $stmt = $pdo->prepare("
                SELECT payment_id
                FROM payment
                WHERE client_id=?
                  AND verified_at IS NULL
                LIMIT 1
            ");

            $stmt->execute([$clientId]);
            $clientPayment = $stmt->fetch();

            if($clientPayment){
                $_SESSION['alert'] = 'This client has an unpaid balance. Please verify and approve the previous payment first.';
            } else {
                
                // Check if lot is already payment record
                $stmt = $pdo->prepare("
                    SELECT payment_id
                    FROM payment
                    WHERE lot_id=?
                    LIMIT 1
                ");

                $stmt->execute([$lotid]);
                $lotPayment = $stmt->fetch();

                if($lotPayment){
                    $_SESSION['alert'] = 'A payment record already exists for this lot.';
                }else{
                    
                    // Create payment record
                    $stmt = $pdo->prepare("
                        INSERT INTO payment(
                            client_id,
                            lot_id
                        )
                        VALUES(?,?)
                    ");

                    $stmt->execute([
                        $clientId,
                        $lotid
                    ]);

                    $_SESSION['alert'] = 'Payment record created! Awaiting verification.';
                }
            
            }
            header("Location: index.php?section=payment");
            exit;
        }
    }

    // Approve/ Verify Payment (Marks as paid)
    if ($section === 'payment' && $action === 'approve') {

        $paymentId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo->prepare("
            UPDATE payment
            SET verified_at = CURRENT_TIMESTAMP,
                payment_status = 'Approved'
            WHERE payment_id = ?
        ");

        $stmt->execute([$paymentId]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['alert'] = 'Payment verified and marked as Paid!';
        } else {
            $_SESSION['alert'] = 'Already paid or record not found.';
        }

        header("Location: index.php?section=payment");
        exit;
    }

    //  Delete Payment Record (DELETE) 
    if ($section === 'payment' && $action === 'delete') {

        $paymentId = (int) ($_GET['id'] ?? 0);

        $stmt = $pdo->prepare("
            DELETE FROM payment
            WHERE payment_id = ?
        ");

        $stmt->execute([
            $paymentId
            ]);

        $_SESSION['alert'] = 'Payment record deleted successfully';

        header("Location: index.php?section=payment");
        exit;
    }

          if($section === 'payment') {

    // Fetch Clients for payment form
    $stmt = $pdo->query("
        SELECT
            client_id,
            client_first_name,
            client_last_name
        FROM clients
        ORDER BY client_last_name, client_first_name
    ");

    $clients = $stmt->fetchAll();


    // Fetch Lots for payment form
    $stmt = $pdo->query("
        SELECT
            lot_id,
            deceased_name,
            lot_owner,
            lot_category
        FROM lots
        ORDER BY deceased_name
    ");

    $lots = $stmt->fetchAll();


    // Fetch Payment Records for table
   $stmt = $pdo->query("
    SELECT
        payment.payment_id,
        payment.payment_date,
        payment.verified_at,
        payment.amount,

        clients.client_first_name,
        clients.client_last_name,

        lots.deceased_name,
        lots.lot_owner

    FROM payment

    INNER JOIN clients
        ON payment.client_id = clients.client_id

    INNER JOIN lots
        ON payment.lot_id = lots.lot_id

    ORDER BY payment.payment_id DESC
");

$paymentRecords = $stmt->fetchAll();
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
        
        /* Materialize Base Typography */
        body {
            background: #f5f5f5; /* Material Grey 100 */
            font-family: Roboto, system-ui, -apple-system, sans-serif;
            color: #212121; /* Material Grey 900 */
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .dashboard { max-width: 1300px; width: 100%; }

        /* Materialize Standard Card */
        .stat-card, .chart-card, .recent-borrows {
            background: #ffffff;
            border-radius: 2px;
            box-shadow: 0 2px 2px 0 rgba(0,0,0,0.14), 
                        0 3px 1px -2px rgba(0,0,0,0.12), 
                        0 1px 5px 0 rgba(0,0,0,0.2);
            transition: box-shadow 0.3s;
        }
        .stat-card:hover, .chart-card:hover, .recent-borrows:hover {
            box-shadow: 0 4px 5px 0 rgba(0,0,0,0.14), 
                        0 1px 10px 0 rgba(0,0,0,0.12), 
                        0 2px 4px -1px rgba(0,0,0,0.3);
        }

        /* ---- KPI CARDS ---- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            border-top: 3px solid #1976d2; /* Material Blue Accent */
        }
        .stat-card:nth-child(2) { border-top-color: #4caf50; } /* Green */
        .stat-card:nth-child(3) { border-top-color: #ff9800; } /* Orange */
        .stat-card:nth-child(4) { border-top-color: #f44336; } /* Red */

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .stat-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 500;
            color: #757575; /* Material Grey 600 */
        } .stat-header .material-icons {
            font-size: 1.8rem;
            color: #bdbdbd; /* Material Grey 400 */
        } .stat-number { 
            font-size: 2.5rem; 
            font-weight: 400; 
            color: #212121; 
            line-height: 1.2; 
        } .stat-sub { 
            font-size: 0.85rem; 
            color: #9e9e9e; 
            margin-top: 0.3rem; 
        }
        /* ---- CHARTS ---- */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        } .chart-card {
            padding: 1.5rem;
        } .chart-title {
            font-size: 1.1rem;
            font-weight: 500;
            color: #212121;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 0.8rem;
        } .chart-title span {
            font-weight: 500;
            color: #1976d2;
            font-size: 0.75rem;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        } .chart-title span .material-icons {
            font-size: 1rem;
        }
        canvas { 
            display: block; 
            width: 100% !important; 
            height: auto !important; 
            max-height: 200px; 
        }
        /* ---- RECENT BORROWS ---- */
        .recent-borrows {
            grid-column: 1 / -1;
            padding: 1.5rem;
        } .recent-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 0.8rem;
        } .recent-header h3 {
            font-weight: 500;
            font-size: 1.1rem;
            color: #212121;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        } .recent-header h3 .material-icons {
            color: #1976d2;
        } .recent-header a {
            font-size: 0.85rem;
            color: #1976d2;
            font-weight: 500;
            text-transform: uppercase;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.2rem;
        } .recent-header a:hover {
            text-decoration: underline;
        } .recent-header a .material-icons {
            font-size: 1rem;
        } .borrow-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid #eeeeee;
            font-size: 0.95rem;
        } .borrow-row:last-child { border-bottom: none; }
        .borrow-student {
            font-weight: 500;
            color: #424242;
            width: 30%;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        } .borrow-book {
            color: #616161;
            width: 45%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .borrow-student .material-icons,
        .borrow-book .material-icons {
            font-size: 1.1rem;
            color: #9e9e9e;
        } .borrow-status {
            width: 100px;
            justify-content: center;
            font-size: 0.75rem;
            padding: 0.3rem 0.8rem;
            border-radius: 16px; /* Chip border radius */
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        } .borrow-status .material-icons {
            font-size: 0.9rem;
        } .borrow-status.returned { 
            background: #e8f5e9; /* Green 50 */
            color: #2e7d32;      /* Green 800 */
        } .borrow-status.borrowed { 
            background: #fff3e0; /* Orange 50 */
            color: #ef6c00;      /* Orange 800 */
        } .footer-note {
            margin-top: 2rem;
            text-align: center;
            font-size: 0.8rem;
            color: #9e9e9e;
            letter-spacing: 0.5px;
        } @media (max-width: 760px) {
            .charts-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .borrow-student,
            .borrow-book { width: auto; flex: 1; }
            .borrow-row { flex-wrap: wrap; gap: 0.5rem; }
        }

        /* ================= MANAGER PAGES (clients / lots / payment) ================= */
        .page-card {
            background: #ffffff;
            border-radius: 2px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 2px 0 rgba(0,0,0,0.14),
                        0 3px 1px -2px rgba(0,0,0,0.12),
                        0 1px 5px 0 rgba(0,0,0,0.2);
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 0.8rem;
        } .page-header h3 {
            font-weight: 500;
            font-size: 1.1rem;
            color: #212121;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        } .page-header h3 .material-icons {
            color: #1976d2;
        }
        .form-title {
            font-weight: 500;
            font-size: 1.1rem;
            color: #424242;
            margin-bottom: 1.25rem;
        }

        /* Buttons */
        .btn, .btn-flat {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            border: none;
            border-radius: 2px;
            padding: 0.6rem 1.2rem;
            font: 500 0.85rem Roboto, system-ui, -apple-system, sans-serif;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s;
        } .btn {
            background: #1976d2;
            color: #ffffff;
            box-shadow: 0 2px 2px 0 rgba(0,0,0,0.14),
                        0 3px 1px -2px rgba(0,0,0,0.12),
                        0 1px 5px 0 rgba(0,0,0,0.2);
        } .btn:hover { background: #1e88e5; }
        .btn .material-icons { font-size: 1.1rem; }
        .btn-flat {
            background: transparent;
            color: #1976d2;
        } .btn-flat:hover { background: #e3f2fd; }

        /* Forms */
        .form { max-width: 480px; }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            margin-bottom: 1.25rem;
        } .form-group label {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 500;
            color: #757575;
        } .form-group input,
        .form-group select {
            font: inherit;
            font-size: 0.95rem;
            color: #212121;
            padding: 0.6rem 0;
            background: transparent;
            border: none;
            border-bottom: 1px solid #9e9e9e;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        } .form-group input:focus,
        .form-group select:focus {
            border-bottom-color: #1976d2;
            box-shadow: 0 1px 0 0 #1976d2;
        }
        .form-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }

        /* Tables */
        .table-wrap { overflow-x: auto; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95rem;
        } .data-table th {
            text-align: left;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 500;
            color: #757575;
            padding: 0.8rem 0.8rem;
            border-bottom: 1px solid #e0e0e0;
            white-space: nowrap;
        } .data-table td {
            padding: 0.8rem;
            color: #424242;
            border-bottom: 1px solid #eeeeee;
            vertical-align: middle;
        } .data-table tbody tr:hover { background: #fafafa; }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .table-empty {
            text-align: center;
            color: #9e9e9e;
            padding: 1.5rem 0;
        }

        /* Row actions */
        .action-link {
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            text-decoration: none;
            color: #1976d2;
            margin-right: 0.8rem;
        } .action-link:hover { text-decoration: underline; }
        .action-link .material-icons { font-size: 1rem; }
        .action-link.danger { color: #f44336; }
        .action-link.success { color: #2e7d32; }

        /* Status chips */
        .chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
            min-width: 110px;
            font-size: 0.75rem;
            padding: 0.3rem 0.8rem;
            border-radius: 16px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        } .chip .material-icons { font-size: 0.9rem; }
        .chip.paid   { background: #e8f5e9; color: #2e7d32; }
        .chip.unpaid { background: #fff3e0; color: #ef6c00; }
        .chip.rejected { background: #ffebee; color: #c62828; }

        /* Notification (plain text) */
        .notice {
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
            color: #424242;
        }
        .notice div { display: inline; }
        .notice a {
            margin-left: 0.4rem;
            font-weight: 500;
            color: #1976d2;
            text-decoration: none;
        } .notice a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <div class="dashboard">

    <?php 
    $pendingLotsCount = (int) $pdo->query("
        SELECT COUNT(*)
        FROM lots
        WHERE lot_status = 'Pending'
        ")->fetchColumn();
    ?>

    <?php if ($pendingLotsCount > 0): ?>
        <div class="notice">
            <div><strong>Notification:</strong> You have <strong><?= $pendingLotsCount ?></strong> pending lot request(s) waiting for approval.</div>
            <a href="index.php?section=lots">Review Now</a>
        </div>
    <?php endif; ?>

    <?php if ($section === 'clients'): ?>
        <div class="page-card">
            <div class="page-header">
                <h3><span class="material-icons">people</span> Clients</h3>
                <a class="btn" href="index.php?section=clients&action=create">
                    <span class="material-icons">add</span> Add Client
                </a>
            </div>

            <?php if ($action === 'create'): ?>

                <h4 class="form-title">Add Client</h4>

                <form class="form" method="POST">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="client_first_name" required />
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="client_last_name" required />
                    </div>
                    <div class="form-group">
                        <label>Contact</label>
                        <input type="text" name="client_contact" required />
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Save</button>
                        <a class="btn-flat" href="index.php?section=clients">Cancel</a>
                    </div>
                </form>

            <?php elseif ($action === 'update'): ?>

                <h4 class="form-title">Update Client</h4>

                <form class="form" method="POST">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="client_first_name"
                               value="<?= htmlspecialchars($client['client_first_name'] ?? '') ?>" required />
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="client_last_name"
                               value="<?= htmlspecialchars($client['client_last_name'] ?? '') ?>" required />
                    </div>
                    <div class="form-group">
                        <label>Contact</label>
                        <input type="text" name="client_contact"
                               value="<?= htmlspecialchars($client['client_contact'] ?? '') ?>" required />
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Save</button>
                        <a class="btn-flat" href="index.php?section=clients">Cancel</a>
                    </div>
                </form>

            <?php else: ?>

                <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Contact</th>
                        <th>Created At</th>
                        <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clients)): ?>
                            <tr><td colspan="6" class="table-empty">No clients yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($clients as $client): ?>
                            <tr>
                                <td><?= htmlspecialchars($client['client_id']) ?></td>
                                <td><?= htmlspecialchars($client['client_first_name']) ?></td>
                                <td><?= htmlspecialchars($client['client_last_name']) ?></td>
                                <td><?= htmlspecialchars($client['client_contact']) ?></td>
                                <td><?= htmlspecialchars($client['client_created_at'] ?? '') ?></td>
                                <td>
                                    <a class="action-link" href="index.php?section=clients&action=update&id=<?= $client['client_id'] ?>">Edit</a>
                                    <a class="action-link danger"
                                       href="index.php?section=clients&action=delete&id=<?= $client['client_id'] ?>"
                                       onclick="return confirm('Are you sure deleting this client?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($section === 'lots'): ?>
        <div class="page-card">
            <div class="page-header">
                <h3><span class="material-icons">terrain</span> Lots</h3>
                <a class="btn" href="index.php?section=lots&action=create">
                    <span class="material-icons">add</span> Add Lot
                </a>
            </div>

            <?php if ($action === 'create'): ?>

                <h4 class="form-title">Add Lot</h4>

                <form class="form" method="POST">
                    <div class="form-group">
                        <label>Deceased Name:</label>
                        <input type="text" name="deceased_name" required />
                    </div>
                    <div class="form-group">
                        <label>Owner:</label>
                        <input type="text" name="lot_owner" required />
                    </div>
                    <div class="form-group">
                        <label>Category:</label>
                        <input type="text" name="lot_category" required />
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Save</button>
                        <a class="btn-flat" href="index.php?section=lots">Cancel</a>
                    </div>
                </form>

            <?php elseif ($action === 'update'): ?>

                <h4 class="form-title">Update Lot</h4>

                <form class="form" method="POST">
                    <div class="form-group">
                        <label>Deceased Name:</label>
                        <input type="text" name="deceased_name"
                               value="<?= htmlspecialchars($lot['deceased_name'] ?? '') ?>" required />
                    </div>
                    <div class="form-group">
                        <label>Owner</label>
                        <input type="text" name="lot_owner"
                               value="<?= htmlspecialchars($lot['lot_owner'] ?? '') ?>" required />
                    </div>
                    <div class="form-group">
                        <label>Category:</label>
                        <input type="text" name="lot_category"
                               value="<?= htmlspecialchars($lot['lot_category'] ?? '') ?>" required />
                    </div>
                    <div class="form-actions">
                        <button class="btn" type="submit">Update</button>
                        <a class="btn-flat" href="index.php?section=lots">Cancel</a>
                    </div>
                </form>

            <?php else: ?>

                <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                        <th>ID</th>
                        <th>Deceased Name</th>
                        <th>Owner</th>
                        <th>Location</th>
                        <th>Reserved At</th>
                        <th>Status</th>
                        <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lots)): ?>
                            <tr><td colspan="7" class="table-empty">No lots yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($lots as $lot): ?>
                            <?php $lotStatus = $lot['lot_status']; ?>
                            <tr>
                                <td><?= htmlspecialchars($lot['lot_id']) ?></td>
                                <td><?= htmlspecialchars($lot['deceased_name']) ?></td>
                                <td><?= htmlspecialchars($lot['lot_owner']) ?></td>
                                <td><?= htmlspecialchars($lot['lot_category']) ?></td>
                                <td><?= htmlspecialchars($lot['lot_reserved_at'] ?? '') ?></td>
                                <td>
                                    <span class="chip <?= $lotStatus === 'Approved' ? 'paid' : ($lotStatus === 'Rejected' ? 'rejected' : 'unpaid') ?>">
                                        <span class="material-icons"><?= $lotStatus === 'Approved' ? 'check_circle' : ($lotStatus === 'Rejected' ? 'cancel' : 'schedule') ?></span>
                                        <?= htmlspecialchars($lotStatus) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($lot['lot_status'] === 'Pending'): ?>
                                        <a class="action-link success" href="index.php?section=lots&action=approve&id=<?= $lot['lot_id'] ?>"
                                           onclick="return confirm('Approve this lot reservation?');">Approve</a>
                                        <a class="action-link danger" href="index.php?section=lots&action=reject&id=<?= $lot['lot_id'] ?>"
                                           onclick="return confirm('Reject this lot reservation?');">Reject</a>
                                    <?php endif; ?>
                                    <a class="action-link" href="index.php?section=lots&action=update&id=<?= $lot['lot_id'] ?>">Edit</a>
                                    <a class="action-link danger"
                                       href="index.php?section=lots&action=delete&id=<?= $lot['lot_id'] ?>"
                                       onclick="return confirm('Are you sure deleting this lot?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($section === 'payment'): ?>
        <div class="page-card">
            <div class="page-header">
                <h3><span class="material-icons">receipt_long</span> Payment</h3>
                <a class="btn" href="index.php?section=payment&action=create">
                    <span class="material-icons">add</span> Create Payment
                </a>
            </div>

            <?php if ($action === 'create'): ?>

                <h4 class="form-title">Create Payment</h4>

                <form class="form" method="POST">
                    <div class="form-group">
                        <label>Client:</label>
                        <select name="client_id" required>
                            <option value="">-- Select Client --</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?= $client['client_id'] ?>">
                                    <?= htmlspecialchars($client['client_first_name'] . ' ' . $client['client_last_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Lots:</label>
                        <select name="lot_id" required>
                            <option value="">-- Select Lot --</option>
                            <?php foreach ($lots as $lot): ?>
                                <option value="<?= $lot['lot_id'] ?>">
                                    <?= htmlspecialchars($lot['deceased_name'] . '('. $lot['lot_category']. ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Amount</label>
                        <input type="number" name="amount" step="0.01" min="1" placeholder="0.00" required>
                    </div>

                    <div class="form-actions">
                        <button class="btn" type="submit">Save Payment</button>
                        <a class="btn-flat" href="index.php?section=payment">Cancel</a>
                    </div>
                </form>

            <?php else: ?>

                <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                        <th>Payment ID</th>
                        <th>Client Name</th>
                        <th>Deceased Name</th>
                        <th>Amount Paid</th>
                        <th>Verification Date</th>
                        <th>Payment Status</th>
                        <th>Status</th>
                        <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($paymentRecords)): ?>
                            <tr><td colspan="8" class="table-empty">No payment records yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($paymentRecords as $payment): ?>
                            <tr>
                                <td><?= htmlspecialchars($payment['payment_id']) ?></td>
                                <td><?= htmlspecialchars($payment['client_first_name'] . ' ' . $payment['client_last_name']) ?></td>
                                <td><?= htmlspecialchars($payment['deceased_name']) ?></td>
                                <td>₱<?= htmlspecialchars(number_format((float)$payment['amount'], 2)) ?></td>
                                <td><?= htmlspecialchars($payment['payment_date']) ?></td>
                                <td>
                                    <?php if ($payment['verified_at'] === null): ?>
                                        Not Verified Yet
                                    <?php else: ?>
                                        <?= htmlspecialchars($payment['verified_at']) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($payment['verified_at'] !== null): ?>
                                        <span class="chip paid"><span class="material-icons">check_circle</span> Paid</span>
                                    <?php else: ?>
                                        <span class="chip unpaid"><span class="material-icons">schedule</span> Unpaid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($payment['verified_at'] === null): ?>
                                        <a class="action-link success"
                                           href="index.php?section=payment&action=approve&id=<?= $payment['payment_id'] ?>"
                                           onclick="return confirm('Verify and approve this reservation?');">Approve</a>
                                    <?php else: ?>
                                        Paid
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

            <?php endif; ?>
        </div>
    <?php endif; ?>

    </div>

    <?php if (isset($_SESSION['alert'])): ?>
        <script>
            alert(<?= json_encode($_SESSION['alert']) ?>);
        </script>
        <?php unset($_SESSION['alert']); ?>
    <?php endif; ?>



</body>
</html>

