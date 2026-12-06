<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();

$ms = date('Y-m-01');
$leads = (int)val('SELECT COUNT(*) FROM leads WHERE created_at>=?', [$ms]);
$fromApp = (int)val("SELECT COUNT(*) FROM leads WHERE created_at>=? AND source='app'", [$ms]);
$visits = (int)val('SELECT COUNT(*) FROM site_visits WHERE visit_date>=?', [$ms]);
$visitsWeek = (int)val('SELECT COUNT(*) FROM site_visits WHERE visit_date BETWEEN ? AND ?', [date('Y-m-d', strtotime('monday this week')), date('Y-m-d', strtotime('sunday this week'))]);
$running = (int)val("SELECT COUNT(*) FROM projects WHERE status IN ('design','running','snag')");
$collected = (float)val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE status='paid' AND paid_at>=?", [$ms]);
$receivable = (float)val("SELECT COALESCE(SUM(pm.amount),0) FROM payment_milestones pm JOIN projects p ON p.id=pm.project_id WHERE pm.status<>'paid' AND p.status<>'completed'");
$customers = (int)val("SELECT COUNT(DISTINCT customer_id) FROM projects WHERE status<>'completed'");

page_start('Dashboard — ' . date('F Y'), 'dashboard', h(setting('company_name')) . ' · all projects', '<a class="btn" href="crud.php?e=leads&new=1">+ Lead</a> <a class="btn dark" href="quotation_edit.php">📐 Measurement se quotation</a>');
?>
<div class="cards">
  <div class="card stat"><small>📞 Leads (<?= date('M') ?>)</small><b><?= $leads ?></b><span class="muted"><?= $fromApp ?> from app</span></div>
  <div class="card stat"><small>📐 Site visits</small><b><?= $visits ?></b><span class="muted"><?= $visitsWeek ?> this week</span></div>
  <div class="card stat"><small>📁 Running projects</small><b><?= $running ?></b><span class="muted"><?= $customers ?> customers</span></div>
  <?php if (is_owner($me)): ?>
  <div class="card stat"><small>💰 Collected (<?= date('M') ?>)</small><b><?= inr_short($collected) ?></b><span class="muted">Target <?= h(inr_short((float)setting('monthly_target', '2500000'))) ?></span></div>
  <div class="card stat"><small>⏳ Receivable</small><b><?= inr_short($receivable) ?></b><span class="muted">all running projects</span></div>
  <?php endif; ?>
