<?php
require __DIR__ . '/../session_init.php';
require "../config.php";

if (!empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php"); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, password_hash FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $username;
        $_SESSION['last_activity'] = time();
        header("Location: dashboard.php"); exit;
    } else {
        $error = "Incorrect username or password.";
    }
}
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Admin Login | LORENCE</title><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/refresh.css?v=admin3"><script defer src="../js/refresh.js"></script><script defer src="../js/extra.js"></script></head>
<body>
<header class="nav dark admin-nav"><a class="logo" href="../index.php">LORENCE <span>ADMIN</span></a></header>
<main class="login-page">
  <?php if (!empty($_GET['timeout'])): ?><div class="error" style="max-width:420px;margin:0 auto 15px">You were signed out due to inactivity.</div><?php endif; ?>
  <form class="login-form" method="post">
    <p class="eyebrow">ADMINISTRATION</p>
    <h1>Sign In</h1>
    <?php if ($error): ?><div class="error"><?=htmlspecialchars($error)?></div><?php endif; ?>
    <label>USERNAME<input name="username" required autofocus></label>
    <label>PASSWORD<input type="password" name="password" required></label>
    <button class="btn full" type="submit">SIGN IN</button>
  </form>
</main>
<script src="../js/spatial.js" defer></script></body></html>
