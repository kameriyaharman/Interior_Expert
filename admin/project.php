<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
$owner = is_owner($me);
$pid = (int)($_GET['id'] ?? 0);
$p = one('SELECT * FROM projects WHERE id=?', [$pid]);
if (!$p) { flash('Project not found', 'err'); redirect('projects.php'); }
if (!$owner && (int)$p['supervisor_id'] !== (int)$me['id'] && (int)$p['designer_id'] !== (int)$me['id']) { flash('Not your project', 'err'); redirect('projects.php'); }
$tab = (string)($_GET['tab'] ?? 'overview');
$back = "project.php?id=$pid&tab=$tab";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = (string)($_POST['act'] ?? '');
    $ownerActs = ['details', 'milestone_add', 'milestone_save', 'milestone_del', 'expense_add', 'warranty_add', 'warranty_del', 'delete_project'];
    if (in_array($act, $ownerActs, true) && !$owner) { flash('Owner only', 'err'); redirect($back); }
    switch ($act) {
        case 'details':
            update('projects', ['title' => $_POST['title'], 'customer_id' => (int)$_POST['customer_id'] ?: null, 'address' => $_POST['address'] ?: null, 'home_type' => $_POST['home_type'] ?: null,
                'contract_value' => (float)$_POST['contract_value'], 'designer_id' => (int)$_POST['designer_id'] ?: null, 'supervisor_id' => (int)$_POST['supervisor_id'] ?: null,
                'start_date' => $_POST['start_date'] ?: null, 'handover_date' => $_POST['handover_date'] ?: null, 'status' => $_POST['status'], 'stage' => $_POST['stage'] ?: null,
                'progress' => max(0, min(100, (int)$_POST['progress']))], $pid);
            flash('Project saved'); break;
        case 'stage_save':
            foreach ((array)($_POST['stage'] ?? []) as $sid => $s) {
                if (!empty($s['del'])) { q('DELETE FROM project_stages WHERE id=? AND project_id=?', [(int)$sid, $pid]); continue; }
                q('UPDATE project_stages SET name=?, due_date=?, status=?, sort=? WHERE id=? AND project_id=?', [$s['name'], $s['due_date'] ?: null, $s['status'], (int)$s['sort'], (int)$sid, $pid]);
            }
            if (trim((string)($_POST['new_stage'] ?? '')) !== '') insert('project_stages', ['project_id' => $pid, 'name' => trim($_POST['new_stage']), 'due_date' => $_POST['new_due'] ?: null, 'sort' => 99]);
            flash('Timeline saved'); break;
        case 'update_add':
            $uid = insert('site_updates', ['project_id' => $pid, 'user_id' => $me['id'], 'stage' => $_POST['stage'] ?: null, 'progress' => $_POST['progress'] !== '' ? (int)$_POST['progress'] : null, 'text' => $_POST['text'] ?: null]);
            foreach (files_list('photos') as $f) if ($pth = save_upload($f, 'site')) insert('update_photos', ['update_id' => $uid, 'path' => $pth]);
            if ($_POST['progress'] !== '') update('projects', ['progress' => max(0, min(100, (int)$_POST['progress']))], $pid);
            if ($_POST['stage']) update('projects', ['stage' => $_POST['stage']], $pid);
            flash('Update posted — customer can see it in the app'); break;
        case 'update_del':
            q('DELETE FROM update_photos WHERE update_id=?', [(int)$_POST['uid']]); q('DELETE FROM site_updates WHERE id=? AND project_id=?', [(int)$_POST['uid'], $pid]); flash('Update deleted'); break;
        case 'design_add':
            $img = null; foreach (files_list('image') as $f) $img = save_upload($f, 'designs3d');
            $ver = (int)val('SELECT COALESCE(MAX(version),0) FROM project_designs WHERE project_id=? AND title=?', [$pid, $_POST['title']]) + 1;
            insert('project_designs', ['project_id' => $pid, 'title' => $_POST['title'], 'version' => $ver, 'image' => $img, 'notes' => $_POST['notes'] ?: null]);
            flash('3D design uploaded for customer approval'); break;
        case 'design_comment':
            insert('design_comments', ['project_design_id' => (int)$_POST['did'], 'user_id' => $me['id'], 'comment' => $_POST['comment']]); flash('Comment added'); break;
        case 'milestone_add':
            $pct = (float)$_POST['percent'];
            insert('payment_milestones', ['project_id' => $pid, 'name' => $_POST['name'], 'note' => $_POST['note'] ?: null, 'percent' => $pct ?: null,
                'amount' => $_POST['amount'] !== '' ? (float)$_POST['amount'] : round((float)$p['contract_value'] * $pct / 100), 'due_date' => $_POST['due_date'] ?: null, 'status' => $_POST['status'], 'sort' => 99]);
            flash('Milestone added'); break;
        case 'milestone_save':
            $paid = $_POST['status'] === 'paid';
            q('UPDATE payment_milestones SET name=?, amount=?, due_date=?, status=?, method=?, reference=?, paid_at=' . ($paid ? 'COALESCE(paid_at,NOW())' : 'NULL') . ' WHERE id=? AND project_id=?',
                [$_POST['name'], (float)$_POST['amount'], $_POST['due_date'] ?: null, $_POST['status'], $_POST['method'] ?: null, $_POST['reference'] ?: null, (int)$_POST['mid'], $pid]);
            flash('Payment saved'); break;
        case 'milestone_del':
            q('DELETE FROM payment_milestones WHERE id=? AND project_id=?', [(int)$_POST['mid'], $pid]); flash('Milestone deleted'); break;
        case 'material_add':
            insert('material_requests', ['project_id' => $pid, 'item' => $_POST['item'], 'qty' => (float)$_POST['qty'], 'unit' => $_POST['unit'] ?: null, 'vendor_id' => (int)$_POST['vendor_id'] ?: null,
                'amount' => $_POST['amount'] !== '' ? (float)$_POST['amount'] : null, 'needed_by' => $_POST['needed_by'] ?: null, 'requested_by' => $me['id'], 'status' => $owner ? 'approved' : 'pending']);
            flash('Material added'); break;
        case 'attendance':
            $date = $_POST['date'] ?: date('Y-m-d');
            foreach ((array)($_POST['att'] ?? []) as $wid => $stt) {
                $w = one('SELECT * FROM workers WHERE id=?', [(int)$wid]); if (!$w) continue;
                if ($stt === '') { q('DELETE FROM attendance WHERE project_id=? AND worker_id=? AND work_date=?', [$pid, $wid, $date]); continue; }
                $wage = $stt === 'present' ? (float)$w['daily_wage'] : ($stt === 'half' ? round((float)$w['daily_wage'] / 2) : 0);
                q('INSERT INTO attendance (project_id, worker_id, work_date, status, wage, marked_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), wage=VALUES(wage)', [$pid, $wid, $date, $stt, $wage, $me['id']]);
            }
            flash('Attendance saved'); $back .= '&date=' . urlencode($date); break;
        case 'expense_add':
            insert('expenses', ['project_id' => $pid, 'category' => $_POST['category'], 'vendor_id' => (int)$_POST['vendor_id'] ?: null, 'amount' => (float)$_POST['amount'], 'status' => $_POST['status'], 'note' => $_POST['note'] ?: null, 'expense_date' => $_POST['expense_date'] ?: date('Y-m-d')]);
            flash('Expense added'); break;
        case 'snag_add':
            $ph = null; foreach (files_list('photo') as $f) $ph = save_upload($f, 'snags');
            insert('snags', ['project_id' => $pid, 'title' => $_POST['title'], 'photo' => $ph, 'created_by' => $me['id']]); flash('Snag added'); break;
        case 'snag_toggle':
            q("UPDATE snags SET status=IF(status='fixed','pending','fixed') WHERE id=? AND project_id=?", [(int)$_POST['sid'], $pid]); break;
        case 'warranty_add':
            insert('warranties', ['project_id' => $pid, 'item' => $_POST['item'], 'years' => (int)$_POST['years']]); flash('Warranty added'); break;
        case 'warranty_del':
            q('DELETE FROM warranties WHERE id=? AND project_id=?', [(int)$_POST['wid'], $pid]); break;
        case 'delete_project':
            foreach (['project_stages', 'payment_milestones', 'site_updates', 'material_requests', 'attendance', 'snags', 'warranties', 'project_designs', 'measurements'] as $t) q("DELETE FROM $t WHERE project_id=?", [$pid]);
            q('UPDATE quotations SET project_id=NULL WHERE project_id=?', [$pid]); q('UPDATE expenses SET project_id=NULL WHERE project_id=?', [$pid]);
            q('DELETE FROM projects WHERE id=?', [$pid]); flash('Project deleted'); redirect('projects.php');
    }
    redirect($back);
}

