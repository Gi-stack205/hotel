<?php
require "config.php";
require "csrf.php";
require "payments.php";

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? 0, FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    http_response_code(400);
    die("Invalid reservation.");
}

$token = is_string($_GET['t'] ?? $_POST['t'] ?? null) ? ($_GET['t'] ?? $_POST['t']) : '';

if (!booking_token_verify($id, $token)) {
    http_response_code(403);
    die("You don't have access to this reservation.");
}

expire_unpaid_bookings($conn);   // frees rooms whose payment window has run out

$b = fetch_booking($conn, $id);
if (!$b) die("Booking not found.");
if ($b['status'] === 'Cancelled') {
    die("This reservation was cancelled or its payment window expired. Please make a new reservation from the Rooms page.");
}

if ($b['payment_status'] !== 'Unpaid') {
    $page = $b['payment_status'] === 'Paid' ? 'receipt.php' : 'confirmation.php';
    header('Location: ' . booking_link($page, $id));
    exit;
}

$nights   = booking_nights($b);
$rate     = (float)$b['price'];
$gross    = $nights * $rate;
$discount = (float)($b['discount_amount'] ?? 0);
$total    = booking_total($b);
$online   = paymongo_enabled();
$methods  = payment_methods();
$holdLeft = booking_hold_seconds_left($conn, $id);

