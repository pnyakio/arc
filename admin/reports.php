<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
  header('Location: admin-login.php');
  exit;
}

// Fetch some basic report data
$total_bookings = $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$total_facility_bookings = $pdo->query('SELECT COUNT(*) FROM facility_bookings')->fetchColumn();
$total_revenue = $pdo->query('SELECT SUM(amount) FROM payments WHERE status = "paid"')->fetchColumn();
$pending_transport = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending_transport_approval'")->fetchColumn();
$available_vehicles = $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'available'")->fetchColumn();
$available_facilities = $pdo->query("SELECT COUNT(*) FROM facilities WHERE status = 'available'")->fetchColumn();
?>
<!doctype html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Admin Reports</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
  <div class='card'>
    <h2>Admin Reports</h2>
    <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

    <div class="card-grid">
      <div class="card-stat">
        <h3>Total Bookings</h3>
        <p><?= (int)$total_bookings ?></p>
      </div>
      <div class="card-stat">
        <h3>Facility Bookings</h3>
        <p><?= (int)$total_facility_bookings ?></p>
      </div>
      <div class="card-stat">
        <h3>Total Revenue</h3>
        <p class="ksh">Ksh <?= number_format($total_revenue, 2) ?></p>
      </div>
      <div class="card-stat">
        <h3>Pending Transport</h3>
        <p><?= (int)$pending_transport ?></p>
      </div>
    </div>

    <h3>Detailed Activity (Placeholder)</h3>
    <p>A more detailed report with filters and export options would be implemented here.</p>

  </div>
</div>
</body>
</html>