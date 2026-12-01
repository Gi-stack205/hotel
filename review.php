<?php
require "config.php";
require "csrf.php";
require_once "booking_token.php";
require_once "helpers.php";

$id=(int)($_GET['id']??$_POST['id']??0);
$token=$_GET['t']??$_POST['t']??'';
if(!booking_token_verify($id,$token)){http_response_code(403);die("You don't have access to this reservation.");}
$b=fetch_booking($conn,$id);
require_once 'operations_schema.php';operations_schema($conn);$stage=$conn->query("SELECT stage FROM stay_operations WHERE booking_id=$id")->fetch_assoc()['stage']??'';
if($stage!=='Checked out') die('Reviews are available after checkout.');
if(!$b || $b['payment_status']!=='Paid') die("Reviews are available after a paid reservation.");
$error=''; $success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify()) $error='Your session expired. Please try again.';
  else{
    $rating=(int)($_POST['rating']??0); $comment=trim($_POST['comment']??''); $details=[];foreach(['cleanliness','service','comfort'] as $k){$v=(int)($_POST[$k]??0);if($v<1||$v>5){$rating=0;} $details[]=ucfirst($k).': '.$v.'/5';} $comment=implode(' | ',$details)."\n".$comment;
    if($rating<1||$rating>5||strlen($comment)<5) $error='Please choose a rating and write at least 5 characters.';
    else{
      $q=$conn->prepare("SELECT id FROM reviews WHERE booking_id=? LIMIT 1"); $q->bind_param("i",$id); $q->execute();
      if($q->get_result()->fetch_assoc()) $error='You already submitted a review for this reservation.';
      else{
        $q=$conn->prepare("INSERT INTO reviews(booking_id,room_id,guest_name,rating,comment,status) VALUES(?,?,?,?,?,'Pending')");
        $q->bind_param("iisis",$id,$b['room_id'],$b['guest_name'],$rating,$comment); $q->execute();
        $success='Thank you! Your review has been submitted for approval.';
      }
    }
  }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Review | LORENCE</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head>
<body><header class="nav dark"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a></nav></header>
<main class="booking-page"><div class="booking-summary"><p class="eyebrow">YOUR STAY</p><h1>Share your experience.</h1><p><?=h($b['room_name'])?> · <?=h($b['check_in'])?> → <?=h($b['check_out'])?></p><p>We'd love to hear what made your stay special.</p></div>
<form class="booking-form" method="post"><h2>Guest Review</h2><?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?><?php if($success):?><div class="notice"><?=h($success)?></div><?php endif;?><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="t" value="<?=h($token)?>"><label>RATING<select name="rating" required><option value="">Choose rating</option><option value="5">★★★★★ Excellent</option><option value="4">★★★★☆ Very Good</option><option value="3">★★★☆☆ Good</option><option value="2">★★☆☆☆ Fair</option><option value="1">★☆☆☆☆ Poor</option></select></label><?php foreach(['cleanliness','service','comfort'] as $k):?><label><?=h(ucfirst($k))?><select name="<?=$k?>" required><option value="">Choose rating</option><?php for($i=5;$i>=1;$i--):?><option value="<?=$i?>"><?=$i?> / 5</option><?php endfor;?></select></label><?php endforeach;?><label>YOUR COMMENT<textarea name="comment" rows="6" required placeholder="Tell us about your stay..."></textarea></label><button class="btn full" type="submit">SUBMIT REVIEW →</button></form></main>
<script src="js/spatial.js" defer></script></body></html>