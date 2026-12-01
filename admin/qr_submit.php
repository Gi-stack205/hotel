<?php
// Only invoked by the authenticated, CSRF-verified operations handler.
if (!isset($conn) || !csrf_verify()) { http_response_code(403); exit; }
$raw=trim((string)($_POST['code']??''));
if (!preg_match('/^([1-9][0-9]{0,9})\.([a-f0-9]{64})$/D',$raw,$m) || !hash_equals(hash_hmac('sha256','checkin:'.$m[1],BOOKING_TOKEN_SECRET),$m[2])) { $_SESSION['ops_notice']='Invalid check-in pass.'; header('Location: operations.php'); exit; }
$_POST['id']=$m[1]; $_POST['action']='Checked in'; $qrReception=true;
require 'reservation_status.php';
