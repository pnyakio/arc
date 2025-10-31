<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header('Location: arc-portal.php');
    exit;
}

$stmt = $pdo->query(
    "SELECT r.*, c.name as client_name 
     FROM reviews r 
     JOIN clients c ON r.client_id = c.client_id 
     ORDER BY r.created_at DESC"
);
$reviews = $stmt->fetchAll();

?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>View Feedback</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Client Feedback</h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <?php if (empty($reviews)): ?>
            <p>No reviews have been submitted yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="activity">
                    <thead>
                        <tr>
                            <th>Feedback</th>
                            <th>Client</th>
                            <th>Booking ID</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $review): ?>
                            <tr>
                                <td style="max-width: 400px;"><?= htmlspecialchars($review['feedback']) ?></td>
                                <td><?= htmlspecialchars($review['client_name']) ?></td>
                                <td><?= $review['booking_id'] ? 'No. ' . htmlspecialchars($review['booking_id']) : 'General' ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d', strtotime($review['created_at']))) ?></td>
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