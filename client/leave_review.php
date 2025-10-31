<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'client') {
    header('Location: client-login.php');
    exit;
}

$booking_id = $_GET['id'] ?? 0;
$client_id = $_SESSION['user']['client_id'];

$stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ? AND client_id = ? AND status = 'completed'");
$stmt->execute([$booking_id, $client_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: dashboard.php');
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = $_POST['feedback'] ?? '';

    if (!empty($feedback)) {
        try {
            $insert_stmt = $pdo->prepare("INSERT INTO reviews (client_id, booking_id, feedback) VALUES (?, ?, ?)");
            $insert_stmt->execute([$client_id, $booking_id, $feedback]);
            header('Location: dashboard.php?review=success');
            exit;
        } catch (Exception $e) {
            $err = 'You have already submitted a review for this booking.';
        }
    } else {
        $err = 'Please provide your feedback before submitting.';
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <title>Feedback</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Feedback for Booking No. <?= htmlspecialchars($booking_id) ?></h2>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <?php if ($err) echo '<p style="color:var(--danger);">' . htmlspecialchars($err) . '</p>'; ?>

        <form method="post">
            <label>Feedback</label>
            <textarea name="feedback" rows="5" placeholder="Tell us about your experience..." required></textarea>

            <button type="submit" class="btn">Submit Review</button>
        </form>
    </div>
</div>
</body>
</html>