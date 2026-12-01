<?php
require "config.php";
require_once "helpers.php";
$top = $conn->query("SELECT id,name,category,price,image,capacity FROM rooms ORDER BY price DESC LIMIT 1")->fetch_assoc();
$reviews = $conn->query("SELECT guest_name,rating,comment FROM reviews WHERE status='Published' ORDER BY created_at DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LORENCE Grand Hotel</title><link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head>
<body>
<header class="nav">
  <a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a>
  <nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a><a href="#amenities">Amenities</a><a href="#experience">Experience</a><a href="#contact">Contact</a><a href="account.php">Guest portal</a><a href="concierge.php">Concierge</a></nav>
</header>

<section class="hero">
  <div class="hero-overlay"></div>
  <div class="orb o1"></div><div class="orb o2"></div>
  <div class="hero-content">
    <p class="eyebrow">WELCOME TO LORENCE</p>
    <h1>Luxury Beyond<br><em>Expectation.</em></h1>
    <p class="hero-text">An extraordinary stay, designed around comfort, privacy, and timeless elegance.</p>
    <div style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn" href="rooms.php">EXPLORE ROOMS</a><a class="btn btn-ghost" href="#offers">SPECIAL OFFERS</a></div>
  </div>
  <div class="hero-stage">
    <?php if ($top): ?>
    <a class="pane pane-room" style="--d:70" href="booking.php?room_id=<?=(int)$top['id']?>">
      <span class="pane-img"><?=room_img($top)?></span>
      <span class="pane-body"><small><?=htmlspecialchars($top['category'])?> · up to <?=(int)$top['capacity']?> guests</small><b><?=htmlspecialchars($top['name'])?></b><i>₱<?=number_format($top['price'],2)?> / night</i></span>
    </a>
    <?php endif; ?>
    <div class="pane pane-pool" style="--d:130"><b>Infinity Pool</b><span>A quiet rooftop retreat with uninterrupted city views.</span></div>
    <div class="pane pane-pay" style="--d:30"><b>Reserve online</b><span>Pay securely, receive your receipt by email.</span></div>
  </div>
</section>

<section class="booking-bar">
  <form action="rooms.php" method="get">
    <label>CHECK-IN<input type="date" name="check_in" required></label>
    <label>CHECK-OUT<input type="date" name="check_out" required></label>
    <label>GUESTS<select name="guests"><?php for($i=1;$i<=10;$i++):?><option value="<?=$i?>" <?=$i==2?'selected':''?>><?=$i?></option><?php endfor;?></select></label>
    <button class="btn" type="submit">SEARCH ROOMS</button>
  </form>
</section>

<section class="intro">
  <p class="eyebrow">A SIGNATURE STAY</p>
  <h2>Where every detail<br>feels <em>exceptional.</em></h2>
  <p>From beautifully appointed suites to discreet five-star service, LORENCE is created for guests who expect more from every moment.</p>
</section>

<section id="amenities" class="amenities">
  <div class="section-head"><div><p class="eyebrow">WHAT WE OFFER</p><h2>Hotel Amenities</h2></div></div>
  <ul class="amenities-grid">
    <li>Clean and modern facilities</li>
    <li>Fast and reliable Wi-Fi</li>
    <li>24/7 front desk and customer service</li>
    <li>High-quality beds and linens</li>
    <li>Private and well-equipped bathrooms</li>
    <li>Air conditioning</li>
    <li>Smart TV and entertainment</li>
    <li>Swimming pool</li>
    <li>Fitness center</li>
    <li>Restaurant and room service</li>
    <li>Secure parking</li>
    <li>24/7 security and CCTV</li>
    <li>Housekeeping service</li>
    <li>Conference and event rooms</li>
    <li>Airport or shuttle service</li>
    <li>Easy and convenient booking system</li>
    <li>Excellent customer service</li>
    <li>Accessibility for guests with disabilities</li>
    <li>Modern, elegant interior design</li>
  </ul>
</section>

<section id="experience" class="experience">
  <div><p class="eyebrow">THE LORENCE EXPERIENCE</p><h2>More than a room.<br><em>A private escape.</em></h2></div>
  <div class="features">
    <div><b>01</b><h3>Fine Dining</h3><p>Curated menus and intimate dining from morning to late evening.</p></div>
    <div><b>02</b><h3>Private Spa</h3><p>Restorative treatments in serene, beautifully designed spaces.</p></div>
    <div><b>03</b><h3>Infinity Pool</h3><p>A quiet rooftop retreat with uninterrupted city views.</p></div>
    <div><b>04</b><h3>Butler Service</h3><p>Personalized assistance, available whenever you need it.</p></div>
  </div>
</section>

<section id="offers" class="reviews-section" style="background:#0d0d0d"><div class="section-head"><div><p class="eyebrow">LIMITED OFFERS</p><h2>Luxury for less.</h2></div></div><div class="review-grid"><article class="review-card"><div class="stars">10% OFF</div><h3>WELCOME10</h3><p>Save 10% on an eligible stay. Enter <strong>WELCOME10</strong> during booking.</p></article><article class="review-card"><div class="stars">15% OFF</div><h3>LUXURY15</h3><p>Enjoy 15% off with our seasonal luxury offer. Enter <strong>LUXURY15</strong> during booking.</p></article><article class="review-card"><div class="stars">GUEST PORTAL</div><h3>Manage your stay</h3><p>Create an account to see your booking history and payment status.</p><a class="text-link" href="register.php">CREATE ACCOUNT →</a></article></div></section>

<section class="reviews-section">
  <div class="section-head"><div><p class="eyebrow">GUEST VOICES</p><h2>What our guests say</h2></div></div>
  <div class="review-grid">
    <?php if($reviews->num_rows): while($rv=$reviews->fetch_assoc()): ?>
      <article class="review-card"><div class="stars"><?=str_repeat('★',(int)$rv['rating'])?><?=str_repeat('☆',5-(int)$rv['rating'])?></div><p><?=htmlspecialchars($rv['comment'])?></p><strong><?=htmlspecialchars($rv['guest_name'])?></strong></article>
    <?php endwhile; else: ?>
      <article class="review-card"><div class="stars">★★★★★</div><p>Be the first guest to share your LORENCE experience.</p><strong>LORENCE Grand Hotel</strong></article>
    <?php endif; ?>
  </div>
</section>

<footer id="contact"><div><a class="logo" href="#">LORENCE <span>GRAND HOTEL</span></a><p>Luxury crafted for extraordinary moments.</p></div><div><p>Luxury Avenue, Manila, Philippines</p><p>+63 900 123 4567 · reservations@lorence.test</p><p><a href="admin/login.php" class="text-link">ADMIN LOGIN →</a></p></div></footer>
<script src="js/spatial.js" defer></script>
</body></html>
