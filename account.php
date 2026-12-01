<?php
require 'session_init.php'; require 'config.php'; require 'helpers.php';
expire_unpaid_bookings($conn);
if(empty($_SESSION['user_id'])){header('Location: login.php');exit;}
$id=(int)$_SESSION['user_id'];
$q=$conn->prepare('SELECT * FROM users WHERE id=?');$q->bind_param('i',$id);$q->execute();$u=$q->get_result()->fetch_assoc();
if(!$u){
  unset($_SESSION['user_id']);
  header('Location: login.php');
  exit;
}
$uName=(string)($u['name'] ?? '');
$uEmail=(string)($u['email'] ?? '');
$q=$conn->prepare('SELECT b.*, r.name AS room_name, r.category, r.price FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.user_id=? ORDER BY b.created_at DESC');
$q->bind_param('i',$id);$q->execute();
$receipts=$q->get_result()->fetch_all(MYSQLI_ASSOC);
require_once 'operations_schema.php';operations_schema($conn);$q=$conn->prepare("SELECT COALESCE(SUM(FLOOR(GREATEST(0,DATEDIFF(b.check_out,b.check_in)*r.price-COALESCE(b.discount_amount,0))/100)),0) AS points FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN stay_operations s ON s.booking_id=b.id WHERE b.user_id=? AND b.payment_status='Paid' AND b.status='Confirmed' AND s.stage='Checked out'");$q->bind_param('i',$id);$q->execute();$points=(int)$q->get_result()->fetch_assoc()['points'];$paidCount=0; foreach($receipts as $x){ if($x['payment_status']==='Paid') $paidCount++; }

function receipt_state(array $b): array {
    if ($b['status']==='Cancelled')      return ['cancelled','Cancelled'];
    if ($b['payment_status']==='Paid')   return ['paid','Paid'];
    if ($b['payment_status']==='BOOKED') return ['review','Payment under review'];
    return ['due','Payment due'];
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>My Receipts | LORENCE</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head><body>
<header class="nav dark"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a><a href="account.php" class="active">My Receipts</a><a href="logout.php">Logout</a></nav></header>
<main class="admin">
  <p class="eyebrow">GUEST PORTAL</p>
  <h1>Hello, <?=h($uName)?>.</h1>
  <div class="stats-grid"><div class="stat-card"><span class="stat-label">LOYALTY POINTS</span><strong><?=$points?></strong><small>1 point per ₱100 on completed stays · recognition only</small></div>
    <div class="stat-card"><span class="stat-label">RECEIPTS</span><strong><?=count($receipts)?></strong></div>
    <div class="stat-card"><span class="stat-label">PAID</span><strong><?=$paidCount?></strong></div>
    <div class="stat-card"><span class="stat-label">EMAIL</span><strong style="font-size:16px"><?=h($uEmail)?></strong></div>
  </div>
  <div class="section-head"><div><p class="eyebrow">YOUR STAYS</p><h2>My Receipts</h2></div></div>

  <?php if(!$receipts): ?>
    <div class="rc-empty">No receipts yet. Once you reserve a room, its receipt will appear here.<br><br><a class="btn btn-small" href="rooms.php">BROWSE ROOMS</a></div>
  <?php else: ?>
  <div class="rc-list">
    <?php foreach($receipts as $b):
      $bid=(int)$b['id']; $tok=urlencode(booking_token($bid));
      $view="receipt.php?id=$bid&t=$tok";
      [$cls,$label]=receipt_state($b);
      $n=booking_nights($b);
    ?>
    <article class="rc">
      <div><div class="rc-ref"><?=h(booking_ref($b))?></div><h3><?=h($b['room_name'])?></h3><small><?=h($b['category'])?></small></div>
      <div class="rc-stay"><?=h(date('M j, Y',strtotime($b['check_in'])))?> → <?=h(date('M j, Y',strtotime($b['check_out'])))?><br><small><?=$n?> night<?=$n>1?'s':''?> · <?=h($b['guests'])?> guest<?=$b['guests']>1?'s':''?></small></div>
      <div><div class="rc-amount"><?=peso(booking_total($b))?></div><span class="rc-chip <?=$cls?>"><?=h($label)?></span></div>
      <div class="rc-actions"><a class="btn btn-small" href="stay.php?id=<?=$bid?>&t=<?=$tok?>">TRACK STAY</a>
        <a class="btn btn-small" href="<?=$view?>">VIEW RECEIPT</a>
        <a class="btn btn-small btn-ghost" href="<?=$view?>&print=1">PRINT</a>
        <?php if($b['payment_status']==='Unpaid' && $b['status']!=='Cancelled'): ?><a class="btn btn-small btn-ghost" href="payment.php?id=<?=$bid?>&t=<?=$tok?>">PAY NOW</a><?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main></body></html>
