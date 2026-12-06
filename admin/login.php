<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
admin_session_start();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $phone = preg_replace('/\D/', '', $login);
    if (strlen($phone) > 10) $phone = substr($phone, -10);
    $u = one("SELECT * FROM users WHERE (phone=? OR (email<>'' AND email=?)) AND role IN ('owner','admin','designer','supervisor') AND active=1", [$phone, $login]);
    usleep(300000);
    if ($u && $u['password_hash'] && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        redirect('index.php');
    }
    $err = 'Wrong mobile/email or password';
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login · Interior Expert admin</title><link rel="stylesheet" href="assets/style.css?v=3"></head>
<body><div class="login"><div class="logo"><b style="font-size:20px">Interior <span style="color:#d9b36c">Expert</span></b><div style="font-size:10px;letter-spacing:2px;color:#a9a294">DESIGN · BUILD · DELIVER</div></div>
<h2>Admin login</h2>
<?php if ($err) echo '<div class="flash err">' . h($err) . '</div>'; ?>
<form method="post"><label>Mobile number or email</label><input name="login" required autofocus value="<?= h($_POST['login'] ?? '') ?>" style="margin-bottom:12px">
<label>Password</label><input type="password" name="password" required style="margin-bottom:16px"><button class="btn" style="width:100%">Login</button></form></div></body></html>
