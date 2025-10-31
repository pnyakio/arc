<?php
session_start();
require '../db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'client') {
    header('Location: client-login.php');
    exit;
}

$client_id = $_SESSION['user']['client_id'];

$err = '';
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = $_POST['feedback'] ?? '';

    if (!empty($feedback)) {
        try {
            // Insert general feedback with a NULL booking_id
            $insert_stmt = $pdo->prepare("INSERT INTO reviews (client_id, booking_id, feedback) VALUES (?, NULL, ?)");
            $insert_stmt->execute([$client_id, $feedback]);
            $success_msg = 'Thank you for your feedback!';
        } catch (Exception $e) {
            $err = 'An error occurred. Please try again.';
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
    <title>Give Feedback</title>
    <link rel='stylesheet' href='../assets/style.css?v=1.2'>
</head>
<body>
<div class='wrap'>
    <div class='card'>
        <h2>Give Feedback</h2>
        <p>We would love to hear your thoughts about the retreat center, our services, or your overall experience.</p>
        <p><a href='dashboard.php' class='btn-ghost'>← Back to Dashboard</a></p>

        <?php if ($err) echo '<p style="color:var(--danger);">' . htmlspecialchars($err) . '</p>'; ?>
        <?php if ($success_msg) echo '<p style="color:var(--success);">' . htmlspecialchars($success_msg) . '</p>'; ?>

        <form method="post">
            <label>Your Feedback</label>
            <textarea name="feedback" rows="6" placeholder="Tell us about your experience..." required></textarea>
            <button type="submit" class="btn">Submit Feedback</button>
        </form>
    </div>
</div>
</body>
</html>