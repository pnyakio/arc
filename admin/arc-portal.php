<?php
session_start();
require '../db.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if (!$u || !$p) {
        $err = 'Fill both fields';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND role = "admin" LIMIT 1');
        $stmt->execute([$u]);
        $user = $stmt->fetch();
        if ($user && password_verify($p, $user['password'])) {
            $_SESSION['user'] = $user;
            header('Location: dashboard.php');
            exit;
        } else {
            $err = 'Invalid admin credentials';
        }
    }
}
?>
<!doctype html><html><head><meta charset='utf-8'><title>Admin Portal</title><link rel='stylesheet' href='../assets/style.css?v=1.2'></head><body>
<div class="login-container"><div class='card'><h2>Admin Portal</h2><?php if ($err) echo '<p style="color:#b22222">' . htmlspecialchars($err) . '</p>'; ?>
<form method='post'><label>Username</label><input name='username'><label>Password</label><input type='password' name='password'><button class='btn btn-black' type='submit'>Login</button></form><p><a href='../index.php'>Back to Home</a></p></div></div></body></html>