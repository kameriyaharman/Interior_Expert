<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
if (!is_owner($me)) { flash('Owner only', 'err'); redirect('index.php'); }
$from = (string)($_GET['from'] ?? date('Y-m-01'));
$to = (string)($_GET['to'] ?? date('Y-m-d'));
$toEnd = $to . ' 23:59:59';
$in = (float)val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE status='paid' AND paid_at BETWEEN ? AND ?", [$from, $toEnd]);
$exp = all("SELECT category, SUM(amount) amt FROM expenses WHERE status='paid' AND expense_date BETWEEN ? AND ? GROUP BY category", [$from, $to]);
$wages = (float)val('SELECT COALESCE(SUM(wage),0) FROM attendance WHERE work_date BETWEEN ? AND ?', [$from, $to]);
$out = array_sum(array_map(fn($r) => (float)$r['amt'], $exp)) + $wages;

page_start('Reports', 'reports', 'Money in / out, lead sources and project profit');
echo '<form class="toolbar" method="get"><label style="margin:0">From</label><input type="date" name="from" value="' . h($from) . '"><label style="margin:0">To</label><input type="date" name="to" value="' . h($to) . '"><button class="btn sm">Show</button>
<button class="btn sm light noprint" type="button" onclick="print()">Print</button></form>';
echo '<div class="cards"><div class="card stat"><small>Money in</small><b>' . inr($in) . '</b></div><div class="card stat"><small>Money out</small><b>' . inr($out) . '</b></div><div class="card stat"><small>Net</small><b style="color:' . ($in - $out >= 0 ? 'var(--green)' : 'var(--red)') . '">' . inr($in - $out) . '</b></div>
<div class="card stat"><small>New leads</small><b>' . (int)val('SELECT COUNT(*) FROM leads WHERE created_at BETWEEN ? AND ?', [$from, $toEnd]) . '</b></div><div class="card stat"><small>Projects booked</small><b>' . (int)val('SELECT COUNT(*) FROM projects WHERE created_at BETWEEN ? AND ?', [$from, $toEnd]) . '</b></div></div>';
echo '<div class="grid2e"><div class="card"><h2>Money out by category</h2><div class="funnel">';
foreach ($exp as $r) echo '<div><span>' . h(ucfirst($r['category'])) . '</span><b>' . inr($r['amt']) . '</b></div>';
echo '<div><span>Worker wages (attendance)</span><b>' . inr($wages) . '</b></div></div></div>';
echo '<div class="card"><h2>Leads by source</h2><table><tr><th>Source</th><th>Leads</th><th>Won</th><th>Conversion</th></tr>';
foreach (all("SELECT source, COUNT(*) n, SUM(status='won') w FROM leads WHERE created_at BETWEEN ? AND ? GROUP BY source ORDER BY n DESC", [$from, $toEnd]) as $r)
    echo '<tr><td>' . h(ucfirst($r['source'])) . '</td><td>' . $r['n'] . '</td><td>' . (int)$r['w'] . '</td><td>' . ($r['n'] ? round($r['w'] / $r['n'] * 100) : 0) . '%</td></tr>';
echo '</table></div></div>';
echo '<div class="card" style="margin-top:16px"><h2>Profit per project</h2><div class="tablewrap" style="border:0"><table><tr><th>Project</th><th>Status</th><th>Value (excl. GST)</th><th>Received</th><th>Cost so far</th><th>Profit so far</th><th>Margin</th></tr>';
foreach (all("SELECT id, code, title, status FROM projects ORDER BY id DESC") as $p) {
    $x = project_pnl((int)$p['id']);
    echo '<tr><td><a href="project.php?id=' . $p['id'] . '&tab=pnl">' . h($p['code']) . '</a> ' . h($p['title']) . '</td><td>' . pill($p['status']) . '</td><td>' . inr($x['contract_ex_gst']) . '</td><td>' . inr($x['received']) . '</td><td>' . inr($x['total_cost']) . '</td><td>' . inr($x['profit']) . '</td><td>' . $x['margin'] . '%</td></tr>';
}
echo '</table></div></div>';
page_end();
