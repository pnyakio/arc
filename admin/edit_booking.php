<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header('Location: arc-portal.php');
    exit;
}

$booking_id = $_GET['id'] ?? 0;
if (!$booking_id) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT b.*, c.name as client_name FROM bookings b JOIN clients c ON b.client_id = c.client_id WHERE b.booking_id = ?");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: dashboard.php');
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_cost = $_POST['cost'] ?? null;
    if (is_numeric($new_cost) && $new_cost >= 0) {
        $update_stmt = $pdo->prepare("UPDATE bookings SET cost = ? WHERE booking_id = ?");
        $update_stmt->execute([$new_cost, $booking_id]);
        $msg = 'Cost updated successfully!';
        // Refresh booking data
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
    } else {
        $msg = 'Invalid cost amount.';
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>Edit Booking Cost</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Edit Cost for Booking No. <?= htmlspecialchars($booking['booking_id']) ?></h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>
        <p><strong>Client:</strong> <?= htmlspecialchars($booking['client_name']) ?></p>
        <p><strong>Current Cost:</strong> Ksh <?= number_format($booking['cost'], 2) ?></p>

        <?php if ($msg) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>

        <form method='post'>
            <label>New Total Cost (Ksh)<input type='number' name='cost' value="<?= htmlspecialchars($booking['cost']) ?>" required min='0' step='0.01'></label>
            <button class='btn' type='submit'>Update Cost</button>
        </form>
    </div>
</div>
</body>
</html>