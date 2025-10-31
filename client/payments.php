<?php
session_start();
require '../db.php';

// Session and role check
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'client') {
    header('Location: client-login.php');
    exit;
}

$user = $_SESSION['user'];
$client_id = $user['client_id'];

// SQL query to get payments for the client
$stmt = $pdo->prepare(
    "SELECT p.*, b.booking_id 
     FROM payments p 
     JOIN bookings b ON p.booking_id = b.booking_id 
     WHERE b.client_id = ? 
     ORDER BY p.created_at DESC"
);
$stmt->execute([$client_id]);
$payments = $stmt->fetchAll();

?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>My Payments</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>My Payments</h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <?php if (empty($payments)): ?>
            <p>You have not made any payments yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="activity">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Booking ID</th>
                            <th>Amount (Ksh)</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Reference</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= htmlspecialchars($payment['payment_id']) ?></td>
                                <td>No. <?= htmlspecialchars($payment['booking_id']) ?></td>
                                <td><?= number_format($payment['amount'], 2) ?></td>
                                <td><?= htmlspecialchars($payment['method']) ?></td>
                                <td><?= htmlspecialchars($payment['status']) ?></td>
                                <td><?= htmlspecialchars($payment['reference']) ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($payment['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>