<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
$owner = is_owner($me);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $owner) {
    check_csrf();
    $title = trim((string)$_POST['title']);
    if ($title === '') { flash('Title is required', 'err'); redirect('projects.php?new=1'); }
    $value = (float)($_POST['contract_value'] ?? 0);
    $pid = insert('projects', ['code' => next_project_code(), 'title' => $title, 'customer_id' => (int)$_POST['customer_id'] ?: null, 'address' => $_POST['address'] ?: null,
        'home_type' => $_POST['home_type'] ?: null, 'contract_value' => $value, 'designer_id' => (int)$_POST['designer_id'] ?: null, 'supervisor_id' => (int)$_POST['supervisor_id'] ?: null,
        'start_date' => $_POST['start_date'] ?: date('Y-m-d'), 'handover_date' => $_POST['handover_date'] ?: null, 'status' => 'design', 'stage' => 'Design']);
    create_default_stages($pid);
    if ($value > 0) create_milestones($pid, $value);
    create_default_warranties($pid);
    flash('Project created with default stages, payment plan and warranty');
    redirect('project.php?id=' . $pid);
}

if (isset($_GET['new']) && $owner) {
    page_start('New project', 'projects', '<a href="projects.php">← Projects</a>');
    echo '<div class="card muted" style="margin-bottom:12px">Tip: when a customer signs a quotation in the app (or you mark it approved), the project is created automatically.</div>';
    echo '<form method="post" class="card">' . csrf_field() . '<div class="form">
      <div><label>Title</label><input name="title" required placeholder="Neha Kulkarni · 2BHK Baner"></div>
      <div><label>Customer</label><select name="customer_id">' . options(user_options(['customer']), '') . '</select></div>
      <div><label>Address</label><input name="address"></div>
      <div><label>Home type</label><select name="home_type">' . options(['' => '—', '1BHK' => '1BHK', '2BHK' => '2BHK', '3BHK' => '3BHK', '4BHK' => '4BHK', 'Villa' => 'Villa', 'Office' => 'Office'], '') . '</select></div>
      <div><label>Contract value incl. GST (₹)</label><input type="number" step="any" name="contract_value"></div>
      <div><label>Designer</label><select name="designer_id">' . options(user_options(['designer', 'owner', 'admin']), '') . '</select></div>
      <div><label>Site supervisor</label><select name="supervisor_id">' . options(user_options(['supervisor', 'owner', 'admin']), '') . '</select></div>
      <div><label>Start date</label><input type="date" name="start_date" value="' . date('Y-m-d') . '"></div>
      <div><label>Handover date</label><input type="date" name="handover_date"></div>
    </div><div style="margin-top:14px"><button class="btn">Create project</button></div></form>';
    page_end(); exit;
}

$st = (string)($_GET['status'] ?? '');
$where = $st ? 'WHERE p.status=?' : "WHERE p.status<>'completed'";
$params = $st ? [$st] : [];
if (!$owner) { $where .= ' AND (p.supervisor_id=? OR p.designer_id=?)'; $params[] = $me['id']; $params[] = $me['id']; }
$rows = all("SELECT p.*, c.name cname, s.name sname, (SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE project_id=p.id AND status='paid') received,
  (SELECT MIN(due_date) FROM project_stages WHERE project_id=p.id AND status<>'done' AND due_date<CURDATE()) late
  FROM projects p LEFT JOIN users c ON c.id=p.customer_id LEFT JOIN users s ON s.id=p.supervisor_id $where ORDER BY p.id DESC", $params);
page_start('Projects', 'projects', count($rows) . ' projects', $owner ? '<a class="btn" href="projects.php?new=1">+ New project</a>' : '');
echo '<div class="tabs">';
foreach (['' => 'Active', 'design' => 'Design', 'running' => 'Running', 'snag' => 'Snag list', 'handover' => 'Handover', 'on_hold' => 'On hold', 'completed' => 'Completed'] as $k => $v)
    echo '<a class="' . ($st === $k ? 'on' : '') . '" href="projects.php' . ($k ? '?status=' . $k : '') . '">' . $v . '</a>';
echo '</div><div class="tablewrap"><table><tr><th>Project</th><th>Customer / title</th><th>Type</th>' . ($owner ? '<th>Value</th><th>Received</th>' : '') . '<th>Progress</th><th>Stage</th><th>Supervisor</th><th>Handover</th></tr>';
foreach ($rows as $p) {
    $late = $p['late'] ? (int)floor((time() - strtotime($p['late'])) / 86400) : 0;
    echo '<tr><td><a href="project.php?id=' . $p['id'] . '"><b>' . h($p['code']) . '</b></a></td><td>' . h($p['title']) . '<div class="muted">' . h($p['address']) . '</div></td><td>' . h($p['home_type']) . '</td>';
    if ($owner) echo '<td>' . inr($p['contract_value']) . '</td><td>' . inr($p['received']) . '</td>';
    echo '<td><div class="bar"><i style="width:' . (int)$p['progress'] . '%"></i></div><small>' . (int)$p['progress'] . '%</small></td>';
    echo '<td>' . pill($p['status']) . ' ' . ($late > 0 ? '<span class="pill late">⚠ ' . $late . ' d late</span>' : '') . '<div class="muted">' . h($p['stage']) . '</div></td><td>' . h($p['sname']) . '</td><td>' . h(d($p['handover_date'], 'd M Y')) . '</td></tr>';
}
if (!$rows) echo '<tr><td colspan="9" class="muted">No projects</td></tr>';
echo '</table></div>';
page_end();
