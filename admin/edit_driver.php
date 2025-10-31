<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
  header('Location: admin-login.php');
  exit;
}

$driver_id = $_GET['id'] ?? 0;
$driver = null;

if ($driver_id) {
  $stmt = $pdo->prepare('SELECT * FROM drivers WHERE driver_id = ?');
  $stmt->execute([$driver_id]);
  $driver = $stmt->fetch();
}

if (!$driver) {
  header('Location: manage_drivers.php');
  exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = $_POST['name'] ?? '';
  $phone = $_POST['phone'] ?? '';

  $stmt = $pdo->prepare('UPDATE drivers SET name=?, phone=? WHERE driver_id=?');
  $stmt->execute([$name, $phone, $driver_id]);
  $msg = 'Driver updated successfully!';
  // Refresh driver data
  $stmt = $pdo->prepare('SELECT * FROM drivers WHERE driver_id = ?');
  $stmt->execute([$driver_id]);
  $driver = $stmt->fetch();
}
?>
<!doctype html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Edit Driver</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'><div class='card'>
  <h2>Edit Driver: <?= htmlspecialchars($driver['name']) ?></h2>
  <p><a href='manage_drivers.php' class='btn-ghost'>← Back to Drivers</a></p>
  <?php if ($msg) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>
  <form method='post'>
    <label>Name <input name='name' value='<?= htmlspecialchars($driver['name']) ?>' required></label>
    <label>Phone <input type='text' name='phone' value='<?= htmlspecialchars($driver['phone']) ?>' required></label>
    <button class='btn' type='submit'>Update Driver</button>
  </form>
</div></div>
</body>
</html>