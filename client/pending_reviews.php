<?php
session_start();
require '../db.php';

// Session and role check
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'client') {
    header('Location: client-login.php');
    exit;
}

$user = $_SESSION['user'];
$client_id = $user['client_id'];

// SQL query to get completed bookings that do not have a review yet
$stmt = $pdo->prepare(
    "SELECT b.booking_id, b.start_date, b.end_date, f.facility_name, s.name as service_name, IF(b.service_id IS NULL, 'Facility', 'Transport') as type
     FROM bookings b
     LEFT JOIN reviews r ON b.booking_id = r.booking_id
     LEFT JOIN facilities f ON b.facility_id = f.facility_id
     LEFT JOIN services s ON b.service_id = s.service_id
     WHERE b.client_id = ? 
     AND b.status = 'completed' 
     AND r.review_id IS NULL
     ORDER BY b.end_date DESC"
);
$stmt->execute([$client_id]);
$pending_reviews = $stmt->fetchAll();

?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>Pending Reviews</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Trips Awaiting Your Review</h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <?php if (empty($pending_reviews)): ?>
            <p>You have no trips awaiting review.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="activity">
                    <thead>
                        <tr>
                            <th>Booking Details</th>
                            <th>Dates</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_reviews as $review): ?>
                            <tr>
                                <td><?= htmlspecialchars($review['type']) ?> at <?= htmlspecialchars($review['facility_name']) ?></td>
                                <td><?= htmlspecialchars($review['start_date']) ?> to <?= htmlspecialchars($review['end_date']) ?></td>
                                <td><a href="leave_review.php?id=<?= $review['booking_id'] ?>" class="btn">Leave a Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>