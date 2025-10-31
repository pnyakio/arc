<?php
session_start();
require '../db.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name = $_POST['name'] ?? '';
  $username = $_POST['username'] ?? '';
  $password = $_POST['password'] ?? '';
  $phone = $_POST['phone'] ?? '';
  $email = $_POST['email'] ?? '';
  if(!$name||!$username||!$password){ $err='Fill required fields'; }
  else {
    // Check if username already exists
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $stmt->execute([$username]);
    if ($stmt->fetchColumn() > 0) {
      $err = 'Username is already taken. Please choose another one.';
    } else {
      try {
        $pdo->beginTransaction();
        $c = $pdo->prepare('INSERT INTO clients (name,phone,email) VALUES (?,?,?)');
        $c->execute([$name,$phone,$email]);
        $client_id = $pdo->lastInsertId();
        $u = $pdo->prepare('INSERT INTO users (client_id,username,password,role) VALUES (?,?,?,?)');
        $u->execute([$client_id,$username,password_hash($password, PASSWORD_DEFAULT),'client']);
        $pdo->commit();
        header('Location: client-login.php');
        exit;
      } catch (Exception $e) {
        $pdo->rollBack();
        $err = 'An error occurred during registration. Please try again.';
        // Optional: log the actual error for debugging: error_log($e->getMessage());
      }
    }
  }
}
?>
<!doctype html><html><head><meta charset='utf-8'><title>Register</title><link rel='stylesheet' href='../assets/style.css?v=1.2'></head><body><div class="wrap"><div class="card"><h2>Register</h2><?php if($err) echo '<p style="color:#b22222">'.htmlspecialchars($err).'</p>'; ?>
<form method="post"><label>Name</label><input name="name"><label>Username</label><input name="username"><label>Password</label><input type="password" name="password"><label>Phone</label><input name="phone"><label>Email</label><input name="email" type="email"><button class="btn" type="submit">Create account</button></form><p><a href="client-login.php">Back to Login</a></p></div></div></body></html>
