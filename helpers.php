<?php
// Shared helpers: money, links, booking lookups.
require_once __DIR__ . '/booking_token.php';

function peso(float $n): string { return '₱' . number_format($n, 2); }

function site_url(string $path = ''): string {
    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

// Signed link a guest can open without logging in, e.g. booking_link('receipt.php', 12)
function booking_link(string $page, int $id): string {
    return site_url($page . '?id=' . $id . '&t=' . booking_token($id));
}

function booking_nights(array $b): int {
    return max(1, (int)round((strtotime($b['check_out']) - strtotime($b['check_in'])) / 86400));
}

function booking_total(array $b): float {
    $rate = (float)($b['price'] ?? $b['room_price'] ?? 0);
    $gross = booking_nights($b) * $rate;
    $total = $gross - (float)($b['discount_amount'] ?? 0);
    return max(0.0, $total);
}

function validate_promo(mysqli $conn, string $code): ?array {
    $code = strtoupper(trim($code));
    if ($code === '') return null;
    $s = $conn->prepare("SELECT * FROM promotions WHERE code=? AND active=1 AND CURDATE() BETWEEN start_date AND end_date LIMIT 1");
    $s->bind_param("s", $code);
    $s->execute();
    return $s->get_result()->fetch_assoc() ?: null;
}

function booking_ref(array $b): string {
    return 'LRC-' . str_pad((string)$b['id'], 6, '0', STR_PAD_LEFT);
}

function fetch_booking(mysqli $conn, int $id): ?array {
    $s = $conn->prepare("SELECT b.*, r.name AS room_name, r.category AS room_category, r.price
                         FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.id = ?");
    $s->bind_param("i", $id);
    $s->execute();
    return $s->get_result()->fetch_assoc() ?: null;
}

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }


// ---------------------------------------------------------------
// Room photos. Order of preference:
//   1. a file you drop in images/rooms/<room id>.jpg|jpeg|png|webp  (always works, even offline)
//   2. the address stored in rooms.image (a web URL, or a local path that exists)
//   3. a built-in picture with the room name, so a card is never an empty box
// If the browser fails to load #1/#2 it automatically switches to #3 (onerror).
// ---------------------------------------------------------------
function room_image_src(array $r): string {
    $id = (int)($r['id'] ?? 0);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $rel = "images/rooms/$id.$ext";
        if ($id > 0 && is_file(__DIR__ . '/' . $rel)) return $rel;
    }
    $img = trim((string)($r['image'] ?? ''));
    if ($img === '') return '';
    if (preg_match('#^https?://#i', $img)) return $img;
    $rel = ltrim(str_replace('\\', '/', $img), '/');
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

function room_image_fallback(string $name, string $category = ''): string {
    $n = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $c = htmlspecialchars(strtoupper($category), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800">'
         . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1c1e22"/><stop offset="1" stop-color="#3b3020"/></linearGradient></defs>'
         . '<rect width="1200" height="800" fill="url(#g)"/>'
         . '<rect x="60" y="60" width="1080" height="680" fill="none" stroke="#d6b36a" stroke-opacity=".35" stroke-width="2"/>'
         . '<path d="M420 470h360v70H420zM450 430a30 30 0 0 1 30-30h240a30 30 0 0 1 30 30v40H450z" fill="none" stroke="#d6b36a" stroke-opacity=".5" stroke-width="3"/>'
         . '<text x="600" y="320" text-anchor="middle" font-family="Georgia,serif" font-size="64" fill="#f1e6c8">' . $n . '</text>'
         . '<text x="600" y="600" text-anchor="middle" font-family="Arial,sans-serif" font-size="22" letter-spacing="8" fill="#d6b36a">' . $c . '</text>'
         . '</svg>';
    return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
}

function room_img(array $r, string $alt = ''): string {
    $name = (string)($r['name'] ?? 'Room');
    $fb   = room_image_fallback($name, (string)($r['category'] ?? ''));
    $src  = room_image_src($r) ?: $fb;
    return '<img class="room-photo" src="' . h($src) . '" data-fallback="' . h($fb) . '" alt="' . h($alt !== '' ? $alt : $name)
         . '" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src=this.dataset.fallback">';
}


// ---------------------------------------------------------------
// Payments: methods, room hold window, reference checks
// (defaults live here so your config.php never needs to change;
//  override any of them in config.php with define(...))
// ---------------------------------------------------------------
if (!defined('PAY_HOLD_HOURS')) define('PAY_HOLD_HOURS', 24);   // unpaid reservations release the room after this many hours (0 = never)

function payment_methods(): array {
    $qr = function (string $key): string {
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            $rel = "images/payment/$key-qr.$ext";
            if (is_file(__DIR__ . '/' . $rel)) return $rel;
        }
        return '';
    };
    $m = [];
    $m['gcash'] = [
        'label' => 'GCash', 'tag' => 'E-wallet',
        'number' => PAY_GCASH_NUMBER, 'name' => PAY_GCASH_NAME, 'qr' => $qr('gcash'),
        'link' => 'https://www.gcash.com/', 'link_text' => 'Open GCash',
        'hint' => 'The Ref No. on your GCash receipt (usually 13 digits)',
        'steps' => ['Open GCash and choose Scan QR', 'Scan the hotel QR code shown below (or save it and upload it in GCash)', 'Verify the recipient in GCash and send the exact booking amount', 'Copy the Ref No. from your GCash receipt'],
    ];
    if (defined('PAY_MAYA_NUMBER') && PAY_MAYA_NUMBER !== '') {
        $m['maya'] = [
            'label' => 'Maya', 'tag' => 'E-wallet',
            'number' => PAY_MAYA_NUMBER, 'name' => defined('PAY_MAYA_NAME') ? PAY_MAYA_NAME : PAY_GCASH_NAME, 'qr' => $qr('maya'),
            'link' => 'https://www.maya.ph/', 'link_text' => 'Open Maya',
            'hint' => 'The Reference ID on your Maya receipt',
            'steps' => ['Open Maya and tap Send Money', 'Send the exact amount to the number shown', 'Copy the Reference ID from your receipt'],
        ];
    }
    if (PAY_BANK_ACCOUNT_NO !== '0012-3456-7890' && PAY_BANK_ACCOUNT_NO !== '') $m['bank'] = [
        'label' => 'Bank Transfer - ' . PAY_BANK_NAME, 'tag' => 'Bank',
        'number' => PAY_BANK_ACCOUNT_NO, 'name' => PAY_BANK_ACCOUNT_NAME, 'bank' => PAY_BANK_NAME, 'qr' => $qr('bank'),
        'link' => stripos(PAY_BANK_NAME, 'bdo') !== false ? 'https://online.bdo.com.ph/' : '', 'link_text' => 'Open ' . PAY_BANK_NAME . ' Online',
        'hint' => 'The transaction / reference number from your bank confirmation',
        'steps' => ['Transfer the exact amount to the account shown', 'Keep the confirmation screen or email', 'Copy the transaction reference number'],
    ];
    return $m;
}

function normalize_payment_reference(string $ref): string {
    return strtoupper(preg_replace('/[\s\-_]+/', '', trim($ref)));
}

// Releases rooms held by reservations that were never paid. Safe to call on every request.
function expire_unpaid_bookings(mysqli $conn): void {
    $h = (int)PAY_HOLD_HOURS;
    if ($h <= 0) return;
    try {
        $s = $conn->prepare("UPDATE bookings SET status='Cancelled'
                              WHERE status='Pending' AND payment_status='Unpaid'
                                AND COALESCE(hold_until, created_at + INTERVAL ? HOUR) < NOW()");
        $s->bind_param("i", $h);
        $s->execute();
    } catch (Throwable $e) { error_log('Hold expiry failed: ' . $e->getMessage()); }
}

// Seconds left to pay, or null when holds are switched off.
function booking_hold_seconds_left(mysqli $conn, int $id): ?int {
    $h = (int)PAY_HOLD_HOURS;
    if ($h <= 0) return null;
    try {
        $s = $conn->prepare("SELECT TIMESTAMPDIFF(SECOND, NOW(), COALESCE(hold_until, created_at + INTERVAL ? HOUR)) AS s FROM bookings WHERE id=?");
        $s->bind_param("ii", $h, $id);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        return $row ? max(0, (int)$row['s']) : null;
    } catch (Throwable $e) { return null; }
}

function valid_stay($a,$b): bool { foreach([$a,$b] as $d){ if(!is_string($d)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)) return false; $x=explode('-',$d); if(!checkdate((int)$x[1],(int)$x[2],(int)$x[0])) return false; } return $a>=date('Y-m-d') && $b>$a; }
