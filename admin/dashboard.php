<?php
require "auth.php";
require "../config.php";
require "../helpers.php";
require_once "../operations_schema.php"; operations_schema($conn);
expire_unpaid_bookings($conn);

date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');
$hour  = (int)date('G');
$greet = $hour < 12 ? 'Good morning.' : ($hour < 18 ? 'Good afternoon.' : 'Good evening.');

/* ---------- data ---------- */
$rooms = $conn->query("SELECT id, name, category, price, capacity FROM rooms ORDER BY price DESC")->fetch_all(MYSQLI_ASSOC);
$all   = $conn->query("SELECT b.*, r.price, r.name AS room_name,s.stage FROM bookings b JOIN rooms r ON r.id = b.room_id LEFT JOIN stay_operations s ON s.booking_id=b.id ORDER BY b.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$mix = ['Pending' => 0, 'Confirmed' => 0, 'Cancelled' => 0];
$revenue = 0.0; $collected = 0.0; $awaitingAmt = 0.0;
$arrivals = 0; $departures = 0; $unpaid = 0;
$attention = [];
$perDay = [];
for ($i = 6; $i >= 0; $i--) { $perDay[date('Y-m-d', strtotime("-$i day"))] = 0; }
$live = []; // active bookings that have not ended yet, per room

foreach ($all as $b) {
    $st = $b['status'];
    if (isset($mix[$st])) $mix[$st]++;
    $d = substr((string)$b['created_at'], 0, 10);
    if (isset($perDay[$d])) $perDay[$d]++;
    if ($st === 'Cancelled') continue;

    $total = booking_total($b);
    if ($st === 'Confirmed')              $revenue   += $total;
    if ($b['payment_status'] === 'Paid')  $collected += $total;
    if ($b['payment_status'] === 'BOOKED') { $awaitingAmt += $total; $attention[] = $b; }
    if ($b['payment_status'] === 'Unpaid') $unpaid++;
    if ($b['check_in']  === $today) $arrivals++;
    if ($b['check_out'] === $today) $departures++;
    if (($b['stage']??'') !== 'Checked out' && ($b['check_out'] > $today || ($b['stage']??'') === 'Checked in')) $live[$b['room_id']][] = $b;
}
foreach ($live as &$list) { usort($list, fn($x, $y) => strcmp($x['check_in'], $y['check_in'])); }
unset($list);

/* room board state */
$count = ['occupied' => 0, 'held' => 0, 'reserved' => 0, 'vacant' => 0];
foreach ($rooms as &$r) {
    $r['state'] = 'vacant'; $r['note'] = 'Free tonight';
    $first = $live[$r['id']][0] ?? null;
    if ($first) {
        if ($first['check_in'] <= $today) {
            $r['state'] = ($first['stage']??'') === 'Checked in' ? 'occupied' : 'held';
            $r['note']  = ($r['state'] === 'occupied' ? 'Occupied' : 'Held, awaiting confirmation') . ' until ' . date('M j', strtotime($first['check_out']));
        } else {
            $r['state'] = 'reserved';
            $r['note']  = 'Next arrival ' . date('M j', strtotime($first['check_in']));
        }
    }
    $count[$r['state']]++;
}
unset($r);

$totalRooms = max(1, count($rooms));
$inHouse    = $count['occupied'];
$occPct     = round(($count['occupied'] / $totalRooms) * 100);
$heldPct    = round(($count['held'] / $totalRooms) * 100);
$awaiting   = count($attention);
$recent     = array_slice($all, 0, 6);
$mixTotal   = max(1, array_sum($mix));
$maxDay     = max(1, max($perDay));

function plural(int $n, string $one, ?string $many = null): string { return $n . ' ' . ($n === 1 ? $one : ($many ?? $one . 's')); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Dashboard | LORENCE ADMIN</title><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/dashboard.css"><link rel="stylesheet" href="../css/refresh.css?v=admin3"><script defer src="../js/refresh.js"></script><script defer src="../js/extra.js"></script></head>
<body>
<header class="nav dark admin-nav">
  <a class="logo" href="../index.php">LORENCE <span>ADMIN</span></a>
  <nav><a href="dashboard.php" class="active">Dashboard</a><a href="index.php">Reservations</a><a href="rooms.php">Rooms</a><a href="reviews.php">Reviews</a><a href="promotions.php">Promotions</a><a href="operations.php">Operations</a><a href="calendar.php">Calendar</a><a href="logout.php">Logout</a></nav>
  <a class="btn btn-small" href="../index.php">VIEW SITE</a>
</header>

<main class="dash">
  <header class="dash-head">
    <div>
      <p class="dash-date"><?=h(date('l, F j, Y'))?></p>
      <h1><?=h($greet)?></h1>
      <p class="dash-sub">Today you have <b><?=plural($arrivals, 'arrival')?></b> and <b><?=plural($departures, 'departure')?></b>.
        <?php if ($awaiting): ?><b><?=plural($awaiting, 'payment')?></b> <?=$awaiting === 1 ? 'is' : 'are'?> waiting to be verified.<?php else: ?>Every submitted payment has been verified.<?php endif; ?></p>
    </div>
    <div class="dash-actions"><a class="btn btn-small" href="index.php">ALL RESERVATIONS</a><a class="btn btn-small btn-ghost" href="promotions.php">PROMOTIONS</a></div>
  </header>

  <section class="dash-top">
    <div class="panel">
      <div class="panel-head"><h2>Front desk today</h2><p class="panel-note"><?=h(date('M j'))?></p></div>
      <div class="desk-grid">
        <div class="desk-cell arrive"><span class="num"><?=$arrivals?></span><span class="lbl">Arriving</span><small>check-in today</small></div>
        <div class="desk-cell depart"><span class="num"><?=$departures?></span><span class="lbl">Departing</span><small>check-out today</small></div>
        <div class="desk-cell stay"><span class="num"><?=$inHouse?></span><span class="lbl">In-house</span><small>checked-in guests</small></div>
      </div>
      <div class="occ">
        <div class="occ-bar" role="img" aria-label="<?=$occPct?>% of rooms occupied">
          <i style="width:<?=$occPct?>%;background:var(--gold)"></i><i style="width:<?=$heldPct?>%;background:var(--copper)"></i>
        </div>
        <div class="occ-meta"><span><?=$count['occupied']?> of <?=count($rooms)?> rooms occupied (<?=$occPct?>%)</span><span><?=$count['held'] ? plural($count['held'], 'room') . ' held, awaiting confirmation' : 'No rooms on hold'?></span></div>
      </div>
    </div>

    <div class="panel money">
      <div class="panel-head"><h2>Revenue</h2><p class="panel-note">confirmed stays</p></div>
      <span class="num big"><?=h(peso($revenue))?></span>
      <span class="lbl">Confirmed revenue</span>
      <div class="money-split">
        <div><span class="num"><?=h(peso($collected))?></span><small>Collected (paid)</small></div>
        <div><span class="num"><?=h(peso($awaitingAmt))?></span><small>Awaiting verification</small></div>
      </div>
      <div class="bars" aria-label="New reservations in the last 7 days">
        <?php foreach ($perDay as $day => $n): ?>
        <div class="<?=$n ? '' : 'zero'?>"><em><?=$n?></em><i style="height:<?=max(4, round(($n / $maxDay) * 52))?>px"></i><span><?=h(date('D', strtotime($day)))?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="panel board">
    <div class="panel-head">
      <h2>Room board</h2>
      <div class="board-legend">
        <span><i class="dot" style="background:var(--gold)"></i>Occupied <?=$count['occupied']?></span>
        <span><i class="dot" style="background:var(--copper)"></i>Held <?=$count['held']?></span>
        <span><i class="dot" style="background:var(--slate)"></i>Reserved <?=$count['reserved']?></span>
        <span><i class="dot" style="background:var(--sage)"></i>Vacant <?=$count['vacant']?></span>
      </div>
    </div>
    <div class="rooms">
      <?php foreach ($rooms as $r): ?>
      <div class="key <?=h($r['state'])?>">
        <div><small><?=h($r['category'])?> · sleeps <?=(int)$r['capacity']?></small><h3><?=h($r['name'])?></h3></div>
        <p><?=h($r['note'])?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="dash-low">
    <div class="stack">
      <div class="panel">
        <div class="panel-head"><h2>Needs your attention</h2><a href="index.php">Open reservations</a></div>
        <?php if ($attention): ?>
        <ul class="todo">
          <?php foreach (array_slice($attention, 0, 5) as $b): ?>
          <li>
            <b><?=h($b['guest_name'])?></b>
            <span class="num amt"><?=h(peso(booking_total($b)))?></span>
            <small><?=h(booking_ref($b))?> · <?=h($b['payment_method'] ?? 'Payment')?> ref <?=h($b['payment_reference'] ?? '-')?></small>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <div class="empty">No payments are waiting for verification.</div>
        <?php endif; ?>
        <?php if ($unpaid): ?><p class="panel-note" style="margin-top:14px"><?=plural($unpaid, 'reservation')?> still unpaid (guest has not submitted a reference yet).</p><?php endif; ?>
      </div>

      <div class="panel">
        <div class="panel-head"><h2>Reservation status</h2><p class="panel-note"><?=array_sum($mix)?> total</p></div>
        <div class="mix-bar">
          <i style="width:<?=round($mix['Confirmed'] / $mixTotal * 100, 1)?>%;background:var(--sage)"></i>
          <i style="width:<?=round($mix['Pending'] / $mixTotal * 100, 1)?>%;background:var(--copper)"></i>
          <i style="width:<?=round($mix['Cancelled'] / $mixTotal * 100, 1)?>%;background:var(--rose)"></i>
        </div>
        <div class="mix-legend">
          <div><span><i class="dot" style="background:var(--sage)"></i>Confirmed</span><span class="num"><?=$mix['Confirmed']?></span></div>
          <div><span><i class="dot" style="background:var(--copper)"></i>Pending</span><span class="num"><?=$mix['Pending']?></span></div>
          <div><span><i class="dot" style="background:var(--rose)"></i>Cancelled</span><span class="num"><?=$mix['Cancelled']?></span></div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Recent reservations</h2><a href="index.php">View all</a></div>
      <?php if ($recent): ?>
      <ul class="recent">
        <?php foreach ($recent as $b):
          $pay = $b['payment_status'] === 'BOOKED' ? ['review', 'Under review'] : ($b['payment_status'] === 'Paid' ? ['paid', 'Paid'] : ['unpaid', 'Unpaid']);
          $n = booking_nights($b); ?>
        <li>
          <div><b><?=h($b['guest_name'])?></b><small><?=h(booking_ref($b))?> · <?=h($b['room_name'])?></small></div>
          <div class="dates"><?=h(date('M j', strtotime($b['check_in'])))?> to <?=h(date('M j', strtotime($b['check_out'])))?><small><?=plural($n, 'night')?> · <?=plural((int)$b['guests'], 'guest')?></small></div>
          <div class="right"><span class="num amt"><?=h(peso(booking_total($b)))?></span>
            <div class="pills"><span class="pill <?=h(strtolower($b['status']))?>"><?=h($b['stage']??$b['status'])?></span><span class="pill <?=$pay[0]?>"><?=$pay[1]?></span></div></div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?><div class="empty">No reservations yet.</div><?php endif; ?>
    </div>
  </section>
</main>
</body></html>