$cust = $p['customer_id'] ? one('SELECT * FROM users WHERE id=?', [$p['customer_id']]) : null;
$pnl = project_pnl($pid);
page_start($p['code'] . ' · ' . $p['title'], 'projects', h($p['address']) . ($cust ? ' · ' . h($cust['name']) . ' <a href="tel:' . h($cust['phone']) . '">' . h($cust['phone']) . '</a>' : ''),
    '<a class="btn light" href="projects.php">← Projects</a>');
$tabs = ['overview' => 'Overview', 'updates' => 'Site updates', 'designs' => '3D designs', 'payments' => 'Payments', 'materials' => 'Materials', 'attendance' => 'Attendance', 'snags' => 'Snag list', 'warranty' => 'Warranty'];
if ($owner) $tabs += ['expenses' => 'Costs', 'pnl' => 'P&L'];
echo '<div class="tabs">';
foreach ($tabs as $k => $v) echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="project.php?id=' . $pid . '&tab=' . $k . '">' . $v . '</a>';
echo '</div>';
$F = fn() => csrf_field();

if ($tab === 'overview') {
    echo '<div class="cards"><div class="card stat"><small>Progress</small><b>' . (int)$p['progress'] . '%</b><div class="bar"><i style="width:' . (int)$p['progress'] . '%"></i></div></div>';
    if ($owner) echo '<div class="card stat"><small>Contract value</small><b>' . inr($p['contract_value']) . '</b></div><div class="card stat"><small>Received</small><b>' . inr($pnl['received']) . '</b><span class="muted">Balance ' . inr($pnl['balance']) . '</span></div>';
    echo '<div class="card stat"><small>Handover</small><b style="font-size:18px">' . h(d($p['handover_date'])) . '</b></div></div><div class="grid2e">';
    if ($owner) {
        echo '<form method="post" class="card">' . $F() . '<input type="hidden" name="act" value="details"><h2>Details</h2><div class="form">
          <div><label>Title</label><input name="title" value="' . h($p['title']) . '" required></div>
          <div><label>Customer</label><select name="customer_id">' . options(user_options(['customer']), $p['customer_id']) . '</select></div>
          <div><label>Address</label><input name="address" value="' . h($p['address']) . '"></div>
          <div><label>Home type</label><input name="home_type" value="' . h($p['home_type']) . '"></div>
          <div><label>Contract value incl. GST (₹)</label><input type="number" step="any" name="contract_value" value="' . h($p['contract_value']) . '"></div>
          <div><label>Status</label><select name="status">' . options(['design' => 'Design', 'running' => 'Running', 'snag' => 'Snag list', 'handover' => 'Handover', 'on_hold' => 'On hold', 'completed' => 'Completed'], $p['status']) . '</select></div>
          <div><label>Current stage (shown to customer)</label><input name="stage" value="' . h($p['stage']) . '"></div>
          <div><label>Progress %</label><input type="number" name="progress" min="0" max="100" value="' . (int)$p['progress'] . '"></div>
          <div><label>Designer</label><select name="designer_id">' . options(user_options(['designer', 'owner', 'admin']), $p['designer_id']) . '</select></div>
          <div><label>Supervisor</label><select name="supervisor_id">' . options(user_options(['supervisor', 'owner', 'admin']), $p['supervisor_id']) . '</select></div>
          <div><label>Start</label><input type="date" name="start_date" value="' . h($p['start_date']) . '"></div>
          <div><label>Handover</label><input type="date" name="handover_date" value="' . h($p['handover_date']) . '"></div>
        </div><div style="margin-top:12px"><button class="btn">Save</button></div></form>';
    } else {
        echo '<div class="card"><h2>Details</h2><div class="kv"><div>Status</div><div>' . pill($p['status']) . '</div><div>Stage</div><div>' . h($p['stage']) . '</div><div>Start</div><div>' . h(d($p['start_date'])) . '</div></div></div>';
    }
    echo '<form method="post" class="card">' . $F() . '<input type="hidden" name="act" value="stage_save"><h2>Timeline (customer sees this)</h2><table><tr><th>#</th><th>Stage</th><th>Date</th><th>Status</th><th>Del</th></tr>';
    foreach (all('SELECT * FROM project_stages WHERE project_id=? ORDER BY sort, id', [$pid]) as $s) {
        echo '<tr><td style="width:50px"><input name="stage[' . $s['id'] . '][sort]" value="' . (int)$s['sort'] . '"></td><td><input name="stage[' . $s['id'] . '][name]" value="' . h($s['name']) . '"></td><td><input type="date" name="stage[' . $s['id'] . '][due_date]" value="' . h($s['due_date']) . '"></td>
        <td><select name="stage[' . $s['id'] . '][status]">' . options(['pending' => 'Pending', 'in_progress' => 'In progress', 'done' => 'Done'], $s['status']) . '</select></td><td><input type="checkbox" style="width:auto" name="stage[' . $s['id'] . '][del]" value="1"></td></tr>';
    }
    echo '<tr><td></td><td><input name="new_stage" placeholder="+ New stage"></td><td><input type="date" name="new_due"></td><td colspan="2"></td></tr></table><div style="margin-top:10px"><button class="btn">Save timeline</button></div></form></div>';
    $qs = all('SELECT * FROM quotations WHERE project_id=? ORDER BY id DESC', [$pid]);
    if ($qs) { echo '<div class="card" style="margin-top:16px"><h2>Quotations</h2>'; foreach ($qs as $qq) echo '<div><a href="quotation_edit.php?id=' . $qq['id'] . '">' . h($qq['number']) . ' v' . $qq['version'] . '</a> · ' . inr($qq['total']) . ' ' . pill($qq['status']) . ($qq['signed_name'] ? ' · signed by ' . h($qq['signed_name']) . ' on ' . h(d($qq['signed_at'])) : '') . '</div>'; echo '</div>'; }
    $ms = all('SELECT * FROM measurements WHERE project_id=? OR visit_id IN (SELECT v.id FROM site_visits v WHERE v.lead_id=?)', [$pid, $p['lead_id'] ?: 0]);
    if ($ms) { echo '<div class="card" style="margin-top:16px"><h2>Measurements (sq ft)</h2><table><tr><th>Room</th><th>Item</th><th>L × W (ft)</th><th>Area (sq ft)</th><th>Notes</th></tr>'; foreach ($ms as $m) echo '<tr><td>' . h($m['room']) . '</td><td>' . h($m['label']) . '</td><td>' . h((float)$m['length_ft'] . ' × ' . (float)$m['width_ft']) . '</td><td>' . h((float)$m['area_sqft']) . '</td><td>' . h($m['notes']) . '</td></tr>'; echo '</table></div>'; }
    if ($owner) echo '<form method="post" style="margin-top:20px" onsubmit="return confirm(\'Delete this project and all its data?\')">' . $F() . '<input type="hidden" name="act" value="delete_project"><button class="btn red sm">Delete project</button></form>';
}

