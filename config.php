<?php
// Throw exceptions on DB errors instead of silently returning false
date_default_timezone_set('Asia/Manila');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "lorence_hotel";

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    // Log the real error for developers, but never show connection
    // details (host/user/db) to site visitors.
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    die("We're unable to connect to the database right now. Please try again shortly.");
}

// Make sure the newest tables/columns exist (users, promotions, reviews, ...)
require_once __DIR__ . '/schema_upgrade.php';
lorence_schema_upgrade($conn);

// Used by booking_token.php to sign per-booking access tokens so a guest
// can only view their own booking's payment/confirmation page, not any
// ID by guessing. Generated once -- keep this fixed. If you ever change
// it, every link already sent to a guest (payment/confirmation URLs)
// will stop working, since the token depends on this exact value.
define('BOOKING_TOKEN_SECRET', '604bbbe8c5328b6b3561fd795608a24657a0edbbfb3c13ec88a028c4d2f9628c');

// ---------------------------------------------------------------
// Site + hotel details (used in emails, receipts and payment links)
// ---------------------------------------------------------------
// SITE_URL must be the public address of this site, no trailing slash.
// Examples: 'http://localhost/lorence'  or  'https://www.yourhotel.com'
// Auto-detected from the folder the site is running in (works for /lorence, /lorence_hotel, etc.).
// Set a fixed address here instead when you go live, e.g. 'https://www.yourhotel.com'
$__scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$__root   = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$__here   = str_replace('\\', '/', __DIR__);
$__base   = ($__root !== '' && stripos($__here, $__root) === 0) ? substr($__here, strlen($__root)) : '/lorence_hotel';
define('SITE_URL', $__scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $__base);
define('HOTEL_NAME',    'LORENCE Grand Hotel');
define('HOTEL_ADDRESS', 'Luxury Avenue, Manila, Philippines');
define('HOTEL_PHONE',   '+63 900 123 4567');
define('HOTEL_EMAIL',   'reservations@lorence.test'); // also receives "new payment" alerts

// ---------------------------------------------------------------
// Email
//   MAIL_DRIVER 'log'  -> nothing is sent; each email is saved as an .html
//                         file in /storage/mail (perfect for local testing)
//   MAIL_DRIVER 'smtp' -> real delivery through your SMTP account
//   MAIL_DRIVER 'mail' -> PHP's built-in mail() (needs a configured server)
// Gmail example: host smtp.gmail.com, port 587, secure 'tls',
//   user = your Gmail address, pass = a Google "App password".
// ---------------------------------------------------------------
define('MAIL_DRIVER',    'log');
define('MAIL_HOST',      'smtp.gmail.com');
define('MAIL_PORT',      587);
define('MAIL_SECURE',    'tls');            // 'tls' (port 587), 'ssl' (port 465) or ''
define('MAIL_USER',      '');
define('MAIL_PASS',      '');
define('MAIL_FROM',      'reservations@lorence.test'); // use an address your SMTP account may send as
define('MAIL_FROM_NAME', 'LORENCE Grand Hotel');

// ---------------------------------------------------------------
// Manual payment details shown to guests on payment.php.
// CHANGE THESE to your real GCash number and bank account.
// ---------------------------------------------------------------
// Replace this demo value with your hotel's real GCash-registered mobile number.
define('PAY_GCASH_NUMBER', '0917-000-0000');
define('PAY_GCASH_NAME',   'LORENCE Grand Hotel');
define('PAY_BANK_NAME',    'BDO');
define('PAY_BANK_ACCOUNT_NAME', 'LORENCE Grand Hotel Corp');
define('PAY_BANK_ACCOUNT_NO',   '0012-3456-7890');

// ---------------------------------------------------------------
// Online payment (PayMongo: GCash, Maya, GrabPay, cards)
// Leave PAYMONGO_SECRET_KEY empty to keep the manual GCash/bank flow only.
// Use sk_test_... while testing, sk_live_... when you go live.
// ---------------------------------------------------------------
define('PAYMONGO_SECRET_KEY',     '');
define('PAYMONGO_WEBHOOK_SECRET', '');     // whsk_... from the PayMongo dashboard
?>
