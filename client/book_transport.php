<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user'])) {
  header('Location: client-login.php');
  exit;
}

$services = $pdo->query('SELECT * FROM services')->fetchAll();
$counties = $pdo->query('SELECT DISTINCT county_name FROM pickup_locations')->fetchAll(PDO::FETCH_COLUMN);
$facilities = $pdo->query('SELECT * FROM facilities')->fetchAll();
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $client_id = $_SESSION['user']['client_id'];
  $service_id = $_POST['service_id'] ?? null;
  $facility_id = $_POST['facility_id'] ?? null;
  $num_people = $_POST['num_people'] ?? null;
  $county = $_POST['county'] ?? null;
  $town = $_POST['town'] ?? null;
  $start = $_POST['start_date'] ?? null;
  $end = $_POST['end_date'] ?? null;
  $pickup_time = $_POST['pickup_time'] ?? null;
  $return_required = $_POST['return_required'] ?? 0;

  if (!$service_id || !$facility_id || !$num_people || !$county || !$town || !$start || !$end) {
    $err = 'Please fill all required fields.';
  } else {
    // Check if facility is available
    $fchk = $pdo->prepare("SELECT booking_id FROM bookings WHERE facility_id = ? AND status IN ('transport_approved', 'booked', 'reserved', 'completed') AND NOT (end_date < ? OR start_date > ?)");
    $fchk->execute([$facility_id, $start, $end]);
    if ($fchk->rowCount() > 0) {
      $err = 'Facility unavailable for selected dates.';
    } else {
      // Save booking request
      $ins = $pdo->prepare('INSERT INTO bookings (client_id,service_id,facility_id,num_people,start_date,end_date,pickup_county,pickup_town,pickup_time,return_required,status,paid) VALUES (?,?,?,?,?,?,?,?,?,?,"pending_transport_approval",0)');
      $ins->execute([$client_id, $service_id, $facility_id, $num_people, $start, $end, $county, $town, $pickup_time, $return_required]);
      $booking_id = $pdo->lastInsertId();
      header('Location: booking_confirmation.php?id=' . $booking_id);
      exit;
    }
  }
}
?>
<!doctype html>
<html>

<head>
  <meta charset='utf-8'>
  <title>Book Transport</title>
  <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>

<body>
  <div class='wrap'>
    <div class='card'>
      <h2>Book Transport</h2>
      <?php if ($err) echo '<p style="color:#b22222">' . htmlspecialchars($err) . '</p>'; ?>
      <form method='post'>
        <label>Service</label>
        <select name='service_id' required>
          <option value="">-- Select Service --</option>
          <?php foreach ($services as $s): ?>
            <option value='<?= $s['service_id'] ?>'><?= htmlspecialchars($s['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <label>Facility</label>
        <select name='facility_id' required>
          <option value="">-- Select Facility --</option>
          <?php foreach ($facilities as $f): ?>
            <option value='<?= $f['facility_id'] ?>'>
              <?= htmlspecialchars($f['facility_name']) ?> — Capacity: <?= htmlspecialchars($f['capacity']) ?> people
            </option>
          <?php endforeach; ?>
        </select>

        <label>Number of People</label>
        <input type="number" name="num_people" required min="1">

        <label>County</label>
        <select name='county' id='county' required>
          <option value="">-- Select County --</option>
          <?php foreach ($counties as $c): ?>
            <option value='<?= htmlspecialchars($c) ?>'><?= htmlspecialchars($c) ?></option>
          <?php endforeach; ?>
        </select>

        <label>Town</label>
        <select name='town' id='town' required>
          <option value="">-- Select Town --</option>
        </select>

        <label>Pickup time</label>
        <input type='time' name='pickup_time' required>

        <label>Start date</label>
        <input type='date' name='start_date' required>

        <label>End date</label>
        <input type='date' name='end_date' required>

        <label>Return trip?</label>
        <select name='return_required'>
          <option value='0'>No</option>
          <option value='1'>Yes</option>
        </select>

        <button class='btn' type='submit'>Request Transport</button>
      </form>
      <p><a href='dashboard.php'>Back</a></p>
    </div>
  </div>

  <!-- ✅ JavaScript now looks for get_towns.php inside client folder -->
  <script>
    document.getElementById('county').addEventListener('change', function() {
      const county = this.value;
      if (!county) return;
      fetch('../get_towns.php?county=' + encodeURIComponent(county))
        .then(r => r.json())
        .then(data => {
          const sel = document.getElementById('town');
          sel.innerHTML = '<option value="">-- Select Town --</option>';
          data.forEach(t => {
            const o = document.createElement('option');
            o.value = t;
            o.textContent = t;
            sel.appendChild(o);
          });
        })
        .catch(err => console.error('Error loading towns:', err));
    });
  </script>
</body>

</html>