if ($tab === 'updates') {
    echo '<form method="post" enctype="multipart/form-data" class="card">' . $F() . '<input type="hidden" name="act" value="update_add"><h2>Post site update (customer gets it)</h2><div class="form">
      <div><label>Stage</label><input name="stage" value="' . h($p['stage']) . '"></div><div><label>Progress %</label><input type="number" name="progress" min="0" max="100" value="' . (int)$p['progress'] . '"></div>
      <div><label>Photos</label><input type="file" name="photos[]" accept="image/*" multiple></div><div class="full"><label>Work done today</label><textarea name="text"></textarea></div></div>
      <div style="margin-top:10px"><button class="btn">Post update</button></div></form>';
    foreach (all('SELECT su.*, u.name FROM site_updates su LEFT JOIN users u ON u.id=su.user_id WHERE project_id=? ORDER BY su.created_at DESC', [$pid]) as $u) {
        echo '<div class="card" style="margin-top:12px"><div style="display:flex;justify-content:space-between"><b>' . h($u['text']) . '</b><form method="post" onsubmit="return confirm(\'Delete?\')">' . $F() . '<input type="hidden" name="act" value="update_del"><input type="hidden" name="uid" value="' . $u['id'] . '"><button class="btn sm light">Delete</button></form></div>
        <div class="muted">' . h(d($u['created_at'], 'd M Y, g:i A')) . ' · ' . h($u['name']) . ($u['stage'] ? ' · ' . h($u['stage']) : '') . ($u['progress'] !== null ? ' · ' . (int)$u['progress'] . '%' : '') . '</div><div class="photos" style="margin-top:8px">';
        foreach (all('SELECT path FROM update_photos WHERE update_id=?', [$u['id']]) as $ph) echo '<a target="_blank" href="' . h(upload_url($ph['path'])) . '"><img src="' . h(upload_url($ph['path'])) . '"></a>';
        echo '</div></div>';
    }
}

