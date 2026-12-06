<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $new = (string)($_POST['new'] ?? '');
    if (!password_verify((string)($_POST['old'] ?? ''), (string)$me['password_hash'])) flash('Current password is wrong', 'err');
    elseif (strlen($new) < 8) flash('New password must be at least 8 characters', 'err');
    else { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]); flash('Password changed'); }
    redirect('password.php');
}
page_start('Change password');
echo '<form method="post" class="card" style="max-width:420px">' . csrf_field() . '<label>Current password</label><input type="password" name="old" required style="margin-bottom:10px"><label>New password (min 8)</label><input type="password" name="new" required minlength="8" style="margin-bottom:14px"><button class="btn">Change password</button></form>';
page_end();
