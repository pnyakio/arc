<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header('Location: arc-portal.php');
    exit;
}

$booking_id = $_GET['booking_id'] ?? 0;
if (!$booking_id) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT b.*, c.name as client_name, f.facility_name, s.name as service_name FROM bookings b LEFT JOIN clients c ON b.client_id=c.client_id LEFT JOIN facilities f ON b.facility_id=f.facility_id LEFT JOIN services s ON b.service_id=s.service_id WHERE b.booking_id = ?");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking || $booking['status'] !== 'pending_transport_approval') {
    header('Location: dashboard.php');
    exit;
}

// Fetch vehicles that can accommodate the number of people
$num_people = $booking['num_people'] ?? 1;
$vehicle_stmt = $pdo->prepare('SELECT v.*, (SELECT name FROM vehicle_categories vc WHERE vc.category_id=v.category_id) as category_name FROM vehicles v WHERE v.status="available" AND v.capacity >= ? ORDER BY v.capacity ASC');
$vehicle_stmt->execute([$num_people]);
$vehicles = $vehicle_stmt->fetchAll();
$drivers = $pdo->query('SELECT * FROM drivers')->fetchAll();

?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>Approve Transport</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Approve Transport for Booking No. <?= htmlspecialchars($booking['booking_id']) ?></h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <div>
            <p><strong>Client:</strong> <?= htmlspecialchars($booking['client_name']) ?></p>
            <p><strong>Service:</strong> <?= htmlspecialchars($booking['service_name']) ?></p>
            <p><strong>Facility:</strong> <?= htmlspecialchars($booking['facility_name']) ?></p>
            <p><strong>Number of People:</strong> <?= htmlspecialchars($booking['num_people'] ?? 'Not specified') ?></p>
            <p><strong>Dates:</strong> <?= htmlspecialchars($booking['start_date']) ?> to <?= htmlspecialchars($booking['end_date']) ?></p>
            <p><strong>Pickup:</strong> <?= htmlspecialchars($booking['pickup_county']) ?>, <?= htmlspecialchars($booking['pickup_town']) ?> at <?= htmlspecialchars($booking['pickup_time']) ?></p>
        </div>

        <form method='post' action='allocate.php'>
            <input type='hidden' name='booking_id' value='<?= $booking['booking_id'] ?>'>
            <label>Vehicle
                <select name='vehicle_id' required>
                    <?php if (empty($vehicles)): ?>
                        <option value="">No suitable vehicles available</option>
                    <?php else: ?>
                        <?php foreach ($vehicles as $v): ?><option value='<?= $v['vehicle_id'] ?>'><?= htmlspecialchars($v['plate_number']) ?> (<?= htmlspecialchars($v['category_name']) ?>, Capacity: <?= $v['capacity'] ?>)</option><?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </label>
            <label>Driver
                <select name='driver_id' required>
                    <?php foreach ($drivers as $d): ?><option value='<?= $d['driver_id'] ?>'><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>One-Way Trip Cost (Ksh)<input type='number' name='cost' required min='0' step='0.01'></label>
            <label>Note (Optional)<input name='note'></label>
            <button class='btn' type='submit'>Allocate & Approve</button>
        </form>
    </div>
</div>
</body>
</html>