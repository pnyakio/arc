<?php
session_start();
require '../db.php';
if(!isset($_SESSION['user'])||$_SESSION['user']['role']!='admin'){ header('Location: admin-login.php'); exit; }
if($_SERVER['REQUEST_METHOD']==='POST'){
  $booking_id = intval($_POST['booking_id']);
  $vehicle_id = intval($_POST['vehicle_id']);
  $driver_id = intval($_POST['driver_id']);
  $one_way_cost = $_POST['cost'] ?? 0;
  $note = $_POST['note'] ?? '';
  $bk = $pdo->prepare('SELECT * FROM bookings WHERE booking_id = ?'); $bk->execute([$booking_id]); $booking=$bk->fetch();
  if(!$booking){ echo 'Booking not found'; exit; }

  // Calculate final cost
  $final_cost = $one_way_cost;
  if ($booking['return_required'] == 1) {
    $final_cost = $one_way_cost * 2;
  }

  $pdo->beginTransaction();
  try{
    $pdo->prepare('UPDATE vehicles SET status = ? WHERE vehicle_id = ?')->execute(['reserved',$vehicle_id]);
    $pdo->prepare('UPDATE bookings SET vehicle_id=?, driver_id=?, status=?, cost=? WHERE booking_id=?')->execute([$vehicle_id, $driver_id, 'transport_approved', $final_cost, $booking_id]);
    $pdo->prepare('INSERT INTO allocations (booking_id,vehicle_id,driver_id,admin_id,note) VALUES (?,?,?,?,?)')->execute([$booking_id,$vehicle_id,$driver_id,$_SESSION['user']['user_id'],$note]);
    $pdo->commit();
    header('Location: dashboard.php');
    exit;
  }catch(Exception $e){ $pdo->rollBack(); echo 'Error: '.htmlspecialchars($e->getMessage()); exit; }
}
?>