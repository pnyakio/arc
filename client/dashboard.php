<?php
session_start();
require '../db.php';

// --- Improved Session Handling ---
// 1. Check if user is logged in.
// 2. Check if the logged-in user has the 'client' role.
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'client'){ 
    header('Location: client-login.php'); 
    exit; 
}

// Set a flag on first visit to show a different welcome message.
$first_visit = !isset($_SESSION['visited_dashboard']);
$_SESSION['visited_dashboard'] = true;

$user = $_SESSION['user'];
$client_id = $user['client_id'] ?? null;
$fac_count = $pdo->prepare('SELECT COUNT(*) FROM facility_bookings WHERE client_id = ?');
$fac_count->execute([$client_id]); $fac_total = $fac_count->fetchColumn();
$trans_count = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE client_id = ?');
$trans_count->execute([$client_id]); $trans_total = $trans_count->fetchColumn();
$payments_sum = $pdo->prepare('SELECT IFNULL(SUM(amount),0) FROM payments p JOIN bookings b ON p.booking_id=b.booking_id WHERE b.client_id = ? AND p.status = "paid"');
$payments_sum->execute([$client_id]); $payments_total = $payments_sum->fetchColumn();
$upcoming = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE client_id = ? AND start_date >= CURDATE()');
$upcoming->execute([$client_id]); $upcoming_total = $upcoming->fetchColumn();
$facilities = $pdo->query('SELECT * FROM facilities ORDER BY facility_name')->fetchAll();
?>
<!doctype html><html><head><meta charset='utf-8'><title>Client Dashboard</title><link rel='stylesheet' href='../assets/style.css?v=1.2'></head><body>
<div class="wrap">
  <div class="topbar">
    <div class="title">ARC — Ann's Retreat Center</div>
    <div class="actions">
      <a class="back-link" href="javascript:history.back()">← Back</a>
      <a class="btn-ghost" href="client-logout.php">Logout</a>
    </div>
  </div>

  <div class="card card-stat">
    <?php if ($first_visit): ?>
      <h2>Welcome, <?= htmlspecialchars($user['username']) ?>!</h2>
    <?php else: ?>
      <h2>Welcome back, <?= htmlspecialchars($user['username']) ?></h2>
    <?php endif; ?>
    <p>Here’s a quick summary of your recent activities at ARC Retreat.</p>
  </div>

  <div class="card-grid">
    <div class="card-stat">
      <h3>Facilities Booked</h3>
      <p><?= (int)$fac_total ?> total bookings</p>
      <p><a class="btn-ghost" href="book_facility.php">View / Book Facility</a></p>
    </div>
    <div class="card-stat">
      <h3>Transport Bookings</h3>
      <p><?= (int)$trans_total ?> total bookings</p>
      <p><a class="btn-ghost" href="book_transport.php">View / Request Transport</a></p>
    </div>
    <div class="card-stat">
      <h3>💳 Payments Made</h3>
      <p class="ksh">Ksh <?= number_format($payments_total) ?></p>
      <p><a class="btn-ghost" href="payments.php">View Payments</a></p>
    </div>
    <div class="card-stat">
      <h3>📅 Upcoming Trips</h3>
      <p><?= (int)$upcoming_total ?> upcoming</p>
      <p><a class="btn-ghost" href="#my-activities">Manage Trips</a></p>
    </div>
    <div class="card-stat">
      <h3>⭐ Feedback</h3>
      <p>Share your experience with us!</p>
      <p><a class="btn-ghost" href="give_feedback.php">Give Feedback</a> <a href="my_feedback.php" style="display: block; margin-top: 10px;">View My Feedback</a></p>
    </div>
  </div>

  <div class="card calendar-wrap">
    <h3>Facility Calendar</h3>
    <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px">
      <label style="font-weight:600">Select facility</label>
      <select id="facility_select">
        <option value="">-- Choose facility --</option>
        <?php foreach($facilities as $f): ?>
          <option value="<?= htmlspecialchars($f['facility_id']) ?>"><?= htmlspecialchars($f['facility_name']) ?> — Capacity: <?= htmlspecialchars($f['capacity']) ?> people</option>
        <?php endforeach; ?>
      </select>
      <button id="prev_month" class="btn-ghost">◀</button>
      <button id="next_month" class="btn-ghost">▶</button>
      <h4 id="month_display" style="margin:0 1rem;"></h4>
      <div style="margin-left:auto" class="legend">
        <span><span class="small-dot available"></span> Available</span>
        <span><span class="small-dot reserved"></span> Reserved</span>
        <span><span class="small-dot booked"></span> Booked</span>
      </div>
    </div>

    <div id="calendar_container"></div>
  </div>

  <div id="my-activities" class="card table-wrap">
    <h3>My Activities</h3>
    <form method="get" style="display:flex;gap:8px;align-items:center;margin-bottom:8px">
      <label>Month <input type="month" name="month" value="<?= htmlspecialchars($_GET['month'] ?? '') ?>"></label>
      <button class="btn" type="submit">Filter</button>
      <a class="btn-ghost" href="dashboard.php">Clear</a>
    </form>

    <table class="activity">
      <tr><th>#</th><th>Type</th><th>Facility</th><th>Service</th><th>Dates</th><th>Status</th><th>Payment</th></tr>
      <?php
      $month_filter = $_GET['month'] ?? null;
      $params = [$client_id];
      $month_condition = '';

      if ($month_filter) {
        $month_condition = " AND DATE_FORMAT(b.start_date, '%Y-%m') = ?";
        $params[] = $month_filter;
      }

      $query = "SELECT b.booking_id as id, IF(b.service_id IS NULL, 'Facility', 'Transport') as type, s.name as service_name, f.facility_name, f.facility_id, b.start_date, b.end_date, b.status, b.paid as payment, b.cost, b.pickup_time, v.plate_number, v.car_type, d.name as driver_name, d.phone as driver_phone, alloc.note as admin_note, rev.review_id FROM bookings b LEFT JOIN services s ON b.service_id=s.service_id LEFT JOIN facilities f ON b.facility_id=f.facility_id LEFT JOIN vehicles v ON b.vehicle_id=v.vehicle_id LEFT JOIN drivers d ON b.driver_id=d.driver_id LEFT JOIN allocations alloc ON b.booking_id = alloc.booking_id LEFT JOIN reviews rev ON b.booking_id = rev.booking_id WHERE b.client_id = ? " . $month_condition . " ORDER BY b.start_date DESC";
      $stmt = $pdo->prepare($query);
      $stmt->execute($params);
      $all = $stmt->fetchAll();

      if (empty($all)):
      ?>
        <tr>
          <td colspan="7" style="text-align:center; padding: 2rem;">
            <?php if ($month_filter): ?>
              No activities found for the selected month.
            <?php else: ?>
              You have no activities yet.
            <?php endif; ?>
          </td>
        </tr>
      <?php else: ?>
        <?php foreach($all as $i=>$r): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= htmlspecialchars($r['type']) ?></td>
          <?php if ($r['type'] == 'Transport'): ?>
            <td><a href="#" onclick="selectFacilityInCalendar(<?= $r['facility_id'] ?>); return false;"><?= htmlspecialchars($r['facility_name']) ?></a></td>
            <td><?= htmlspecialchars($r['service_name']) ?></td>
          <?php else: ?>
            <td><a href="#" onclick="selectFacilityInCalendar(<?= $r['facility_id'] ?>); return false;"><?= htmlspecialchars($r['facility_name']) ?></a></td>
            <td>N/A</td>
          <?php endif; ?>
          <td><?= htmlspecialchars($r['start_date']) ?> to <?= htmlspecialchars($r['end_date']) ?></td>
          <td><?= htmlspecialchars($r['status']) ?></td>
          <td>
            <?php if ($r['type'] == 'Transport'): ?>
              <?php if ($r['payment']): ?>
                <span style="color:var(--success); font-weight:bold;">Paid</span>
              <?php else: ?>
                <span style="color:var(--danger); font-weight:bold;">Unpaid</span>
                <?php if ($r['status'] == 'transport_approved'): ?>
                  <br><strong>Cost:</strong> Ksh <?= number_format($r['cost'], 2) ?><br>
                  <a href="payment.php?booking_id=<?= $r['id'] ?>" class="btn" style="margin-top:5px; padding: 5px 10px; font-size: 0.9em;">Pay Now</a>
                <?php endif; ?>
              <?php endif; ?>
              <?php if ($r['status'] == 'transport_approved'): ?>
                <div style="margin-top: 8px; font-size: 0.9em;">
                  <strong>Driver:</strong> <?= htmlspecialchars($r['driver_name']) ?> (<?= htmlspecialchars($r['driver_phone']) ?>)<br>
                  <strong>Vehicle:</strong> <?= htmlspecialchars($r['plate_number']) ?> (<?= htmlspecialchars($r['car_type']) ?>)
                  <?php if (!empty($r['admin_note'])): ?>
                    <br><strong>Admin Note:</strong> <span style="font-style: italic;"><?= htmlspecialchars($r['admin_note']) ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </table>
  </div>

