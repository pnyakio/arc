<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
  header('Location: admin-login.php');
  exit;
}

$vehicle_id = $_GET['id'] ?? 0;
$vehicle = null;

if ($vehicle_id) {
  $stmt = $pdo->prepare('SELECT * FROM vehicles WHERE vehicle_id = ?');
  $stmt->execute([$vehicle_id]);
  $vehicle = $stmt->fetch();
}

if (!$vehicle) {
  header('Location: manage_vehicles.php');
  exit;
}

$categories = $pdo->query('SELECT * FROM vehicle_categories ORDER BY name')->fetchAll();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $plate_number = $_POST['plate_number'] ?? '';
  $car_type = $_POST['car_type'] ?? '';
  $capacity = $_POST['capacity'] ?? 0;
  $category_id = $_POST['category_id'] ?? null;
  $status = $_POST['status'] ?? 'available';

  $stmt = $pdo->prepare('UPDATE vehicles SET plate_number=?, car_type=?, capacity=?, category_id=?, status=? WHERE vehicle_id=?');
  $stmt->execute([$plate_number, $car_type, $capacity, $category_id, $status, $vehicle_id]);
  $msg = 'Vehicle updated successfully!';
  // Refresh vehicle data
  $stmt->execute([$vehicle_id]);
  $vehicle = $stmt->fetch();
}
?>
<!doctype html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Edit Vehicle</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'><div class='card'>
  <h2>Edit Vehicle: <?= htmlspecialchars($vehicle['plate_number']) ?></h2>
  <p><a href='manage_vehicles.php' class='btn-ghost'>← Back to Vehicles</a></p>
  <?php if ($msg) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>
  <form method='post'>
    <label>Plate Number <input name='plate_number' value='<?= htmlspecialchars($vehicle['plate_number']) ?>' required></label>
    <label>Car Type <input name='car_type' value='<?= htmlspecialchars($vehicle['car_type']) ?>' required></label>
    <label>Capacity <input type='number' name='capacity' value='<?= htmlspecialchars($vehicle['capacity']) ?>' required min='1'></label>
    <label>Category
      <select name='category_id' required>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= htmlspecialchars($cat['category_id']) ?>" <?= ($cat['category_id'] == $vehicle['category_id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Status
      <select name='status'>
        <option value='available' <?= ($vehicle['status'] == 'available') ? 'selected' : '' ?>>Available</option>
        <option value='reserved' <?= ($vehicle['status'] == 'reserved') ? 'selected' : '' ?>>Reserved</option>
        <option value='maintenance' <?= ($vehicle['status'] == 'maintenance') ? 'selected' : '' ?>>Maintenance</option>
      </select>
    </label>
    <button class='btn' type='submit'>Update Vehicle</button>
  </form>
</div></div>
</body>
</html>