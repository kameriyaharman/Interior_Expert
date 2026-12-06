<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!is_owner($me)) { flash('Only owner can approve', 'err'); redirect('materials.php'); }
    $mid = (int)$_POST['mid']; $st = (string)$_POST['status'];
    if (in_array($st, ['approved', 'rejected', 'delivered', 'pending'], true)) {
        $m = one('SELECT * FROM material_requests WHERE id=?', [$mid]);
        $amount = $_POST['amount'] !== '' ? (float)$_POST['amount'] : $m['amount'];
        q('UPDATE material_requests SET status=?, amount=?, vendor_id=? WHERE id=?', [$st, $amount, (int)$_POST['vendor_id'] ?: null, $mid]);
        if ($st === 'approved' && $m['status'] === 'pending' && $amount) insert('expenses', ['project_id' => $m['project_id'], 'category' => 'material', 'vendor_id' => (int)$_POST['vendor_id'] ?: $m['vendor_id'], 'amount' => $amount, 'status' => 'due', 'note' => $m['item'], 'expense_date' => date('Y-m-d')]);
        flash('Material request ' . $st);
    }
    redirect('materials.php?status=' . urlencode($_GET['status'] ?? 'pending'));
}
$st = (string)($_GET['status'] ?? 'pending');
$vend = ['' => '—']; foreach (all('SELECT id, name FROM vendors ORDER BY name') as $v) $vend[$v['id']] = $v['name'];
$rows = all('SELECT m.*, p.code, p.title, u.name uname FROM material_requests m LEFT JOIN projects p ON p.id=m.project_id LEFT JOIN users u ON u.id=m.requested_by WHERE (?="" OR m.status=?) ORDER BY m.id DESC LIMIT 300', [$st, $st]);
page_start('Material requests', 'materials', 'From site supervisors (team app). Approving adds the amount to vendor dues.');
echo '<div class="tabs">';
foreach (['pending' => 'Pending', 'approved' => 'Approved', 'delivered' => 'Delivered', 'rejected' => 'Rejected', '' => 'All'] as $k => $v) echo '<a class="' . ($st === $k ? 'on' : '') . '" href="materials.php?status=' . $k . '">' . $v . '</a>';
echo '</div><div class="tablewrap"><table><tr><th>Project</th><th>Item</th><th>Qty</th><th>Needed by</th><th>Requested by</th><th>Vendor</th><th>Amount ₹</th><th>Status</th></tr>';
$F = csrf_field();
foreach ($rows as $m) {
    echo '<tr><form method="post">' . $F . '<input type="hidden" name="mid" value="' . $m['id'] . '"><td><a href="project.php?id=' . $m['project_id'] . '&tab=materials">' . h($m['code']) . '</a><div class="muted">' . h($m['title']) . '</div></td><td>' . h($m['item']) . '</td><td>' . h((float)$m['qty'] . ' ' . $m['unit']) . '</td><td>' . h(d($m['needed_by'], 'd M')) . '</td><td>' . h($m['uname']) . '</td>
    <td><select name="vendor_id">' . options($vend, $m['vendor_id']) . '</select></td><td><input type="number" step="any" name="amount" value="' . h($m['amount']) . '" style="width:110px"></td>
    <td class="nowrap">' . (is_owner($me) ? '<select name="status" style="width:auto">' . options(['pending' => 'Pending', 'approved' => 'Approve', 'rejected' => 'Reject', 'delivered' => 'Delivered'], $m['status']) . '</select> <button class="btn sm">Save</button>' : pill($m['status'])) . '</td></form></tr>';
}
if (!$rows) echo '<tr><td colspan="8" class="muted">Nothing here</td></tr>';
echo '</table></div>';
page_end();
