<?php
require "auth.php";
require "../config.php";
require "../csrf.php";
require "../payments.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    header("Location: index.php"); exit;
}

$id = (int)($_POST['id'] ?? 0);
$b  = fetch_booking($conn, $id);
// Same rule as before: only bookings awaiting verification can be marked paid.
// mark_booking_paid() also emails the guest their receipt.
if ($b && $b['payment_status'] === 'BOOKED') {
    if (($_POST['action'] ?? '') === 'reject') {
        // Wrong / unverifiable reference: send the guest back to the payment page to try again.
        $note = trim((string)($_POST['reason'] ?? ''));
        $note = $note === '' ? 'We could not match that reference to a payment. Please check it and try again.' : mb_substr($note, 0, 250);
        $hold = max(1, (int)PAY_HOLD_HOURS);
        $r = $conn->prepare("UPDATE bookings SET payment_status='Unpaid', payment_method=NULL, payment_reference=NULL, payment_note=?, hold_until=NOW() + INTERVAL ? HOUR WHERE id=? AND payment_status='BOOKED'");
        $r->bind_param("sii", $note, $hold, $id);
        $r->execute();
    } else {
        mark_booking_paid($conn, $id);
    }
}

header("Location: index.php"); exit;
