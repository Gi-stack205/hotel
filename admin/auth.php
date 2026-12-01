<?php
require __DIR__ . '/../session_init.php';

if (empty($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Idle timeout: force re-login after 30 minutes of inactivity.
$timeout = 1800;
if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php?timeout=1");
    exit;
}
$_SESSION['last_activity'] = time();
