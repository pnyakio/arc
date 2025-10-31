<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
  header('Location: admin-login.php');
  exit;
}

$facility_id = $_GET['id'] ?? 0;
$facility = null;

if ($facility_id) {
  $stmt = $pdo->prepare('SELECT * FROM facilities WHERE facility_id = ?');
  $stmt->execute([$facility_id]);
  $facility = $stmt->fetch();
}

if (!$facility) {
  header('Location: manage_facilities.php');
  exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $facility_name = $_POST['facility_name'] ?? '';
  $capacity = $_POST['capacity'] ?? 0;
  $price = $_POST['price'] ?? 0;
  $description = $_POST['description'] ?? '';

  $stmt = $pdo->prepare('UPDATE facilities SET facility_name=?, capacity=?, price=?, description=? WHERE facility_id=?');
  $stmt->execute([$facility_name, $capacity, $price, $description, $facility_id]);
  $msg = 'Facility updated successfully!';
  // Refresh facility data
  $stmt->execute([$facility_id]);
  $facility = $stmt->fetch();
}
?>
<!doctype html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Edit Facility</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'><div class='card'>
  <h2>Edit Facility: <?= htmlspecialchars($facility['facility_name']) ?></h2>
  <p><a href='manage_facilities.php' class='btn-ghost'>← Back to Facilities</a></p>
  <?php if ($msg) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>
  <form method='post'>
    <label>Name <input name='facility_name' value='<?= htmlspecialchars($facility['facility_name']) ?>' required></label>
    <label>Capacity <input type='number' name='capacity' value='<?= htmlspecialchars($facility['capacity']) ?>' required min='1'></label>
    <label>Price (Ksh) <input type='number' name='price' value='<?= htmlspecialchars($facility['price']) ?>' required min='0' step='0.01'></label>
    <label>Description <textarea name='description'><?= htmlspecialchars($facility['description']) ?></textarea></label>
    <button class='btn' type='submit'>Update Facility</button>
  </form>
</div></div>
</body>
</html>