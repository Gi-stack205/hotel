<?php
require "config.php";
require_once "session_init.php";
require "csrf.php";
require_once "booking_token.php";
require_once "helpers.php";
require_once "emails.php";
expire_unpaid_bookings($conn); require_once 'operations_schema.php'; operations_schema($conn);

$room_id = (int)($_GET['room_id'] ?? $_POST['room_id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
if (!$r) die("Room not found.");

$check_in  = $_POST['check_in']  ?? $_GET['check_in']  ?? '';
$check_out = $_POST['check_out'] ?? $_GET['check_out'] ?? '';
$max_guests = max(1, min(10, (int)($r['capacity'] ?? 4)));
$guests = (int)($_POST['guests'] ?? $_GET['guests'] ?? 1);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($guests < 1 || $guests > $max_guests)) $guests = 1;
$promo_code = strtoupper(trim($_POST['promo_code'] ?? $_GET['promo_code'] ?? ''));
$discount_amount = 0.00;
$promo = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = "Your session expired, please try again.";
    } else {
        $name  = trim($_POST['guest_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !valid_stay($check_in,$check_out) || strtotime($check_out) <= strtotime($check_in)) {
            $error = "Please complete the form with valid dates.";
        } elseif ($guests < 1 || $guests > $max_guests) {
            $error = "This room allows up to " . $max_guests . " guests.";
        } else {
            $promo = validate_promo($conn, $promo_code);
            if ($promo_code !== '' && !$promo) {
                $error = "The promo code is invalid or expired.";
            } else {
                $nights = max(1, (int)round((strtotime($check_out)-strtotime($check_in))/86400));
                $gross = $nights * (float)$r['price'];
                $discount_amount = $promo ? round($gross * ((float)$promo['discount_percent']/100), 2) : 0.00;
            // Prevent double-booking: reject if an overlapping, non-cancelled
            // booking already exists for this room.
            $conn->begin_transaction();
            $lock=$conn->prepare('SELECT id FROM rooms WHERE id=? FOR UPDATE'); $lock->bind_param('i',$room_id); $lock->execute(); $lock->get_result()->fetch_assoc();
            $overlap = $conn->prepare(
                "SELECT COUNT(*) c FROM bookings
                 WHERE room_id = ? AND status != 'Cancelled'
                 AND check_in < ? AND check_out > ?"
            );
            $overlap->bind_param("iss", $room_id, $check_out, $check_in);
            $overlap->execute();
            $conflict = $overlap->get_result()->fetch_assoc()['c'];

            $maintenance=$conn->query("SELECT state FROM housekeeping WHERE room_id=$room_id")->fetch_assoc()['state']??'';if ($conflict > 0 || $maintenance==='Maintenance') {
                $conn->rollback();
                $error = "Sorry, this room is not available for the selected dates. Please choose different dates.";
            } else {
                $_user_id=!empty($_SESSION['user_id'])?(int)$_SESSION['user_id']:null;
$stmt=$conn->prepare("INSERT INTO bookings (room_id,user_id,guest_name,email,phone,check_in,check_out,guests,status,promo_code,discount_amount) VALUES (?,?,?,?,?,?,?,?,'Pending',?,?)");
$stmt->bind_param("iisssssisd",$room_id,$_user_id,$name,$email,$phone,$check_in,$check_out,$guests,$promo_code,$discount_amount);
$stmt->execute();
                $booking_id = $conn->insert_id;
                $conn->commit();
                $token = booking_token($booking_id);
                try { send_booking_received($conn, $booking_id); } catch (Throwable $e) { error_log('Booking email failed: ' . $e->getMessage()); }
                header("Location: payment.php?id=" . $booking_id . "&t=" . $token);
                exit;
            }
            }
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Reserve | LORENCE</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head>
<body><header class="nav dark"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a></nav></header>
<main class="booking-page"><div class="booking-summary"><div class="room-image"><?=room_img($r)?><span class="cap-badge"><?=$max_guests?> guest<?=$max_guests>1?'s':''?> max</span></div><p class="eyebrow"><?=htmlspecialchars($r['category'])?></p><h1><?=htmlspecialchars($r['name'])?></h1><p><?=htmlspecialchars($r['description'])?></p><h3>₱<?=number_format($r['price'],2)?> / night</h3><p class="cap-line">Sleeps up to <b><?=$max_guests?> guest<?=$max_guests>1?'s':''?></b></p></div>
<form class="booking-form" method="post"><h2>Your Reservation</h2><?php if($error):?><div class="error"><?=htmlspecialchars($error)?></div><?php endif;?><?=csrf_field()?><input type="hidden" name="room_id" value="<?=$r['id']?>"><label>FULL NAME<input name="guest_name" required value="<?=htmlspecialchars($_POST['guest_name'] ?? '')?>"></label><label>EMAIL<input type="email" name="email" required value="<?=htmlspecialchars($_POST['email'] ?? '')?>"></label><label>PHONE NUMBER<input name="phone" required value="<?=htmlspecialchars($_POST['phone'] ?? '')?>"></label><div class="form-row"><label>CHECK-IN<input type="date" name="check_in" value="<?=htmlspecialchars($check_in)?>" required></label><label>CHECK-OUT<input type="date" name="check_out" value="<?=htmlspecialchars($check_out)?>" required></label></div><label>GUESTS<select name="guests"><?php for($i=1;$i<=$max_guests;$i++):?><option value="<?=$i?>" <?=$i==$guests?'selected':''?>><?=$i?></option><?php endfor;?></select><small style="display:block;color:#888;margin-top:6px">Maximum <?=$max_guests?> guests</small></label><label>PROMO CODE <span style="color:#888">(optional)</span><input name="promo_code" value="<?=htmlspecialchars($promo_code)?>" placeholder="e.g. WELCOME10"></label><div id="estimate" aria-live="polite" data-rate="<?=h($r['price'])?>"></div><button class="btn-reserve full" type="submit">CONFIRM RESERVATION <span>→</span></button></form></main><script src="js/spatial.js" defer></script></body></html>
