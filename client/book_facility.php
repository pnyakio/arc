<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user'])) {
  header('Location: client-login.php');
  exit;
}
$facilities = $pdo->query('SELECT * FROM facilities')->fetchAll();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $client_id = $_SESSION['user']['client_id'];
  $facility_id = $_POST['facility_id'] ?? null;
  $start = $_POST['start_date'] ?? null;
  $end = $_POST['end_date'] ?? null;
  if (!$facility_id || !$start || !$end) {
    $err = 'Fill required fields';
  } else {
    // Check for booking conflicts in the main bookings table
    $chk = $pdo->prepare("SELECT booking_id FROM bookings WHERE facility_id = ? AND status IN ('transport_approved', 'booked', 'reserved', 'completed') AND NOT (end_date < ? OR start_date > ?)");
    $chk->execute([$facility_id, $start, $end]);
    if ($chk->rowCount() > 0) {
      $err = 'Facility unavailable for selected dates';
    } else {
      $ins = $pdo->prepare('INSERT INTO bookings (client_id, facility_id, start_date, end_date, status) VALUES (?, ?, ?, ?, "booked")');
      $ins->execute([$client_id, $facility_id, $start, $end]);
      header('Location: dashboard.php');
      exit;
    }
  }
}
?>
<!doctype html>
<html>

<head>
  <meta charset='utf-8'>
  <title>Book Facility</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>

<body>
  <div class='wrap'>
    <div class='card'>
      <h2>Book Facility</h2><?php if ($err) echo '<p style="color:#b22222">' . htmlspecialchars($err) . '</p>'; ?>
      <form method='post'><label>Facility</label><select name="facility_id" required>
          <option value="">-- Select Facility --</option>
          <?php foreach ($facilities as $f): ?>
            <option value="<?= htmlspecialchars($f['facility_id']) ?>">
              <?= htmlspecialchars($f['facility_name']) ?> — Capacity: <?= htmlspecialchars($f['capacity']) ?> people
            </option>
          <?php endforeach; ?>
        </select>

        <label>Start date</label><input type='date' name='start_date' required min="<?= date('Y-m-d') ?>"><label>End date</label><input type='date' name='end_date' required min="<?= date('Y-m-d') ?>"><button class='btn' type='submit'>Book Facility</button>
      </form>
      <p><a href='dashboard.php'>Back</a></p>
    </div>
  </div>
</body>

</html>