<?php
session_start();
require '../db.php';
if(!isset($_SESSION['user'])||$_SESSION['user']['role']!='admin'){ header('Location: arc-portal.php'); exit; }

// --- Automatically update completed trips ---
try {
    $pdo->beginTransaction();

    // Find all approved bookings that have ended
    $completed_bookings_stmt = $pdo->query("SELECT booking_id, vehicle_id FROM bookings WHERE status = 'transport_approved' AND end_date < CURDATE()");
    $completed_bookings = $completed_bookings_stmt->fetchAll();

    if ($completed_bookings) {
        $update_vehicle_stmt = $pdo->prepare("UPDATE vehicles SET status = 'available' WHERE vehicle_id = ?");
        $update_booking_stmt = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE booking_id = ?");

        foreach ($completed_bookings as $booking) {
            if ($booking['vehicle_id']) {
                $update_vehicle_stmt->execute([$booking['vehicle_id']]);
                $update_booking_stmt->execute([$booking['booking_id']]);
            }
        }
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Error updating completed trips: " . $e->getMessage());
}
// --- END of auto-update logic ---

$pending = $pdo->query("SELECT b.*, c.name as client_name, f.facility_name, s.name as service_name FROM bookings b LEFT JOIN clients c ON b.client_id=c.client_id LEFT JOIN facilities f ON b.facility_id=f.facility_id LEFT JOIN services s ON b.service_id=s.service_id WHERE b.status='pending_transport_approval'")->fetchAll();
$approved = $pdo->query("SELECT b.*, c.name as client_name, v.plate_number, d.name as driver_name FROM bookings b LEFT JOIN clients c ON b.client_id=c.client_id LEFT JOIN vehicles v ON b.vehicle_id = v.vehicle_id LEFT JOIN drivers d ON b.driver_id = d.driver_id WHERE b.status='transport_approved' ORDER BY b.start_date ASC")->fetchAll();

// Handle Revert action
$revert_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'revert') {
    $booking_id_to_revert = $_POST['booking_id'] ?? 0;
    $vehicle_id_to_free = $_POST['vehicle_id'] ?? 0;

    if ($booking_id_to_revert > 0) {
        $pdo->beginTransaction();
        try {
            // Revert booking status and clear allocation details
            $revert_booking_stmt = $pdo->prepare("UPDATE bookings SET status = 'pending_transport_approval', vehicle_id = NULL, driver_id = NULL, cost = NULL WHERE booking_id = ?");
            $revert_booking_stmt->execute([$booking_id_to_revert]);

            // Free up the vehicle
            if ($vehicle_id_to_free > 0) {
                $free_vehicle_stmt = $pdo->prepare("UPDATE vehicles SET status = 'available' WHERE vehicle_id = ?");
                $free_vehicle_stmt->execute([$vehicle_id_to_free]);
            }

            // Delete the allocation record
            $delete_alloc_stmt = $pdo->prepare("DELETE FROM allocations WHERE booking_id = ?");
            $delete_alloc_stmt->execute([$booking_id_to_revert]);

            $pdo->commit();
            $revert_msg = "Booking No. $booking_id_to_revert has been reverted to pending.";
            // Refresh data
            $pending = $pdo->query("SELECT b.*, c.name as client_name, f.facility_name, s.name as service_name FROM bookings b LEFT JOIN clients c ON b.client_id=c.client_id LEFT JOIN facilities f ON b.facility_id=f.facility_id LEFT JOIN services s ON b.service_id=s.service_id WHERE b.status='pending_transport_approval'")->fetchAll();
            $approved = $pdo->query("SELECT b.*, c.name as client_name, v.plate_number, d.name as driver_name FROM bookings b LEFT JOIN clients c ON b.client_id=c.client_id LEFT JOIN vehicles v ON b.vehicle_id = v.vehicle_id LEFT JOIN drivers d ON b.driver_id = d.driver_id WHERE b.status='transport_approved' ORDER BY b.start_date ASC")->fetchAll();
        } catch (Exception $e) {
            $pdo->rollBack();
            $revert_msg = "Error reverting booking: " . $e->getMessage();
        }
    }
}

$vehicles = $pdo->query('SELECT v.*, (SELECT name FROM vehicle_categories vc WHERE vc.category_id=v.category_id) as category_name FROM vehicles v WHERE v.status="available"')->fetchAll();
$drivers = $pdo->query('SELECT * FROM drivers')->fetchAll();
?>
<!doctype html><html><head><meta charset='utf-8'><title>Admin Dashboard</title><link rel='stylesheet' href='../assets/style.css?v=1.2'></head><body><div class='wrap'><div class='card'><h2>Admin Dashboard</h2><p><a href='manage_facilities.php' class='btn'>Manage Facilities</a> <a href='manage_vehicles.php' class='btn'>Manage Vehicles</a> <a href='manage_drivers.php' class='btn'>Manage Drivers</a> <a href='reports.php' class='btn'>View Reports</a> <a href='view_reviews.php' class='btn'>View Reviews</a></p>
<h3>Pending Transport Allocations</h3>
<?php if(empty($pending)): ?>
  <p>No pending transport approvals.</p>
<?php else: ?>
  <div class="table-wrap">
    <table class="activity">
      <thead>
        <tr>
          <th>Booking ID</th>
          <th>Client</th>
          <th>Service</th>
          <th>Facility</th>
          <th>Dates</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($pending as $p): ?>
          <tr>
            <td>No. <?= $p['booking_id'] ?></td>
            <td><?= htmlspecialchars($p['client_name']) ?></td>
            <td><?= htmlspecialchars($p['service_name']) ?></td>
            <td><?= htmlspecialchars($p['facility_name']) ?></td>
            <td><?= htmlspecialchars($p['start_date']) ?> to <?= htmlspecialchars($p['end_date']) ?></td>
            <td><a href="approve_transport.php?booking_id=<?= $p['booking_id'] ?>" class="btn">Approve</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<h3 style="margin-top: 2rem;">Approved Transport (Awaiting Payment)</h3>
<?php if ($revert_msg) echo '<p style="color:green;">' . htmlspecialchars($revert_msg) . '</p>'; ?>
<?php if(empty($approved)): ?>
  <p>No approved transport bookings awaiting payment.</p>
<?php else: ?>
  <div class="table-wrap">
    <table class="activity">
      <thead>
        <tr>
          <th>Booking ID</th>
          <th>Client</th>
          <th>Dates</th>
          <th>Vehicle</th>
          <th>Driver</th>
          <th>Cost (Ksh)</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($approved as $a): ?>
          <tr>
            <td>No. <?= $a['booking_id'] ?></td>
            <td><?= htmlspecialchars($a['client_name']) ?></td>
            <td><?= htmlspecialchars($a['start_date']) ?> to <?= htmlspecialchars($a['end_date']) ?></td>
            <td><?= htmlspecialchars($a['plate_number']) ?></td>
            <td><?= htmlspecialchars($a['driver_name']) ?></td>
            <td><?= number_format($a['cost'], 2) ?></td>
            <td>
              <a href="edit_booking.php?id=<?= $a['booking_id'] ?>" class="btn-ghost">Edit Cost</a>
              <form method="post" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to revert this approval? The vehicle will be unassigned.');">
                <input type="hidden" name="action" value="revert">
                <input type="hidden" name="booking_id" value="<?= $a['booking_id'] ?>">
                <input type="hidden" name="vehicle_id" value="<?= $a['vehicle_id'] ?>">
                <button type="submit" class="btn btn-black">Revert</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<p style="margin-top: 2rem;"><a href="../index.php" class="btn-ghost">← Back to Home</a></p></div></div></body></html>
