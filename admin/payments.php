<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
if (!is_owner($me)) { flash('Owner only', 'err'); redirect('index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $mid = (int)$_POST['mid'];
    if (($_POST['act'] ?? '') === 'confirm') {
        q("UPDATE payment_milestones SET status='paid', paid_at=NOW(), method=COALESCE(NULLIF(?,''),method,'UPI') WHERE id=?", [$_POST['method'] ?? '', $mid]);
        $m = one('SELECT project_id FROM payment_milestones WHERE id=?', [$mid]);
        q("UPDATE payment_milestones SET status='due' WHERE project_id=? AND status='upcoming' ORDER BY sort, id LIMIT 1", [$m['project_id']]);
        flash('Payment marked received');
    }
    if (($_POST['act'] ?? '') === 'due') { q("UPDATE payment_milestones SET status='due' WHERE id=?", [$mid]); flash('Marked due — customer sees Pay button'); }
    redirect('payments.php?' . http_build_query(['f' => $_GET['f'] ?? '']));
}
$f = (string)($_GET['f'] ?? 'due');
$where = ['due' => "pm.status='due'", 'upcoming' => "pm.status='upcoming'", 'paid' => "pm.status='paid'", 'claimed' => "pm.status<>'paid' AND pm.reference IS NOT NULL AND pm.reference<>''"][$f] ?? "pm.status='due'";
$rows = all("SELECT pm.*, p.code, p.title, u.name cname, u.phone FROM payment_milestones pm JOIN projects p ON p.id=pm.project_id LEFT JOIN users u ON u.id=p.customer_id WHERE $where ORDER BY pm.status='paid', COALESCE(pm.paid_at, pm.due_date) DESC");
$ms = date('Y-m-01');
page_start('Payments', 'payments', 'Customer milestone payments');
echo '<div class="cards"><div class="card stat"><small>Collected this month</small><b>' . inr_short(val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE status='paid' AND paid_at>=?", [$ms])) . '</b></div>
<div class="card stat"><small>Due now</small><b>' . inr_short(val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE status='due'")) . '</b></div>
<div class="card stat"><small>Total receivable</small><b>' . inr_short(val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE status<>'paid'")) . '</b></div>
<div class="card stat"><small>Vendor dues</small><b>' . inr_short(val("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE status='due'")) . '</b></div></div>';
echo '<div class="tabs">';
foreach (['due' => 'Due', 'claimed' => 'Customer says paid', 'upcoming' => 'Upcoming', 'paid' => 'Received'] as $k => $v) echo '<a class="' . ($f === $k ? 'on' : '') . '" href="payments.php?f=' . $k . '">' . $v . '</a>';
echo '</div><div class="tablewrap"><table><tr><th>Project</th><th>Customer</th><th>Milestone</th><th>Amount</th><th>Due / paid</th><th>Status</th><th>UTR / ref</th><th></th></tr>';
$F = csrf_field();
foreach ($rows as $r) {
    $wa = $r['phone'] ? 'https://wa.me/91' . $r['phone'] . '?text=' . rawurlencode('Namaste ' . $r['cname'] . ', gentle reminder: ' . $r['name'] . ' payment of ' . inr($r['amount']) . ' for your interior project is due.' . (setting('upi_id') ? ' UPI: ' . setting('upi_id') : '') . ' — ' . setting('company_name')) : '';
    echo '<tr><td><a href="project.php?id=' . $r['project_id'] . '&tab=payments">' . h($r['code']) . '</a></td><td>' . h($r['cname']) . '</td><td>' . h($r['name']) . '<div class="muted">' . h($r['note']) . '</div></td><td><b>' . inr($r['amount']) . '</b></td><td>' . h(d($r['paid_at'] ?: $r['due_date'])) . '</td><td>' . pill($r['status']) . '</td><td>' . h($r['reference']) . '</td><td class="nowrap">';
    if ($r['status'] !== 'paid') echo '<form method="post" class="inline">' . $F . '<input type="hidden" name="act" value="confirm"><input type="hidden" name="mid" value="' . $r['id'] . '"><button class="btn sm green">Mark received</button></form> ';
    if ($r['status'] === 'upcoming') echo '<form method="post" class="inline">' . $F . '<input type="hidden" name="act" value="due"><input type="hidden" name="mid" value="' . $r['id'] . '"><button class="btn sm light">Make due</button></form> ';
    if ($wa && $r['status'] !== 'paid') echo '<a class="btn sm light" target="_blank" href="' . h($wa) . '">WhatsApp reminder</a>';
    echo '</td></tr>';
}
if (!$rows) echo '<tr><td colspan="8" class="muted">Nothing here</td></tr>';
echo '</table></div>';
page_end();
