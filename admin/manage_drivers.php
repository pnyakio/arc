<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
  header('Location: admin-login.php');
  exit;
}

$msg = '';
$drivers = $pdo->query('SELECT * FROM drivers ORDER BY name')->fetchAll();

// Handle Add/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = $_POST['action'];
  $name = $_POST['name'] ?? '';
  $phone = $_POST['phone'] ?? '';

  if ($action === 'add') {
    $stmt = $pdo->prepare('INSERT INTO drivers (name, phone) VALUES (?, ?)');
    $stmt->execute([$name, $phone]);
    $msg = 'Driver added successfully!';
  } elseif ($action === 'delete') {
    $driver_id = $_POST['driver_id'] ?? 0;
    $stmt = $pdo->prepare('DELETE FROM drivers WHERE driver_id=?');
    $stmt->execute([$driver_id]);
    $msg = 'Driver deleted successfully!';
  }

  // Refresh drivers list
  $drivers = $pdo->query('SELECT * FROM drivers ORDER BY name')->fetchAll();
}
?>
<!doctype html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Manage Drivers</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
  <div class='card'>
    <h2>Manage Drivers</h2>
    <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>
    <?php if ($msg) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>

    <h3>Add New Driver</h3>
    <form method='post'>
      <input type='hidden' name='action' value='add'>
      <label>Name <input name='name' required></label>
      <label>Phone Number <input type='text' name='phone' required></label>
      <button class='btn' type='submit'>Add Driver</button>
    </form>

    <h3>Existing Drivers</h3>
    <?php if (empty($drivers)): ?>
      <p>No drivers found.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="activity">
          <tr><th>Name</th><th>Phone</th><th>Actions</th></tr>
          <?php foreach ($drivers as $d): ?>
            <tr>
              <td><?= htmlspecialchars($d['name']) ?></td>
              <td><?= htmlspecialchars($d['phone']) ?></td>
              <td>
                <a href="edit_driver.php?id=<?= $d['driver_id'] ?>" class="btn-ghost">Edit</a>
                <form method="post" style="display:inline-block; margin-left: 5px;" onsubmit="return confirm('Are you sure you want to delete this driver?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="driver_id" value="<?= $d['driver_id'] ?>">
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