</div>
<div class="grid2">
<div>
  <div class="card" style="padding:0"><div style="padding:14px 16px 4px;display:flex;justify-content:space-between"><h2>Projects</h2><a href="projects.php">All projects →</a></div>
  <div class="tablewrap" style="border:0;border-radius:0 0 12px 12px"><table><tr><th>Project</th><th>Customer</th><th>Type</th><?php if (is_owner($me)) echo '<th>Value</th><th>Received</th>'; ?><th>Stage</th><th>Supervisor</th><th>Handover</th></tr>
  <?php
  foreach (all("SELECT p.*, c.name cname, s.name sname, (SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE project_id=p.id AND status='paid') received,
      (SELECT MIN(due_date) FROM project_stages WHERE project_id=p.id AND status<>'done' AND due_date<CURDATE()) late
      FROM projects p LEFT JOIN users c ON c.id=p.customer_id LEFT JOIN users s ON s.id=p.supervisor_id WHERE p.status<>'completed' ORDER BY p.id DESC LIMIT 10") as $p) {
      $late = $p['late'] ? (int)floor((time() - strtotime($p['late'])) / 86400) : 0;
      echo '<tr><td><a href="project.php?id=' . $p['id'] . '">' . h($p['code']) . '</a></td><td>' . h($p['cname'] ?: $p['title']) . '</td><td>' . h($p['home_type']) . '</td>';
      if (is_owner($me)) echo '<td>' . inr($p['contract_value']) . '</td><td>' . inr($p['received']) . '</td>';
      echo '<td>' . ($late > 0 ? '<span class="pill late">Delayed ' . $late . ' d</span>' : h($p['stage'] ?: ucfirst($p['status']))) . '</td><td>' . h($p['sname']) . '</td><td>' . h(d($p['handover_date'], 'd M')) . '</td></tr>';
  }
  ?></table></div></div>

  <div class="card" style="margin-top:16px"><h2>Needs attention</h2>
  <?php
  $att = 0;
  foreach (all("SELECT m.*, p.title FROM material_requests m LEFT JOIN projects p ON p.id=m.project_id WHERE m.status='pending' ORDER BY m.id DESC LIMIT 8") as $m) { $att++;
      echo '<div style="padding:6px 0;border-bottom:1px dashed #e6dfd3">📦 Material request — <b>' . h($m['item']) . '</b> ' . h(rtrim(rtrim($m['qty'], '0'), '.') . ' ' . $m['unit']) . ' · ' . h($m['title']) . ($m['amount'] ? ' · ' . inr($m['amount']) : '') . ' <a href="materials.php">Review →</a></div>'; }
  foreach (all("SELECT pm.*, p.title FROM payment_milestones pm JOIN projects p ON p.id=pm.project_id WHERE pm.status<>'paid' AND pm.reference IS NOT NULL AND pm.reference<>''") as $m) { $att++;
      echo '<div style="padding:6px 0;border-bottom:1px dashed #e6dfd3">💳 Customer says paid — <b>' . h($m['name']) . '</b> ' . inr($m['amount']) . ' · UTR ' . h($m['reference']) . ' · ' . h($m['title']) . ' <a href="payments.php">Confirm →</a></div>'; }
  foreach (all("SELECT * FROM service_requests WHERE status='open' ORDER BY id DESC LIMIT 5") as $s) { $att++;
      echo '<div style="padding:6px 0;border-bottom:1px dashed #e6dfd3">🛠 Service request — <b>' . h($s['issue']) . '</b> <a href="crud.php?e=service&edit=' . $s['id'] . '">Open →</a></div>'; }
  foreach (all("SELECT v.*, l.name FROM site_visits v LEFT JOIN leads l ON l.id=v.lead_id WHERE v.status='scheduled' AND v.assigned_to IS NULL") as $v) { $att++;
      echo '<div style="padding:6px 0;border-bottom:1px dashed #e6dfd3">📐 Site visit not assigned — <b>' . h($v['name']) . '</b> ' . h(d($v['visit_date'], 'd M')) . ' ' . h($v['visit_time']) . ' <a href="crud.php?e=visits&edit=' . $v['id'] . '">Assign →</a></div>'; }
  if (!$att) echo '<div class="muted">All clear 🎉</div>';
  ?></div>
</div>
<div>
  <div class="card"><h2>Lead funnel</h2><div class="funnel">
  <?php
  $f = [];
  foreach (all('SELECT status, COUNT(*) n FROM leads GROUP BY status') as $r) $f[$r['status']] = (int)$r['n'];
  $tot = array_sum($f);
  $rows = ['Enquiries' => $tot, 'Site visit fixed / done' => ($f['visit_fixed'] ?? 0) + ($f['quote_sent'] ?? 0) + ($f['won'] ?? 0), 'Quotation sent' => ($f['quote_sent'] ?? 0) + ($f['won'] ?? 0), 'Booked' => $f['won'] ?? 0];
  foreach ($rows as $k => $v) echo '<div><span>' . h($k) . '</span><b>' . $v . '</b></div>';
  ?></div></div>
  <div class="card" style="margin-top:16px"><h2>Lead source</h2><div class="funnel">
  <?php foreach (all('SELECT source, COUNT(*) n FROM leads GROUP BY source ORDER BY n DESC') as $r) echo '<div><span>' . h(ucfirst($r['source'] === 'app' ? 'App estimator' : $r['source'])) . '</span><b>' . $r['n'] . '</b></div>'; ?>
  </div></div>
  <div class="card" style="margin-top:16px"><h2>Today’s site visits</h2>
  <?php
  $tv = all("SELECT v.*, l.name, u.name uname FROM site_visits v LEFT JOIN leads l ON l.id=v.lead_id LEFT JOIN users u ON u.id=v.assigned_to WHERE v.visit_date=CURDATE() ORDER BY v.visit_time");
  foreach ($tv as $v) echo '<div style="padding:5px 0">' . h($v['visit_time']) . ' · <b>' . h($v['name']) . '</b> · ' . h($v['address']) . ' <span class="muted">(' . h($v['uname'] ?: 'unassigned') . ')</span></div>';
  if (!$tv) echo '<div class="muted">No visits today</div>';
  ?></div>
</div>
</div>
<?php page_end();