if ($tab === 'designs') {
    echo '<form method="post" enctype="multipart/form-data" class="card">' . $F() . '<input type="hidden" name="act" value="design_add"><h2>Upload 3D design for approval</h2><div class="form">
      <div><label>Title (same title = new version)</label><input name="title" required placeholder="Living room — 3D view"></div><div><label>Image</label><input type="file" name="image" accept="image/*" required></div>
      <div class="full"><label>Changes / notes</label><textarea name="notes"></textarea></div></div><div style="margin-top:10px"><button class="btn">Upload</button></div></form>';
    foreach (all('SELECT * FROM project_designs WHERE project_id=? ORDER BY id DESC', [$pid]) as $dz) {
        echo '<div class="card" style="margin-top:12px"><div style="display:flex;gap:16px;flex-wrap:wrap">' . ($dz['image'] ? '<a target="_blank" href="' . h(upload_url($dz['image'])) . '"><img src="' . h(upload_url($dz['image'])) . '" style="width:260px;border-radius:10px"></a>' : '') .
            '<div style="flex:1;min-width:240px"><b>' . h($dz['title']) . ' · v' . (int)$dz['version'] . '</b> ' . pill($dz['status']) . '<div class="muted">' . h($dz['notes']) . '</div><h2 style="margin-top:12px">💬 Comments</h2>';
        foreach (all('SELECT dc.*, u.name FROM design_comments dc LEFT JOIN users u ON u.id=dc.user_id WHERE project_design_id=? ORDER BY dc.id', [$dz['id']]) as $c) echo '<div><b>' . h($c['name']) . ':</b> ' . h($c['comment']) . '</div>';
        echo '<form method="post" style="display:flex;gap:6px;margin-top:8px">' . $F() . '<input type="hidden" name="act" value="design_comment"><input type="hidden" name="did" value="' . $dz['id'] . '"><input name="comment" required placeholder="Reply…"><button class="btn sm">Send</button></form></div></div></div>';
    }
}