$error  = '';
$notice = !empty($_GET['cancelled']) ? 'Payment was cancelled and you were not charged. You can try again below.' : '';
$picked = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = "Your session expired, please try again.";
    } elseif (($_POST['action'] ?? '') === 'hotel') {
        $q=$conn->prepare("UPDATE bookings SET payment_method='Pay at hotel', payment_status='BOOKED', hold_until=NULL WHERE id=? AND payment_status='Unpaid' AND status<>'Cancelled'"); $q->bind_param('i',$id);$q->execute();header('Location: '.booking_link('confirmation.php',$id));exit;
    } elseif (($_POST['action'] ?? '') === 'online' && $online) {
        try {
            header("Location: " . paymongo_create_checkout($conn, $b)); exit;
        } catch (Throwable $e) {
            error_log('Checkout create failed: ' . $e->getMessage());
            $error = "We couldn't start the online payment. Please try again, or pay manually below.";
        }
    } else {
        $key = (string)($_POST['payment_method'] ?? '');
        $picked = isset($methods[$key]) ? $key : '';
        $reference = normalize_payment_reference((string)($_POST['reference'] ?? ''));
        if ($picked === '') {
            $error = "Please choose how you paid.";
        } elseif (!preg_match('/^[A-Z0-9]{6,40}$/', $reference)) {
            $error = "Please enter the reference number from your payment receipt (6-40 letters or numbers).";
        } else {
            try {
                $dup = $conn->prepare("SELECT id FROM bookings WHERE payment_reference = ? AND id <> ? AND payment_status IN ('BOOKED','Paid') LIMIT 1");
                $dup->bind_param("si", $reference, $id);
                $dup->execute();
                if ($dup->get_result()->fetch_assoc()) {
                    $error = "That reference number has already been used for another reservation. Please check it, or contact us at " . HOTEL_PHONE . ".";
                } else {
                    $label = $methods[$picked]['label'];
                    $upd = $conn->prepare("UPDATE bookings SET payment_method=?, payment_reference=?, payment_status='BOOKED', payment_note=NULL, hold_until=NULL WHERE id=? AND payment_status='Unpaid' AND status <> 'Cancelled'");
                    $upd->bind_param("ssi", $label, $reference, $id);
                    $upd->execute();
                    try { send_payment_submitted($conn, $id); } catch (Throwable $e) { error_log($e->getMessage()); }
                    header("Location: confirmation.php?id=" . $id . "&t=" . urlencode($token)); exit;
                }
            } catch (Throwable $e) {
                error_log('Manual payment save failed: ' . $e->getMessage());
                $error = "We couldn't save your payment details. Please try again.";
            }
        }
    }
}
$amountPlain = number_format($total, 2, '.', '');
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Payment | LORENCE</title>
<script>document.documentElement.classList.add('js')</script>
<link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/payment.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head>
<body>
<header class="nav dark"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a></nav></header>
<main class="payx">

  <ol class="payx-steps" aria-label="Booking progress">
    <li class="done"><i>1</i>Reserved</li>
    <li class="now"><i>2</i>Pay</li>
    <li><i>3</i>We verify</li>
    <li><i>4</i>Confirmed</li>
  </ol>

  <section class="payx-summary">
    <div>
      <p class="payx-ref">RESERVATION <?=h(booking_ref($b))?></p>
      <h1>Complete your payment</h1>
      <p class="payx-stay"><?=h($b['room_name'])?> · <?=h(date('M j', strtotime($b['check_in'])))?> to <?=h(date('M j, Y', strtotime($b['check_out'])))?> · <?=(int)$b['guests']?> guest<?=(int)$b['guests'] > 1 ? 's' : ''?></p>
      <?php if ($holdLeft !== null): ?>
      <p class="payx-hold" id="hold" data-seconds="<?=$holdLeft?>">Room held for you: <b id="hold-clock">--:--:--</b></p>
      <?php endif; ?>
    </div>
    <dl class="payx-bill">
      <div><dt><?=h(peso($rate))?> × <?=$nights?> night<?=$nights > 1 ? 's' : ''?></dt><dd><?=h(peso($gross))?></dd></div>
      <?php if ($discount > 0): ?><div class="off"><dt>Promo<?=!empty($b['promo_code']) ? ' ' . h($b['promo_code']) : ''?></dt><dd>− <?=h(peso($discount))?></dd></div><?php endif; ?>
      <div class="total"><dt>Total due</dt><dd><?=h(peso($total))?></dd></div>
    </dl>
  </section>

  <?php if ($notice): ?><div class="notice"><?=h($notice)?></div><?php endif; ?>
  <?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
  <?php if (!empty($b['payment_note'])): ?><div class="error"><b>Your last payment could not be verified.</b> <?=h($b['payment_note'])?></div><?php endif; ?>

  <?php if ($online): ?>
  <form class="pay-online" method="post">
    <?=csrf_field()?>
    <input type="hidden" name="id" value="<?=$id?>">
    <input type="hidden" name="t" value="<?=h($token)?>">
    <input type="hidden" name="action" value="online">
    <p class="eyebrow">PAY ONLINE</p>
    <h3>Pay securely in a minute</h3>
    <p>You’ll be taken to a secure payment page. Your reservation is confirmed instantly and your receipt is emailed to you.</p>
    <div class="pay-chips"><span>GCash</span><span>Maya</span><span>GrabPay</span><span>Card</span></div>
    <button class="btn-reserve full" type="submit">PAY <?=h(peso($total))?> NOW <span>→</span></button>
  </form>
  <?php endif; ?>

  <form class="pay-online" method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="t" value="<?=h($token)?>"><input type="hidden" name="action" value="hotel"><h3>Pay at the hotel</h3><p>Request a reservation and pay at reception. Staff must verify payment before check-in.</p><button class="btn" type="submit">Request pay at hotel</button></form><?php if(!$online):?><p>Card checkout is unavailable until the hotel configures its payment provider.</p><?php endif;?>
  <details class="manual-pay payx-manual" <?=($online && !$error && $picked === '') ? '' : 'open'?>>
    <summary><?=$online ? 'Prefer to pay manually? E-wallet or bank transfer' : 'Pay by e-wallet or bank transfer'?></summary>
    <form class="payx-form" method="post" id="payx-form" novalidate>
      <?=csrf_field()?>
      <input type="hidden" name="id" value="<?=$id?>">
      <input type="hidden" name="t" value="<?=h($token)?>">
      <input type="hidden" name="action" value="manual">

      <p class="payx-label">1. Choose how you will pay</p>
      <div class="payx-methods">
        <?php foreach ($methods as $key => $m): ?>
        <label class="payx-method">
          <input type="radio" name="payment_method" value="<?=h($key)?>" <?=$picked === $key ? 'checked' : ''?> required>
          <span class="payx-card"><small><?=h($m['tag'])?></small><b><?=h($m['label'])?></b></span>
        </label>
        <?php endforeach; ?>
      </div>

      <?php foreach ($methods as $key => $m): ?>
      <div class="payx-panel" data-panel="<?=h($key)?>" data-hint="<?=h($m['hint'])?>">
        <div class="payx-pay-grid">
          <div class="payx-copy-row"><span>Amount to send</span><b><?=h(peso($total))?></b><button type="button" class="payx-copy" data-copy="<?=h($amountPlain)?>">Copy</button></div>
          <?php if ($key !== 'gcash'): ?>
          <div class="payx-copy-row"><span><?=$key === 'bank' ? h($m['bank']) . ' account number' : h($m['label']) . ' number'?></span><b><?=h($m['number'])?></b><button type="button" class="payx-copy" data-copy="<?=h(preg_replace('/[^0-9A-Za-z]/', '', $m['number']))?>">Copy</button></div>
          <div class="payx-copy-row"><span>Account name</span><b><?=h($m['name'])?></b></div>
          <?php else: ?>
          <p class="payx-gcash-note">Scan the hotel QR code below. Confirm the recipient and amount inside GCash before sending. The QR recipient may differ from any previously configured GCash number.</p>
          <?php endif; ?>
        </div>
        <?php if ($m['qr']): ?><div class="payx-qr-wrap"><img class="payx-qr" src="<?=h($m['qr'])?>" alt="<?=h($m['label'])?> payment QR code" loading="lazy"><?php if ($key === 'gcash'): ?><a class="payment-action" href="<?=h($m['qr'])?>" download="lorence-hotel-gcash-qr.jpg">Save GCash QR image</a><?php endif; ?></div><?php endif; ?>
        <ol class="payx-steps-list"><?php foreach ($m['steps'] as $st): ?><li><?=h($st)?></li><?php endforeach; ?></ol>
        <?php if ($m['link']): ?><a class="payment-action" href="<?=h($m['link'])?>" target="_blank" rel="noopener"><?=h($m['link_text'])?> <span>↗</span></a><?php endif; ?>
      </div>
      <?php endforeach; ?>

      <p class="payx-label">2. Enter your reference number</p>
      <label class="payx-ref-field">
        <input name="reference" id="payx-ref" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="e.g. 8823941021234" maxlength="60" required>
        <small id="payx-hint">Pick a payment method above to see where to find it.</small>
      </label>
      <button class="btn-reserve full" type="submit" id="payx-submit">I'VE PAID, SUBMIT REFERENCE <span>→</span></button>
      <p class="payment-note">Your room stays reserved while our team checks your reference, usually within a few hours. Your PAID receipt is issued once it is verified.</p>
    </form>
  </details>
</main>
<script src="js/payment.js" defer></script>
<script src="js/spatial.js" defer></script>
</body></html>
