<?php
require "config.php";
require "csrf.php";
require "payments.php";   // also loads helpers + emails

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$token = $_GET['t'] ?? $_POST['t'] ?? '';
if (!booking_token_verify($id, $token)) {
    http_response_code(403);
    die("You don't have access to this reservation.");
}
$b = fetch_booking($conn, $id);
if (!$b) die("Booking not found.");


$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    if (($_SESSION['receipt_resent_' . $id] ?? 0) > time() - 60) {
        $msg = 'Please wait a minute before requesting another email.';
    } else {
        $_SESSION['receipt_resent_' . $id] = time();
        send_payment_confirmed($conn, $id);   // re-sends to the guest (and the hotel copy)
        $msg = 'Receipt sent to ' . $b['email'] . '.';
    }
}

$nights = booking_nights($b);
$rate   = (float)$b['price'];
$total  = booking_total($b);
$paidAt = $b['paid_at'] ?: $b['created_at'];
$paid = $b['payment_status'] === 'Paid';
$stamp = $paid ? 'PAID' : ($b['payment_status'] === 'BOOKED' ? 'BOOKED' : 'BOOKING RECEIPT');
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Receipt <?=h(booking_ref($b))?> | LORENCE</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head>
<body>
<header class="nav dark no-print"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a></nav></header>
<main class="receipt-page">
  <div class="receipt-actions no-print">
    <?php if (!empty($_SESSION['user_id'])): ?><a class="btn btn-ghost" href="account.php" style="margin-right:auto">← MY RECEIPTS</a><?php endif; ?>
    <button class="btn" type="button" onclick="window.print()">PRINT RECEIPT</button>
    <form method="post" style="display:inline"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="t" value="<?=h($token)?>"><button class="btn btn-ghost" type="submit">EMAIL ME A COPY</button></form>
  </div>
  <?php if ($msg): ?><div class="notice no-print"><?=h($msg)?></div><?php endif; ?>

  <article class="receipt-sheet">
    <div class="stamp <?= $paid ? 'paid' : 'pending' ?>"><?=h($stamp)?></div>
    <div class="r-head">
      <div><div class="r-brand">LORENCE</div><div class="r-sub">GRAND HOTEL</div></div>
      <div class="r-meta"><b><?= $paid ? 'OFFICIAL PAYMENT RECEIPT' : 'BOOKING RECEIPT' ?></b><br>Receipt no. <?=h(booking_ref($b))?><br><?= $paid ? 'Date paid: ' . h(date('F j, Y g:i A', strtotime($paidAt))) : 'Booking date: ' . h(date('F j, Y g:i A', strtotime($b['created_at']))) ?></div>
    </div>
    <div class="r-grid">
      <div><small>BILLED TO</small><?=h($b['guest_name'])?><br><?=h($b['email'])?><br><?=h($b['phone'])?></div>
      <div><small>FROM</small><?=h(HOTEL_NAME)?><br><?=h(HOTEL_ADDRESS)?><br><?=h(HOTEL_PHONE)?></div>
      <div><small>STAY</small><?=h($b['check_in'])?> → <?=h($b['check_out'])?><br><?=$nights?> night<?=$nights>1?'s':''?> · <?=h($b['guests'])?> guest<?=$b['guests']>1?'s':''?></div>
      <div><small>PAYMENT</small><?=h($b['payment_method'] ?? 'Not selected')?><br>Ref: <?=h($b['payment_reference'] ?? 'Not submitted')?><br>Status: <b><?=h($b['payment_status'])?></b></div>
    </div>
    <table class="r-table">
      <tr><th>Description</th><th class="num">Nights</th><th class="num">Rate</th><th class="num">Amount</th></tr>
      <tr><td><?=h($b['room_name'])?> <span class="muted">(<?=h($b['room_category'])?>)</span></td><td class="num"><?=$nights?></td><td class="num"><?=peso($rate)?></td><td class="num"><?=peso($nights * $rate)?></td></tr>
      <?php if ((float)($b['discount_amount'] ?? 0) > 0): ?><tr><td>Promo discount<?=!empty($b['promo_code'])?' ('.h($b['promo_code']).')':''?></td><td></td><td></td><td class="num">−<?=peso((float)$b['discount_amount'])?></td></tr><?php endif; ?>
    </table>
    <div class="r-total"><span><?= $paid ? 'Total paid' : 'Total due' ?></span><span><?=peso($total)?></span></div>
    <p class="r-foot">Thank you for booking with LORENCE. This <?= $paid ? 'payment receipt confirms payment' : 'booking receipt confirms your reservation details only; payment is not yet confirmed' ?>. Please present it at check-in. Questions? <?=h(HOTEL_EMAIL)?></p>
  </article>
</main>
<script src="js/spatial.js" defer></script>
<?php if (!empty($_GET['print'])): ?><script>window.addEventListener("load", function(){ setTimeout(function(){ window.print(); }, 450); });</script><?php endif; ?>
</body></html>