if ($tab === 'payments') {
    echo '<div class="cards"><div class="card stat"><small>Project total</small><b>' . inr($p['contract_value']) . '</b></div><div class="card stat"><small>Paid</small><b>' . inr($pnl['received']) . '</b></div><div class="card stat"><small>Balance</small><b>' . inr($pnl['balance']) . '</b></div></div>';
    echo '<div class="tablewrap"><table><tr><th>Milestone</th><th>Amount</th><th>Due</th><th>Status</th><th>Method</th><th>UTR / ref</th><th></th></tr>';
    foreach (all('SELECT * FROM payment_milestones WHERE project_id=? ORDER BY sort, id', [$pid]) as $m) {
        $dis = $owner ? '' : ' disabled';
        echo '<tr><form method="post">' . $F() . '<input type="hidden" name="act" value="milestone_save"><input type="hidden" name="mid" value="' . $m['id'] . '">
          <td><input name="name" value="' . h($m['name']) . '"' . $dis . '><div class="muted">' . h($m['note']) . ($m['percent'] ? ' · ' . (float)$m['percent'] . '%' : '') . '</div></td>
          <td><input type="number" step="any" name="amount" value="' . h($m['amount']) . '"' . $dis . '></td><td><input type="date" name="due_date" value="' . h($m['due_date']) . '"' . $dis . '></td>
          <td><select name="status"' . $dis . '>' . options(['upcoming' => 'Upcoming', 'due' => 'Due', 'paid' => 'Paid'], $m['status']) . '</select>' . ($m['paid_at'] ? '<div class="muted">' . h(d($m['paid_at'])) . '</div>' : '') . '</td>
          <td><input name="method" value="' . h($m['method']) . '" placeholder="UPI / cash / bank"' . $dis . '></td><td><input name="reference" value="' . h($m['reference']) . '"' . $dis . '></td>
          <td class="nowrap">' . ($owner ? '<button class="btn sm">Save</button>' : '') . '</td></form></tr>';
    }
    echo '</table></div>';
    if ($owner) echo '<form method="post" class="card" style="margin-top:14px">' . $F() . '<input type="hidden" name="act" value="milestone_add"><h2>Add milestone</h2><div class="form">
      <div><label>Name</label><input name="name" required></div><div><label>Note</label><input name="note"></div><div><label>% of contract</label><input type="number" step="any" name="percent"></div>
      <div><label>or Amount (₹)</label><input type="number" step="any" name="amount"></div><div><label>Due date</label><input type="date" name="due_date"></div>
      <div><label>Status</label><select name="status">' . options(['upcoming' => 'Upcoming', 'due' => 'Due', 'paid' => 'Paid'], 'upcoming') . '</select></div></div><div style="margin-top:10px"><button class="btn">Add</button></div></form>';
}

