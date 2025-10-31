<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user'])) {
    header('Location: client-login.php');
    exit;
}

$booking_id = $_GET['id'] ?? 0;
$client_id = $_SESSION['user']['client_id'];

$stmt = $pdo->prepare("SELECT b.*, f.facility_name, f.price as facility_price FROM bookings b JOIN facilities f ON b.facility_id = f.facility_id WHERE b.booking_id = ? AND b.client_id = ?");
$stmt->execute([$booking_id, $client_id]);
$booking = $stmt->fetch();

if (!$booking) {
    // Redirect to dashboard if booking not found or doesn't belong to the user
    header('Location: dashboard.php');
    exit;
}

// Calculate number of nights for facility cost
$start_date = new DateTime($booking['start_date']);
$end_date = new DateTime($booking['end_date']);
$nights = $end_date->diff($start_date)->days;
$facility_cost = $nights > 0 ? $nights * $booking['facility_price'] : $booking['facility_price']; // Assume at least 1 night cost

?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>Booking Confirmation</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Booking Request Received!</h2>
        <p style="font-size: 1.1em; color: var(--success);">Thank you! Your transport request for booking No. <?= htmlspecialchars($booking['booking_id']) ?> has been submitted successfully.</p>
        
        <div style="border-top: 1px solid var(--medium-gray); margin-top: 1.5rem; padding-top: 1.5rem;">
            <h3>Next Steps</h3>
            <p>Your request is now <strong>awaiting approval</strong>. Once the transport is approved and a cost is assigned, you will be able to make a payment from your dashboard.</p>
        </div>

        <div style="border-top: 1px solid var(--medium-gray); margin-top: 1.5rem; padding-top: 1.5rem;">
            <h3>Booking Summary & Estimated Cost</h3>
            <p><strong>Facility:</strong> <?= htmlspecialchars($booking['facility_name']) ?></p>
            <p><strong>Dates:</strong> <?= htmlspecialchars($booking['start_date']) ?> to <?= htmlspecialchars($booking['end_date']) ?> (<?= $nights ?> nights)</p>
            
            <table class="activity" style="margin-top: 1rem;">
                <tr>
                    <td>Facility Cost (<?= $nights ?> nights)</td>
                    <td style="text-align:right;">Ksh <?= number_format($facility_cost, 2) ?></td>
                </tr>
                <tr>
                    <td>Transport Cost</td>
                    <td style="text-align:right;"><strong>Pending Approval</strong></td>
                </tr>
            </table>
        </div>

        <div style="margin-top: 2rem; display: flex; gap: 1rem; justify-content: flex-start;">
            <a href="dashboard.php#my-activities" class="btn">View My Activities</a>
            <a href="dashboard.php" class="btn">Go to Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>