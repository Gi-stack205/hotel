<?php
require 'session_init.php'; require 'config.php'; require 'csrf.php'; require 'helpers.php';
if(!empty($_SESSION['user_id'])){ header('Location: account.php'); exit; }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
  if(!csrf_verify()) $error='Your session expired. Please try again.';
  else {
    $email=trim($_POST['email']??''); $password=$_POST['password']??'';
    $q=$conn->prepare('SELECT id,name,password_hash FROM users WHERE email=? LIMIT 1'); $q->bind_param('s',$email); $q->execute(); $u=$q->get_result()->fetch_assoc();
    if($u && password_verify($password,$u['password_hash'])) { session_regenerate_id(true); $_SESSION['user_id']=$u['id']; $_SESSION['user_name']=$u['name']; header('Location: account.php'); exit; }
    $error='Incorrect email or password.';
  }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | LORENCE</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head><body><header class="nav dark"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a><a href="register.php">Create Account</a></nav></header><main class="login-page"><form class="login-form" method="post"><p class="eyebrow">GUEST PORTAL</p><h1>Welcome back.</h1><?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?><?=csrf_field()?><label>EMAIL<input type="email" name="email" required autofocus></label><label>PASSWORD<input type="password" name="password" required></label><button class="btn full" type="submit">SIGN IN</button><p style="text-align:center;color:#999;font-size:12px">No account? <a class="text-link" href="register.php">Create one</a></p></form></main></body></html>