if ($tab === 'materials') {
    $vend = ['' => '—']; foreach (all('SELECT id, name FROM vendors ORDER BY name') as $v) $vend[$v['id']] = $v['name'];
    echo '<form method="post" class="card">' . $F() . '<input type="hidden" name="act" value="material_add"><h2>Material request</h2><div class="form">
      <div><label>Item</label><input name="item" required></div><div><label>Qty</label><input type="number" step="any" name="qty" value="1"></div><div><label>Unit</label><input name="unit" placeholder="sheets / pcs / sq ft"></div>
      <div><label>Vendor</label><select name="vendor_id">' . options($vend, '') . '</select></div><div><label>Amount (₹)</label><input type="number" step="any" name="amount"></div><div><label>Needed by</label><input type="date" name="needed_by"></div>
      </div><div style="margin-top:10px"><button class="btn">Add</button></div></form>';
    echo '<div class="tablewrap" style="margin-top:14px"><table><tr><th>Item</th><th>Qty</th><th>Vendor</th><th>Amount</th><th>Needed by</th><th>Status</th><th>By</th></tr>';
    foreach (all('SELECT m.*, v.name vname, u.name uname FROM material_requests m LEFT JOIN vendors v ON v.id=m.vendor_id LEFT JOIN users u ON u.id=m.requested_by WHERE project_id=? ORDER BY m.id DESC', [$pid]) as $m)
        echo '<tr><td>' . h($m['item']) . '</td><td>' . h((float)$m['qty'] . ' ' . $m['unit']) . '</td><td>' . h($m['vname']) . '</td><td>' . ($m['amount'] ? inr($m['amount']) : '') . '</td><td>' . h(d($m['needed_by'], 'd M')) . '</td><td>' . pill($m['status']) . '</td><td>' . h($m['uname']) . '</td></tr>';
    echo '</table></div><p><a href="materials.php">Approve requests →</a></p>';
}