</div>

<script>
let current = new Date();
let year = current.getFullYear();
let month = current.getMonth() + 1;

function buildCalendar(daysObj){
  const container = document.getElementById('calendar_container');
  container.innerHTML = '';

  const monthName = new Date(year, month - 1).toLocaleString('default', { month: 'long', year: 'numeric' });
  document.getElementById('month_display').textContent = monthName;

  const week = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const header = document.createElement('div');
  header.className='calendar-grid';
  week.forEach(w=>{ const d=document.createElement('div'); d.style.fontWeight=700; d.style.padding='8px'; d.textContent=w; header.appendChild(d); });
  container.appendChild(header);
  const grid = document.createElement('div'); grid.className='calendar-grid';
  const first = new Date(year, month-1, 1);
  const startDay = first.getDay();
  const daysInMonth = new Date(year, month, 0).getDate();
  for(let i=0;i<startDay;i++){ const b=document.createElement('div'); grid.appendChild(b); }
  for(let d=1; d<=daysInMonth; d++){
    const dt = `${year}-${String(month).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const cell = document.createElement('div'); cell.className='cal-day';
    const num = document.createElement('div'); num.className='dnum'; num.textContent=d; cell.appendChild(num);
    if(daysObj && daysObj[dt]){
      const st = daysObj[dt];
      if(st === 'booked' || st === 'reserved'){
        cell.classList.add(st + '-day'); // Adds 'booked-day' or 'reserved-day' class
        const statusText = document.createElement('div');
        statusText.className = 'cal-status-text';
        statusText.textContent = st.charAt(0).toUpperCase() + st.slice(1);
        cell.appendChild(statusText);
      }
    } else {
      // If the day is not booked or reserved, mark it as available
      cell.classList.add('available-day');
    }
    grid.appendChild(cell);
  }
  container.appendChild(grid);
}

function selectFacilityInCalendar(facilityId) {
  const facilitySelect = document.getElementById('facility_select');
  facilitySelect.value = facilityId;
  // Trigger the change event to load the calendar
  facilitySelect.dispatchEvent(new Event('change'));
  // Scroll up to the calendar
  document.querySelector('.calendar-wrap').scrollIntoView({ behavior: 'smooth' });
}

async function loadCalendar(){
  const fid = document.getElementById('facility_select').value;
  if(!fid){ buildCalendar(null); return; }
  const res = await fetch('get_facility_calendar.php?facility_id='+fid+'&year='+year+'&month='+month);
  const j = await res.json();
  buildCalendar(j.days || {});
}

document.getElementById('facility_select').addEventListener('change', loadCalendar);
document.getElementById('prev_month').addEventListener('click', ()=>{ month--; if(month<1){ month=12; year--; } loadCalendar(); });
document.getElementById('next_month').addEventListener('click', ()=>{ month++; if(month>12){ month=1; year++; } loadCalendar(); });

buildCalendar(null);
</script>

</body></html>
