<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
  header('Location: admin-login.php');
  exit;
}

$msg = '';
$facilities = $pdo->query('SELECT * FROM facilities ORDER BY facility_name')->fetchAll();

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = $_POST['action'];
  $facility_name = $_POST['facility_name'] ?? '';
  $capacity = $_POST['capacity'] ?? 0;
  $price = $_POST['price'] ?? 0;
  $description = $_POST['description'] ?? '';

  if ($action === 'add') {
    $stmt = $pdo->prepare('INSERT INTO facilities (facility_name, capacity, price, description) VALUES (?, ?, ?, ?)');
    $stmt->execute([$facility_name, $capacity, $price, $description]);
    $msg = 'Facility added successfully!';
  } elseif ($action === 'edit') {
    $facility_id = $_POST['facility_id'] ?? 0;
    $stmt = $pdo->prepare('UPDATE facilities SET facility_name=?, capacity=?, price=?, description=? WHERE facility_id=?');
    $stmt->execute([$facility_name, $capacity, $price, $description, $facility_id]);
    $msg = 'Facility updated successfully!';
  } elseif ($action === 'delete') {
    $facility_id = $_POST['facility_id'] ?? 0;
    $stmt = $pdo->prepare('DELETE FROM facilities WHERE facility_id=?');
    $stmt->execute([$facility_id]);
    $msg = 'Facility deleted successfully!';
  } elseif ($action === 'reserve') {
    $facility_id = $_POST['facility_id'] ?? 0;
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $note = $_POST['note'] ?? 'Internal reservation';

    // Check for conflicts
    $chk = $pdo->prepare('SELECT * FROM facility_bookings WHERE facility_id=? AND NOT (end_date < ? OR start_date > ?)');
    $chk->execute([$facility_id, $start_date, $end_date]);
    if ($chk->rowCount() > 0) {
      $msg = 'Error: Facility already booked or reserved for these dates.';
    } else {
      // Use client_id = 0 for internal reservations
      $stmt = $pdo->prepare('INSERT INTO facility_bookings (facility_id, client_id, start_date, end_date, status) VALUES (?, 0, ?, ?, "reserved")');
      $stmt->execute([$facility_id, $start_date, $end_date]);
      $msg = 'Facility reserved for internal event successfully!';
    }
  }

  // Refresh facilities list
  $facilities = $pdo->query('SELECT * FROM facilities ORDER BY facility_name')->fetchAll();
}
?>
<!doctype html>
<html>
<head>
  <meta charset='utf-8'>
  <title>Manage Facilities</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
  <div class='card'>
    <h2>Manage Facilities</h2>
    <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>
    <?php if ($msg) echo '<p style="color:green;">' . htmlspecialchars($msg) . '</p>'; ?>

    <h3>Add New Facility</h3>
    <form method='post'>
      <input type='hidden' name='action' value='add'>
      <label>Name <input name='facility_name' required></label>
      <label>Capacity <input type='number' name='capacity' required min='1'></label>
      <label>Price (Ksh) <input type='number' name='price' required min='0' step='0.01'></label>
      <label>Description <textarea name='description'></textarea></label>
      <button class='btn' type='submit'>Add Facility</button>
    </form>

    <h3>Existing Facilities</h3>
    <?php if (empty($facilities)): ?>
      <p>No facilities found.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="activity">
          <tr>
            <th>Name</th>
            <th>Capacity</th>
            <th>Price</th>
            <th>Description</th>
            <th>Actions</th>
          </tr>
          <?php foreach ($facilities as $f): ?>
            <tr>
              <td><?= htmlspecialchars($f['facility_name']) ?></td>
              <td><?= htmlspecialchars($f['capacity']) ?></td>
              <td>Ksh <?= number_format($f['price'], 2) ?></td>
              <td><?= htmlspecialchars($f['description']) ?></td>
              <td>
                <a href="edit_facility.php?id=<?= $f['facility_id'] ?>" class="btn-ghost">Edit</a>
                <form method="post" style="display:inline-block; margin-left: 5px;" onsubmit="return confirm('Are you sure you want to delete this facility?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="facility_id" value="<?= $f['facility_id'] ?>">
                  <button type="submit" class="btn" style="background-color: var(--danger);">Delete</button>
                </form>
                <button class="btn btn-black" onclick="showReserveForm(<?= $f['facility_id'] ?>, '<?= htmlspecialchars($f['facility_name']) ?>')">Reserve</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    <?php endif; ?>

    <!-- Reserve Facility Modal/Form -->
    <div id="reserveForm" class="card" style="display:none; margin-top: 20px;">
      <h3>Reserve Facility: <span id="reserveFacilityName"></span></h3>
      <form method="post">
        <input type="hidden" name="action" value="reserve">
        <input type="hidden" name="facility_id" id="reserveFacilityId">
        <label>Start Date <input type="date" name="start_date" required></label>
        <label>End Date <input type="date" name="end_date" required></label>
        <label>Note (Optional) <input type="text" name="note"></label>
        <button type="submit" class="btn">Confirm Reservation</button>
        <button type="button" class="btn-ghost" onclick="document.getElementById('reserveForm').style.display='none'">Cancel</button>
      </form>
    </div>

  </div>
</div>
<script>
function showReserveForm(facilityId, facilityName) {
  document.getElementById('reserveFacilityId').value = facilityId;
  document.getElementById('reserveFacilityName').textContent = facilityName;
  document.getElementById('reserveForm').style.display = 'block';
  document.getElementById('reserveForm').scrollIntoView({ behavior: 'smooth' });
}
</script>
</body>
</html>