if ($tab === 'attendance') {
    $date = (string)($_GET['date'] ?? date('Y-m-d'));
    echo '<form method="get" class="toolbar"><input type="hidden" name="id" value="' . $pid . '"><input type="hidden" name="tab" value="attendance"><input type="date" name="date" value="' . h($date) . '" onchange="this.form.submit()"></form>';
    echo '<form method="post" class="card">' . $F() . '<input type="hidden" name="act" value="attendance"><input type="hidden" name="date" value="' . h($date) . '"><h2>Worker attendance · ' . h(d($date)) . '</h2><table><tr><th>Worker</th><th>Trade</th><th>Daily wage</th><th>Status</th></tr>';
    foreach (all('SELECT w.*, a.status ast FROM workers w LEFT JOIN attendance a ON a.worker_id=w.id AND a.project_id=? AND a.work_date=? WHERE w.active=1 ORDER BY w.name', [$pid, $date]) as $w)
        echo '<tr><td>' . h($w['name']) . '</td><td>' . h($w['trade']) . '</td><td>' . inr($w['daily_wage']) . '</td><td><select name="att[' . $w['id'] . ']">' . options(['' => '— not on this site —', 'present' => 'Present', 'half' => 'Half day', 'absent' => 'Absent'], $w['ast']) . '</select></td></tr>';
    $cost = (float)val('SELECT COALESCE(SUM(wage),0) FROM attendance WHERE project_id=? AND work_date=?', [$pid, $date]);
    echo '</table><div style="margin-top:10px;display:flex;justify-content:space-between"><button class="btn">Save attendance</button><b>Labour cost: ' . inr($cost) . '</b></div></form>';
    echo '<div class="card" style="margin-top:14px"><h2>Labour so far</h2>Total wages on this project: <b>' . inr(val('SELECT COALESCE(SUM(wage),0) FROM attendance WHERE project_id=?', [$pid])) . '</b></div>';
}

if ($tab === 'snags') {
    echo '<form method="post" enctype="multipart/form-data" class="card">' . $F() . '<input type="hidden" name="act" value="snag_add"><h2>Add snag</h2><div class="form"><div><label>Issue</label><input name="title" required></div><div><label>Photo</label><input type="file" name="photo" accept="image/*"></div></div><div style="margin-top:10px"><button class="btn">Add</button></div></form>';
    echo '<div class="tablewrap" style="margin-top:14px"><table><tr><th>Issue</th><th>Photo</th><th>Status</th><th></th></tr>';
    foreach (all('SELECT * FROM snags WHERE project_id=? ORDER BY status, id', [$pid]) as $s)
        echo '<tr><td>' . h($s['title']) . '</td><td>' . ($s['photo'] ? '<img class="thumb" src="' . h(upload_url($s['photo'])) . '">' : '') . '</td><td>' . pill($s['status']) . '</td><td><form method="post">' . $F() . '<input type="hidden" name="act" value="snag_toggle"><input type="hidden" name="sid" value="' . $s['id'] . '"><button class="btn sm light">Mark ' . ($s['status'] === 'fixed' ? 'pending' : 'fixed') . '</button></form></td></tr>';
    echo '</table></div>';
}

