<?php
require "auth.php";
require "../config.php";
require "../csrf.php";
require "../helpers.php";

$saved = 0; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Your session expired, please try again.';
    } else {
        $caps = $_POST['capacity'] ?? [];
        $upd  = $conn->prepare("UPDATE rooms SET capacity = ? WHERE id = ?");
        if (is_array($caps)) {
            foreach ($caps as $rid => $cap) {
                $rid = (int)$rid; $cap = (int)$cap;
                if ($rid <= 0 || $cap < 1 || $cap > 10) continue;
                $upd->bind_param("ii", $cap, $rid);
                $upd->execute();
                $saved++;
            }
        }
    }
}
$rooms = $conn->query("SELECT id, name, category, price, capacity FROM rooms ORDER BY price DESC")->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Rooms | LORENCE ADMIN</title><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/refresh.css?v=admin3"><script defer src="../js/refresh.js"></script><script defer src="../js/extra.js"></script></head>
<body>
<header class="nav dark admin-nav"><a class="logo" href="../index.php">LORENCE <span>ADMIN</span></a><nav><a href="dashboard.php">Dashboard</a><a href="index.php">Reservations</a><a href="rooms.php" class="active">Rooms</a><a href="reviews.php">Reviews</a><a href="promotions.php">Promotions</a><a href="logout.php">Logout</a></nav><a class="btn btn-small" href="../index.php">VIEW SITE</a></header>
<main class="admin">
  <p class="eyebrow">ADMINISTRATION</p>
  <h1>Rooms</h1>
  <p style="color:#aaa;max-width:620px;line-height:1.7">Set the maximum number of guests for each room. Guests can only book a room for up to this many people, and room search only shows rooms that fit their party.</p>
  <?php if ($saved): ?><div class="notice">Guest capacity saved for <?=$saved?> room<?=$saved > 1 ? 's' : ''?>.</div><?php endif; ?>
  <?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
  <form method="post">
    <?=csrf_field()?>
    <div class="table-wrap"><table>
      <tr><th>Room</th><th>Category</th><th>Rate / night</th><th>Max guests</th></tr>
      <?php foreach ($rooms as $r): ?>
      <tr>
        <td><?=h($r['name'])?></td><td><?=h($r['category'])?></td><td><?=h(peso((float)$r['price']))?></td>
        <td><select name="capacity[<?=(int)$r['id']?>]" aria-label="Maximum guests for <?=h($r['name'])?>"><?php for ($i = 1; $i <= 10; $i++): ?><option value="<?=$i?>" <?=$i === (int)$r['capacity'] ? 'selected' : ''?>><?=$i?></option><?php endfor; ?></select></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <p style="margin-top:22px"><button class="btn" type="submit">SAVE CAPACITY</button></p>
  </form>
</main>
</body></html>
