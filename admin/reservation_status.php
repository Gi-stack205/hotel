<?php
require_once 'auth.php'; require_once '../config.php'; require_once '../csrf.php'; require_once '../operations_schema.php';
operations_schema($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) { http_response_code(403); exit; }
$id=(int)($_POST['id']??0); $action=$_POST['action']??'';
try {
 $conn->begin_transaction();
 $b=$conn->query("SELECT * FROM bookings WHERE id=$id FOR UPDATE")->fetch_assoc();
 $stage=$conn->query("SELECT stage FROM stay_operations WHERE booking_id=$id FOR UPDATE")->fetch_assoc()['stage']??'';
 if (!$b) throw new RuntimeException('Reservation not found.');
 $today=date('Y-m-d');
 if ($action==='Confirmed' && $b['status']==='Pending' && !$stage) {
  $conn->query("UPDATE bookings SET status='Confirmed' WHERE id=$id");
 } elseif ($action==='Cancelled' && in_array($b['status'],['Pending','Confirmed'],true) && !$stage && $b['payment_status']==='Unpaid') {
  $conn->query("UPDATE bookings SET status='Cancelled' WHERE id=$id");
 } elseif ($action==='Checked in' && $b['status']==='Confirmed' && !$stage) {
  if ($b['payment_status']!=='Paid') throw new RuntimeException('Verify payment before check-in.');
  if ($b['check_in']>$today || $b['check_out']<=$today) throw new RuntimeException('Check-in is only available during the booked stay dates.');
  $rid=(int)$b['room_id'];
  $conn->query("SELECT id FROM rooms WHERE id=$rid FOR UPDATE");
  $state=$conn->query("SELECT state FROM housekeeping WHERE room_id=$rid")->fetch_assoc()['state']??'Clean';
  if ($state!=='Clean') throw new RuntimeException('Room must be clean before check-in.');
  $other=$conn->query("SELECT b.id FROM bookings b JOIN stay_operations s ON s.booking_id=b.id WHERE b.room_id=$rid AND b.id<>$id AND s.stage='Checked in' LIMIT 1")->fetch_assoc();
  if ($other) throw new RuntimeException('Room is still occupied.');
  $conn->query("INSERT INTO stay_operations(booking_id,stage) VALUES($id,'Checked in')");
 } elseif ($action==='Checked out' && $b['status']==='Confirmed' && $stage==='Checked in') {
  $conn->query("UPDATE stay_operations SET stage='Checked out' WHERE booking_id=$id");
  $rid=(int)$b['room_id']; $conn->query("INSERT INTO housekeeping(room_id,state) VALUES($rid,'Dirty') ON DUPLICATE KEY UPDATE state=IF(state='Maintenance',state,'Dirty')");
 } else throw new RuntimeException('This status change is not allowed.');
 $q=$conn->prepare('INSERT INTO stay_events(booking_id,message) VALUES(?,?)'); $q->bind_param('is',$id,$action); $q->execute();
 $conn->commit(); $_SESSION['reservation_notice']='Reservation updated to '.$action.'.';
} catch(Throwable $e) { $conn->rollback(); $_SESSION['reservation_notice']=$e instanceof mysqli_sql_exception?'Database error. Please try again.':$e->getMessage(); }
if (!empty($qrReception)) { $_SESSION['ops_notice']=$_SESSION['reservation_notice']; unset($_SESSION['reservation_notice']); header('Location: operations.php'); } else { header('Location: index.php'); } exit;