if ($tab === 'warranty') {
    echo '<div class="card"><h2>Warranty (shown to customer after handover)</h2><table><tr><th>Item</th><th>Years</th><th></th></tr>';
    foreach (all('SELECT * FROM warranties WHERE project_id=?', [$pid]) as $w) echo '<tr><td>' . h($w['item']) . '</td><td>' . (int)$w['years'] . '</td><td>' . ($owner ? '<form method="post">' . $F() . '<input type="hidden" name="act" value="warranty_del"><input type="hidden" name="wid" value="' . $w['id'] . '"><button class="btn sm light">Remove</button></form>' : '') . '</td></tr>';
    echo '</table>';
    if ($owner) echo '<form method="post" style="display:flex;gap:8px;margin-top:10px">' . $F() . '<input type="hidden" name="act" value="warranty_add"><input name="item" placeholder="Item" required><input type="number" name="years" placeholder="Years" required style="width:100px"><button class="btn sm">Add</button></form>';
    echo '</div>';
}

if ($tab === 'expenses' && $owner) {
    $vend = ['' => '—']; foreach (all('SELECT id, name FROM vendors ORDER BY name') as $v) $vend[$v['id']] = $v['name'];
    echo '<form method="post" class="card">' . $F() . '<input type="hidden" name="act" value="expense_add"><h2>Add cost</h2><div class="form">
      <div><label>Date</label><input type="date" name="expense_date" value="' . date('Y-m-d') . '"></div><div><label>Category</label><select name="category">' . options(['material' => 'Material', 'labour' => 'Labour', 'vendor' => 'Vendor', 'transport' => 'Transport', 'other' => 'Other'], 'material') . '</select></div>
      <div><label>Vendor</label><select name="vendor_id">' . options($vend, '') . '</select></div><div><label>Amount (₹)</label><input type="number" step="any" name="amount" required></div>
      <div><label>Status</label><select name="status">' . options(['paid' => 'Paid', 'due' => 'Due'], 'paid') . '</select></div><div><label>Note</label><input name="note"></div></div><div style="margin-top:10px"><button class="btn">Add</button></div></form>';
    echo '<div class="tablewrap" style="margin-top:14px"><table><tr><th>Date</th><th>Category</th><th>Vendor</th><th>Amount</th><th>Status</th><th>Note</th></tr>';
    foreach (all('SELECT e.*, v.name vname FROM expenses e LEFT JOIN vendors v ON v.id=e.vendor_id WHERE project_id=? ORDER BY expense_date DESC', [$pid]) as $e)
        echo '<tr><td>' . h(d($e['expense_date'])) . '</td><td>' . h(ucfirst($e['category'])) . '</td><td>' . h($e['vname']) . '</td><td>' . inr($e['amount']) . '</td><td>' . pill($e['status']) . '</td><td>' . h($e['note']) . '</td></tr>';
    echo '</table></div><p class="muted">Worker wages from attendance are added to labour cost automatically in P&L.</p>';
}

if ($tab === 'pnl' && $owner) {
    echo '<div class="grid2e"><div class="card"><h2>Project P&L</h2><div class="kv">
      <div>Contract value (incl. GST)</div><div>' . inr($pnl['contract_value']) . '</div><div>Contract value (excl. GST)</div><div><b>' . inr($pnl['contract_ex_gst']) . '</b></div>
      <div>Received</div><div>' . inr($pnl['received']) . '</div><div>Balance</div><div>' . inr($pnl['balance']) . '</div></div></div>
      <div class="card"><h2>Costs so far</h2><div class="kv">';
    foreach ($pnl['costs'] as $k => $v) echo '<div>' . h(ucfirst($k)) . '</div><div>' . inr($v) . '</div>';
    echo '<div><b>Total cost</b></div><div><b>' . inr($pnl['total_cost']) . '</b></div><div><b>Profit so far</b></div><div><b style="color:' . ($pnl['profit'] >= 0 ? 'var(--green)' : 'var(--red)') . '">' . inr($pnl['profit']) . '</b></div><div>Margin</div><div>' . $pnl['margin'] . '%</div></div></div></div>';
}
page_end();
