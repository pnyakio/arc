<?php
session_start();
require '../db.php';
if(!isset($_SESSION['user'])){ header('Location: client-login.php'); exit; }
$user = $_SESSION['user'];
$stmt = $pdo->prepare('SELECT b.*, s.name as service_name, f.facility_name, v.plate_number, d.name as driver_name FROM bookings b LEFT JOIN services s ON b.service_id=s.service_id LEFT JOIN facilities f ON b.facility_id=f.facility_id LEFT JOIN vehicles v ON b.vehicle_id=v.vehicle_id LEFT JOIN drivers d ON b.driver_id=d.driver_id WHERE b.client_id = ? ORDER BY b.created_at DESC');
$stmt->execute([$user['client_id']]);
$bookings = $stmt->fetchAll();
?>
<!doctype html><html><head><meta charset='utf-8'><title>Client Dashboard</title><link rel='stylesheet' href='../assets/style.css?v=1.2'></head><body><div class="wrap"><div class="card"><h2>Welcome, <?=htmlspecialchars($user['username'])?></h2><p><a href="book_facility.php" class="btn">Book Facility</a> <a href="book_transport.php" class="btn">Book Transport</a> <a href="client-logout.php" class="btn outline">Logout</a></p>
<h3>My Bookings</h3>
<?php if(empty($bookings)) echo '<p>No bookings yet.</p>'; else { ?>
<table style="width:100%;border-collapse:collapse"><tr><th>#</th><th>Service</th><th>Facility</th><th>Dates</th><th>Status</th><th>Vehicle/Driver</th></tr>
<?php foreach($bookings as $i=>$b): ?>
<tr><td><?= $i+1 ?></td><td><?= htmlspecialchars($b['service_name']) ?></td><td><?= htmlspecialchars($b['facility_name']) ?></td><td><?= htmlspecialchars($b['start_date']) ?> to <?= htmlspecialchars($b['end_date']) ?></td><td><?= htmlspecialchars($b['status']) ?></td><td><?php if($b['status']=='transport_approved') echo htmlspecialchars($b['plate_number']).' - '.htmlspecialchars($b['driver_name']); else echo 'Pending allocation'; ?></td></tr>
<?php endforeach; ?></table>
<?php } ?>
<p><a href="../index.php">Back to Home</a></p>
</div></div></body></html>
