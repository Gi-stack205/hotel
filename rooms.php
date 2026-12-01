<?php
require "config.php";
require_once "helpers.php";
expire_unpaid_bookings($conn); require_once 'operations_schema.php'; operations_schema($conn);
$check_in=$_GET['check_in']??''; $check_out=$_GET['check_out']??''; $guests=max(1,min(10,(int)($_GET['guests']??1)));
$category=trim($_GET['category']??'');
$budget=max(0,(float)($_GET['budget']??0));
$amenity=$_GET['amenity']??''; $where=["NOT EXISTS (SELECT 1 FROM housekeeping h WHERE h.room_id=r.id AND h.state='Maintenance')"]; $params=[]; $types='';
if (in_array($amenity,['Wi-Fi','Breakfast','Concierge'],true)) { /* These amenities are advertised for every room. */ }
if ($budget>0) { $where[]='r.price <= ?'; $params[]=$budget; $types.='d'; }
if ($guests > 0) { $where[]='r.capacity >= ?'; $params[]=$guests; $types.='i'; }
if ($category !== '') { $where[]='r.category = ?'; $params[]=$category; $types.='s'; }
if (valid_stay($check_in,$check_out)) {
    $where[]="NOT EXISTS (SELECT 1 FROM bookings b WHERE b.room_id=r.id AND b.status!='Cancelled' AND b.check_in < ? AND b.check_out > ?)";
    $params[]=$check_out; $params[]=$check_in; $types.='ss';
}
$sql="SELECT r.* FROM rooms r".($where?" WHERE ".implode(" AND ",$where):"")." ORDER BY r.price DESC";
$stmt=$conn->prepare($sql);
if ($params) $stmt->bind_param($types,...$params);
$stmt->execute();
$rooms=$stmt->get_result();
$categories=$conn->query("SELECT DISTINCT category FROM rooms ORDER BY category");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Rooms | LORENCE</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script><link rel="stylesheet" href="css/booking-luxury.css"></head>
<body><header class="nav dark"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a><a href="index.php#amenities">Amenities</a><a href="index.php#experience">Experience</a><a href="index.php#contact">Contact</a></nav><a class="text-link" href="login.php">LOGIN</a><a class="btn btn-small" href="rooms.php">BOOK NOW</a></header>
<section class="page-title"><p class="eyebrow">THE COLLECTION</p><h1>Rooms & Suites</h1><p>Choose your private retreat.</p></section>
<form class="room-filters" method="get">
  <label>CHECK-IN<input type="date" name="check_in" value="<?=htmlspecialchars($check_in)?>"></label>
  <label>CHECK-OUT<input type="date" name="check_out" value="<?=htmlspecialchars($check_out)?>"></label>
  <label>GUESTS<select name="guests"><?php for($i=1;$i<=10;$i++):?><option value="<?=$i?>" <?=$i==$guests?'selected':''?>><?=$i?></option><?php endfor;?></select></label>
  <label>CATEGORY<select name="category"><option value="">All rooms</option><?php while($c=$categories->fetch_assoc()):?><option value="<?=htmlspecialchars($c['category'])?>" <?=$category===$c['category']?'selected':''?>><?=htmlspecialchars($c['category'])?></option><?php endwhile;?></select></label>
  <label>MAX NIGHTLY PRICE (₱)<input type="number" min="0" name="budget" value="<?=h($budget?:'')?>"></label><label>AMENITIES<select name="amenity"><option value="">All amenities</option><?php foreach(['Wi-Fi','Breakfast','Concierge'] as $a):?><option <?= $amenity===$a?'selected':'' ?>><?=h($a)?></option><?php endforeach;?></select></label><button class="btn" type="submit">CHECK AVAILABILITY</button>
</form>
<section class="upgrade-panel"><h2>Plan your perfect stay</h2><p>Select arrival and departure dates. Prices are the lowest available nightly rates for your guest count; search to verify the same room is available throughout your stay.</p><div class="cal-tools"><button type="button" id="cal-prev">← Previous</button><span id="cal-selection" aria-live="polite"></span><button type="button" id="cal-next">Next →</button></div><div id="availability-grid" class="availability-grid" data-today="<?=date('Y-m-d')?>" aria-live="polite"></div><p>● Available · Full = no rooms · Gold = selected dates</p><button type="button" class="btn" id="cal-search">Find rooms for these dates</button></section><script defer src="js/calendar.js"></script><main class="room-list"><?php if(($check_in||$check_out)&&!valid_stay($check_in,$check_out)):?><p class="error">Choose valid future stay dates to check availability.</p><?php endif; ?><?php if(!$rooms->num_rows):?><p>No matching rooms. Try different dates or filters.</p><?php endif;?>
<?php while($room=$rooms->fetch_assoc()): ?>
<article class="room-wide"><div class="room-image"><?=room_img($room)?><span class="cap-badge" title="Maximum guests"><?=(int)$room['capacity']?> guest<?=(int)$room['capacity']>1?'s':''?> max</span></div><div class="room-info"><p class="eyebrow"><?=htmlspecialchars($room['category'])?></p><h2><?=htmlspecialchars($room['name'])?></h2><p><?=htmlspecialchars($room['description'])?></p><ul><li>King-size bed</li><li>Complimentary Wi-Fi</li><li>Breakfast included</li><li>24-hour concierge</li><li><b>Sleeps up to <?=(int)$room['capacity']?> guest<?=(int)$room['capacity']>1?'s':''?></b></li></ul><div class="room-bottom"><strong>₱<?=number_format($room['price'],2)?> <small>/ night</small></strong><a class="btn-reserve" href="booking.php?room_id=<?=$room['id']?>&check_in=<?=urlencode($check_in)?>&check_out=<?=urlencode($check_out)?>&guests=<?=$guests?>">RESERVE <span>→</span></a></div></div></article>
<?php endwhile; ?>
</main><script src="js/spatial.js" defer></script></body></html>
