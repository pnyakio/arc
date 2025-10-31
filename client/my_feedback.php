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

// SQL query to get all feedback submitted by the current client
$stmt = $pdo->prepare(
    "SELECT * 
     FROM reviews 
     WHERE client_id = ? 
     ORDER BY created_at DESC"
);
$stmt->execute([$client_id]);
$my_feedback = $stmt->fetchAll();

?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>My Feedback</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>My Submitted Feedback</h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <?php if (empty($my_feedback)): ?>
            <p>You have not submitted any feedback yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="activity">
                    <thead>
                        <tr>
                            <th>Feedback</th>
                            <th>Related Booking</th>
                            <th>Date Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_feedback as $feedback): ?>
                            <tr>
                                <td style="max-width: 500px;"><?= htmlspecialchars($feedback['feedback']) ?></td>
                                <td><?= $feedback['booking_id'] ? 'No. ' . htmlspecialchars($feedback['booking_id']) : 'General' ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d', strtotime($feedback['created_at']))) ?></td>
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