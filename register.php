<?php
require 'session_init.php'; require 'config.php'; require 'csrf.php'; require 'helpers.php';
if(!empty($_SESSION['user_id'])){ header('Location: account.php'); exit; }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 if(!csrf_verify()) $error='Your session expired. Please try again.';
 else {
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $phone=trim($_POST['phone']??''); $password=$_POST['password']??''; $confirm=$_POST['confirm_password']??'';
  if(strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8 || $password!==$confirm) $error='Use a valid name/email, an 8+ character password, and matching passwords.';
  else {
   try { $hash=password_hash($password,PASSWORD_DEFAULT); $q=$conn->prepare('INSERT INTO users(name,email,password_hash,phone) VALUES(?,?,?,?)'); $q->bind_param('ssss',$name,$email,$hash,$phone); $q->execute(); session_regenerate_id(true); $_SESSION['user_id']=$conn->insert_id; $_SESSION['user_name']=$name; header('Location: account.php'); exit; }
   catch(mysqli_sql_exception $e){ $error=$e->getCode()===1062?'That email is already registered.':'Unable to create the account.'; }
  }
 }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create Account | LORENCE</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/refresh.css?v=dark2"><script defer src="js/refresh.js"></script><script defer src="js/extra.js"></script></head><body><header class="nav dark"><a class="logo" href="index.php">LORENCE <span>GRAND HOTEL</span></a><nav><a href="index.php">Home</a><a href="rooms.php">Rooms</a><a href="login.php">Login</a></nav></header><main class="login-page"><form class="login-form" method="post"><p class="eyebrow">GUEST PORTAL</p><h1>Create your account.</h1><?php if($error):?><div class="error"><?=h($error)?></div><?php endif;?><?=csrf_field()?><label>FULL NAME<input name="name" required value="<?=h($_POST['name']??'')?>"></label><label>EMAIL<input type="email" name="email" required value="<?=h($_POST['email']??'')?>"></label><label>PHONE<input name="phone" value="<?=h($_POST['phone']??'')?>"></label><label>PASSWORD<input type="password" name="password" minlength="8" required></label><label>CONFIRM PASSWORD<input type="password" name="confirm_password" minlength="8" required></label><button class="btn full" type="submit">CREATE ACCOUNT</button></form></main></body></html>