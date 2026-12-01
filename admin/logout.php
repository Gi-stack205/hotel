<?php
require __DIR__ . '/../session_init.php';
$_SESSION = [];
session_destroy();
header("Location: login.php");
exit;
