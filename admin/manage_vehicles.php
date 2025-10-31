<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
  header('Location: admin-login.php');
  exit;
}

$msg = '';
$vehicles = $pdo->query('SELECT v.*, vc.name as category_name FROM vehicles v JOIN vehicle_categories vc ON v.category_id = vc.category_id ORDER BY v.plate_number')->fetchAll();
$categories = $pdo->query('SELECT * FROM vehicle_categories ORDER BY name')->fetchAll();

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = $_POST['action'];
  $plate_number = $_POST['plate_number'] ?? '';
  $car_type = $_POST['car_type'] ?? '';
  $capacity = $_POST['capacity'] ?? 0;
  $category_id = $_POST['category_id'] ?? null;

  if ($action === 'add') {
    $stmt = $pdo->prepare('INSERT INTO vehicles (plate_number, car_type, capacity, category_id) VALUES (?, ?, ?, ?)');
    $stmt->execute([$plate_number, $car_type, $capacity, $category_id]);
    $msg = 'Vehicle added successfully!';
  } elseif ($action === 'edit') {
    $vehicle_id = $_POST['vehicle_id'] ?? 0;
    $stmt = $pdo->prepare('UPDATE vehicles SET plate_number=?, car_type=?, capacity=?, category_id=? WHERE vehicle_id=?');
    $stmt->execute([$plate_number, $car_type, $capacity, $category_id, $vehicle_id]);
    $msg = 'Vehicle updated successfully!';
  } elseif ($action === 'delete') {
    $vehicle_id = $_POST['vehicle_id'] ?? 0;
    $stmt = $pdo->prepare('DELETE FROM vehicles WHERE vehicle_id=?');
    $stmt->execute([$vehicle_id]);
    $msg = 'Vehicle deleted successfully!';
  }

  // Refresh vehicles list
  $vehicles = $pdo->query('SELECT v.*, vc.name as category_name FROM vehicles v JOIN vehicle_categories vc ON v.category_id = vc.category_id ORDER BY v.plate_number')->fetchAll();
}
?>
<!doctype html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Manage Vehicles</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
  <div class='card'>
    <h2>Manage Vehicles</h2>
    <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>
    <?php if ($msg) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>

    <h3>Add New Vehicle</h3>
    <form method='post'>
      <input type='hidden' name='action' value='add'>
      <label>Plate Number <input name='plate_number' required></label>
      <label>Car Type <input name='car_type' required></label>
      <label>Capacity <input type='number' name='capacity' required min='1'></label>
      <label>Category
        <select name='category_id' required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat['category_id']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class='btn' type='submit'>Add Vehicle</button>
    </form>

    <h3>Existing Vehicles</h3>
    <?php if (empty($vehicles)): ?>
      <p>No vehicles found.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="activity">
          <tr><th>Plate Number</th><th>Type</th><th>Capacity</th><th>Category</th><th>Status</th><th>Actions</th></tr>
          <?php foreach ($vehicles as $v): ?>
            <tr>
              <td><?= htmlspecialchars($v['plate_number']) ?></td>
              <td><?= htmlspecialchars($v['car_type']) ?></td>
              <td><?= htmlspecialchars($v['capacity']) ?></td>
              <td><?= htmlspecialchars($v['category_name']) ?></td>
              <td><?= htmlspecialchars($v['status']) ?></td>
              <td>
                <a href="edit_vehicle.php?id=<?= $v['vehicle_id'] ?>" class="btn-ghost">Edit</a>
                <form method="post" style="display:inline-block; margin-left: 5px;" onsubmit="return confirm('Are you sure you want to delete this vehicle?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="vehicle_id" value="<?= $v['vehicle_id'] ?>">
                  <button type="submit" class="btn" style="background-color: var(--danger);">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>