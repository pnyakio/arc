<?php
session_start();
require '../db.php';
require '../config.php';
require '../mpesa_handler.php';
if (!isset($_SESSION['user'])) {
    header('Location: client-login.php');
    exit;
}

$booking_id = $_GET['booking_id'] ?? 0;
$client_id = $_SESSION['user']['client_id'];

$stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ? AND client_id = ? AND status = 'transport_approved' AND paid = 0");
$stmt->execute([$booking_id, $client_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: dashboard.php');
    exit;
}

$err = '';
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? '';
    // Basic phone validation
    if (strlen($phone) >= 10) {
        // --- Initiate M-Pesa STK Push ---
        $amount = $booking['cost'];
        $result = initiate_stk_push($phone, $amount, $booking_id);
        
        if ($result['success']) {
            $success_msg = $result['message'];
        } else {
            $err = $result['message'];
        }
    } else {
        $err = "Please enter a valid phone number.";
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>Make Payment</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Pay for Booking No. <?= htmlspecialchars($booking['booking_id']) ?></h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <p>You are about to pay <strong>Ksh <?= number_format($booking['cost'] ?? 0, 2) ?></strong> for your transport booking.</p>

        <?php if ($err) echo '<p style="color:var(--danger); font-weight:bold;">' . htmlspecialchars($err) . '</p>'; ?>
        <?php if ($success_msg) echo '<p style="color:var(--success); font-weight:bold;">' . htmlspecialchars($success_msg) . '</p>'; ?>

        <form method="post">
            <label>M-Pesa Phone Number</label>
            <input type="text" name="phone" placeholder="e.g., 0712345678" required>
            <button type="submit" class="btn">Pay with M-Pesa</button>
        </form>
    </div>
</div>
</body>
</html>