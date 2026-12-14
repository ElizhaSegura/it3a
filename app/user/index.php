<?php
require_once '../../config/config.php';

requireRole('user');

$section = $_GET['section'] ?? 'clients';
$action = $_GET['action'] ?? '';

// ==================== CLIENTS ====================
if ($section === 'clients') {
    $stmt = $pdo->query("
        SELECT *
        FROM clients
        ORDER BY client_id DESC
    ");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ==================== LOTS ====================
if ($section === 'lots') {
    $stmt = $pdo->query("SELECT * FROM lots ORDER BY lot_id DESC");
    $lots = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($section === 'lots' && $action === 'update') {
    $lotId = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM lots WHERE lot_id = ?");
    $stmt->execute([$lotId]);
    $lot = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $deceasedName = trim($_POST['deceased_name'] ?? '');
        $lotOwner = trim($_POST['lot_owner'] ?? '');
        $lotCategory = trim($_POST['lot_category'] ?? '');

        if ($deceasedName !== '' && $lotOwner !== '' && $lotCategory !== '') {
            $stmt = $pdo->prepare("
                UPDATE lots
                SET deceased_name = ?, lot_owner = ?, lot_category = ?
                WHERE lot_id = ?
            ");
            $stmt->execute([$deceasedName, $lotOwner, $lotCategory, $lotId]);
            $_SESSION['alert'] = 'Lot updated successfully';
            header('Location: index.php?section=lots');
            exit;
        }
    }
}

// ==================== PAYMENT ====================
if ($section === 'payment') {
    $stmt = $pdo->query("
        SELECT client_id, client_first_name, client_last_name
        FROM clients
        ORDER BY client_last_name, client_first_name
    ");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT 
            lot_id,
            deceased_name, 
            lot_owner, 
            lot_category
        FROM lots
        WHERE lot_status = 'Approved'
        ORDER BY deceased_name
    ");
    $lots = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT
            payment.payment_id,
            payment.amount,
            payment.payment_date,
            payment.verified_at,
            payment.payment_status,

            clients.client_first_name,
            clients.client_last_name,

            lots.deceased_name,
            lots.lot_owner

        FROM payment

        INNER JOIN clients ON payment.client_id = clients.client_id
        INNER JOIN lots ON payment.lot_id = lots.lot_id
        ORDER BY payment.payment_id DESC
    ");
    $paymentRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($section === 'payment' && $action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = (int) ($_POST['client_id'] ?? 0);
    $lotId = (int) ($_POST['lot_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);

    if ($clientId > 0 && $lotId > 0 && $amount > 0) {
        $stmt = $pdo->prepare("
            SELECT payment_id
            FROM payment
            WHERE client_id = ? AND verified_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$clientId]);

        if ($stmt->fetch()) {
            $_SESSION['alert'] = 'This client has an unpaid payment. Please resolve it first.';
        } else {
            $stmt = $pdo->prepare("SELECT payment_id FROM payment WHERE lot_id = ? LIMIT 1");
            $stmt->execute([$lotId]);

            if ($stmt->fetch()) {
                $_SESSION['alert'] = 'A payment record already exists for this lot.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO payment (client_id, lot_id, amount)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$clientId, $lotId, $amount]);
                $_SESSION['alert'] = 'Payment record created. Awaiting manager verification.';
            }
        }
    }

    header('Location: index.php?section=payment');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User</title>
</head>
<body>
    <h1>Libing Things</h1>
    <nav>
        <a href="index.php?section=clients">Clients</a>
        <a href="index.php?section=lots">Lots</a>
        <a href="index.php?section=payment">Payment</a>
    </nav>
    <hr>

    <!-- CLIENTS SECTION -->
    <?php if ($section === 'clients'): ?>
        <h1>Clients</h1>

        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Contact</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><?= htmlspecialchars($client['client_id']) ?></td>
                        <td><?= htmlspecialchars($client['client_first_name']) ?></td>
                        <td><?= htmlspecialchars($client['client_last_name']) ?></td>
                        <td><?= htmlspecialchars($client['client_contact']) ?></td>
                        <td><?= htmlspecialchars($client['client_created_at'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- LOTS SECTION -->
    <?php if ($section === 'lots'): ?>
        <h1>Lots</h1>

        <?php if ($action === 'update'): ?>
            <h2>Update Lot</h2>
            <form method="POST">
                <p>
                    <label>Deceased Name</label>
                    <br>
                    <input type="text" name="deceased_name" value="<?= htmlspecialchars($lot['deceased_name'] ?? '') ?>" required>
                </p>
                <p>
                    <label>Owner</label>
                    <br>
                    <input type="text" name="lot_owner" value="<?= htmlspecialchars($lot['lot_owner'] ?? '') ?>" required>
                </p>
                <p>
                    <label>Category</label>
                    <br>
                    <input type="text" name="lot_category" value="<?= htmlspecialchars($lot['lot_category'] ?? '') ?>" required>
                </p>
                <button type="submit">Update</button>
                <a href="index.php?section=lots">Cancel</a>
            </form>
        <?php else: ?>
            <table border="1" cellpadding="8">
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
                    <?php foreach ($lots as $lot): ?>
                        <tr>
                            <td><?= htmlspecialchars($lot['lot_id']) ?></td>
                            <td><?= htmlspecialchars($lot['deceased_name']) ?></td>
                            <td><?= htmlspecialchars($lot['lot_owner']) ?></td>
                            <td><?= htmlspecialchars($lot['lot_category']) ?></td>
                            <td><?= htmlspecialchars($lot['lot_reserved_at'] ?? '') ?></td>
                            <td><?= htmlspecialchars($lot['lot_status']) ?></td>
                            <td>
                                <?php if ($lot['lot_status'] === 'Pending'): ?>
                                    <a href="index.php?section=lots&action=update&id=<?= $lot['lot_id'] ?>">Edit</a>
                                    |
                                    <a href="index.php?section=lots&action=delete&id=<?= $lot['lot_id'] ?>" onclick="return confirm('Are you sure you want to delete this lot?');">Delete</a>
                                <?php else: ?>
                                    Locked(<?= htmlspecialchars($lot['lot_status']) ?>)
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

   <!-- PAYMENT SECTION -->
    <?php if ($section === 'payment'): ?>
        <h1>Payment</h1>

        <h2>Payment Table</h2>
        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Client Name</th>
                    <th>Deceased Name</th>
                    <th>Payment Date</th>
                    <th>Verification Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($paymentRecords as $payment): ?>
                    <tr>
                        <td><?= htmlspecialchars($payment['payment_id']) ?></td>
                        <td><?= htmlspecialchars($payment['client_first_name'] . ' ' . $payment['client_last_name']) ?></td>
                        <td><?= htmlspecialchars($payment['deceased_name']) ?></td>
                        <td><?= htmlspecialchars($payment['payment_date']) ?></td>
                        <td><?= htmlspecialchars($payment['verified_at'] ?? 'Not Verified') ?></td>
                        <td><?= $payment['verified_at'] === null ? 'Unpaid' : 'Paid' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p><a href="../../auth/signout.php">Sign Out</a></p>

    <?php if (isset($_SESSION['alert'])): ?>
        <script>alert(<?= json_encode($_SESSION['alert']) ?>);</script>
        <?php unset($_SESSION['alert']); ?>
    <?php endif; ?>
</body>
</html>