<?php
require "config.php";
require "csrf.php";
require "helpers.php";

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['t'] ?? '';
if (!booking_token_verify($id, $token)) {
    http_response_code(403);
    die("You don't have access to this reservation.");
}
$b = fetch_booking($conn, $id);
if (!$b) die("Booking not found.");

$paid    = $b['payment_status'] === 'Paid';
$unpaid  = $b['payment_status'] === 'Unpaid';
$eyebrow = $paid ? 'PAYMENT RECEIVED' : ($unpaid ? 'RESERVATION RECEIVED' : 'PAYMENT UNDER REVIEW');
$lead    = $paid ? 'Your stay is confirmed. Your receipt is ready to view or print.'
         : ($unpaid ? 'Your room is held. Complete payment to confirm your stay.'
         : 'We received your payment reference and will confirm it shortly. You’ll get an email with your receipt.');
$confirmed = $paid && in_array($b['status'], ['Confirmed','Checked in','Checked out'], true);
if (!$confirmed && $paid) $lead='Payment received. Please check your reservation status below.';
if ($b['status']==='Cancelled') {$eyebrow='RESERVATION CANCELLED';$lead='This reservation has been cancelled.';}
$q=$conn->prepare('SELECT * FROM rooms WHERE id=?');$q->bind_param('i',$b['room_id']);$q->execute();$room=$q->get_result()->fetch_assoc();
$link='?id='.$id.'&t='.urlencode($token);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Your reservation | Lorence</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css"><link rel="stylesheet" href="css/booking-luxury.css"><script defer src="js/extra.js"></script></head><body><header class="lux-head"><a href="index.php">LORENCE GRAND HOTEL</a><a href="rooms.php">Rooms & suites</a></header><main class="lux-confirm"><div class="lux-intro"><span class="lux-symbol"><?=$confirmed?'✓':'•'?></span><p class="eyebrow"><?=h($eyebrow)?></p><h1>Thank you, <?=h($b['guest_name'])?>.</h1><p><?=h($lead)?></p></div><article class="lux-ticket"><div class="lux-photo"><?=room_img($room?:['name'=>$b['room_name']])?></div><div class="lux-details"><p class="eyebrow"><?=h($b['status'])?> · <?=h($b['payment_status'])?></p><h2>Booking <?=h(booking_ref($b))?></h2><h3><?=h($b['room_name'])?></h3><div class="lux-facts"><?php foreach(['Arrival'=>$b['check_in'],'Departure'=>$b['check_out'],'Guests'=>$b['guests'],'Total'=>peso(booking_total($b)),'Payment method'=>$b['payment_method']??'—','Reference'=>$b['payment_reference']??'—'] as $k=>$v):?><div><small><?=h($k)?></small><strong><?=h($v)?></strong></div><?php endforeach;?></div><div class="lux-actions"><a class="btn" href="receipt.php<?=h($link)?>">View receipt</a><?php if($confirmed):?><a class="btn btn-ghost" href="booking_calendar.php<?=h($link)?>">Add to calendar</a><?php endif;?><?php if($unpaid && $b['status']!=='Cancelled'):?><a class="btn" href="payment.php<?=h($link)?>">Complete payment</a><?php endif;?></div></div></article><h2>Your stay</h2><div class="lux-perks"><a href="stay.php<?=h($link)?>"><strong>Reception & stay tracking</strong><span>View your status and eligible QR check-in pass.</span></a><a href="index.php#contact"><strong>Contact concierge</strong><span>Get assistance with your visit.</span></a></div><div class="lux-actions"><a href="index.php">Return home</a><?php if($paid && $b['status']==='Checked out'):?><a href="review.php<?=h($link)?>">Review your stay</a><?php endif;?></div></main></body></html>
