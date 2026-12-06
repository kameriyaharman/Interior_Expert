<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
require __DIR__ . '/lib/entities.php';

$me = require_admin();
$E = entities();
$key = (string)($_GET['e'] ?? '');
if (!isset($E[$key])) { http_response_code(404); exit('Unknown screen'); }
$cfg = $E[$key];
if (!empty($cfg['owner']) && !is_owner($me)) { flash('Only owner/admin can open that screen', 'err'); redirect('index.php'); }
$table = $cfg['table'];
$fields = $cfg['fields'];
$opts = function ($f) { $o = $f[2]['options'] ?? []; return is_callable($o) ? $o() : $o; };

// ---------- save / delete ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) {
        if (!is_owner($me)) { flash('Only owner/admin can delete', 'err'); redirect("crud.php?e=$key"); }
        if ($table === 'users' && $id === (int)$me['id']) { flash('You cannot delete yourself', 'err'); redirect("crud.php?e=$key"); }
        q("DELETE FROM `$table` WHERE id=?", [$id]);
        flash(ucfirst($cfg['one']) . ' deleted');
        redirect("crud.php?e=$key");
    }
    $data = [];
    foreach ($fields as $col => $f) {
        [$label, $type] = $f;
        if ($type === 'readonly') continue;
        if ($type === 'check') { $data[$col] = isset($_POST[$col]) ? 1 : 0; continue; }
        if ($type === 'image' || $type === 'file') {
            $files = files_list($col);
            if ($files && ($p = save_upload($files[0], $key))) $data[$col] = $p;
            elseif (!empty($_POST[$col . '_remove'])) $data[$col] = null;
            continue;
        }
        if ($type === 'password') {
            if (($_POST[$col] ?? '') !== '') $data['password_hash'] = password_hash((string)$_POST[$col], PASSWORD_DEFAULT);
            continue;
        }
        $v = trim((string)($_POST[$col] ?? ''));
        if ($type === 'phone' && $v !== '') { $v = preg_replace('/\D/', '', $v); if (strlen($v) > 10) $v = substr($v, -10); }
        if (!empty($f[2]['req']) && $v === '') { flash("$label is required", 'err'); redirect("crud.php?e=$key&" . ($id ? "edit=$id" : 'new=1')); }
        if ($type === 'select' && $v !== '' && !array_key_exists($v, $opts($f))) $v = '';
        $data[$col] = $v === '' ? null : $v;
    }
    if ($table === 'users' && isset($data['role']) && $data['role'] === 'owner' && !in_array($me['role'], ['owner'], true)) $data['role'] = 'admin';
    try {
        if ($id) { update($table, $data, $id); flash(ucfirst($cfg['one']) . ' saved'); }
        else { $id = insert($table, $data); flash(ucfirst($cfg['one']) . ' added'); }
    } catch (PDOException $e) {
        flash(str_contains($e->getMessage(), 'Duplicate') ? 'That mobile number already exists' : 'Could not save: ' . $e->getMessage(), 'err');
    }
    redirect("crud.php?e=$key");
}

// ---------- form ----------
$editId = (int)($_GET['edit'] ?? 0);
if ($editId || isset($_GET['new'])) {
    $row = $editId ? one("SELECT * FROM `$table` WHERE id=?", [$editId]) : [];
    if ($editId && !$row) { flash('Not found', 'err'); redirect("crud.php?e=$key"); }
    page_start(($editId ? 'Edit ' : 'Add ') . $cfg['one'], $key, '<a href="crud.php?e=' . h($key) . '">← ' . h($cfg['title']) . '</a>');
    echo '<form method="post" enctype="multipart/form-data" class="card">' . csrf_field() . '<input type="hidden" name="id" value="' . $editId . '"><div class="form">';
    foreach ($fields as $col => $f) {
        [$label, $type] = $f; $x = $f[2];
        $val = $row[$col] ?? ($_GET[$col] ?? ($x['default'] ?? ''));
        if ($type === 'readonly') { if ($editId) echo '<div><label>' . h($label) . '</label><div>' . h($val) . '</div></div>'; continue; }
        $req = !empty($x['req']) ? ' required' : '';
        $help = !empty($x['help']) ? '<div class="muted" style="font-size:11px;margin-top:3px">' . h($x['help']) . '</div>' : '';
        $full = in_array($type, ['textarea'], true) ? ' class="full"' : '';
        echo "<div$full><label>" . h($label) . '</label>';
        switch ($type) {
            case 'textarea': echo '<textarea name="' . $col . '"' . $req . '>' . h($val) . '</textarea>'; break;
            case 'select': echo '<select name="' . $col . '"' . $req . '>' . options($opts($f), $val) . '</select>'; break;
            case 'check': echo '<input type="checkbox" style="width:auto" name="' . $col . '" value="1"' . ($val ? ' checked' : '') . '>'; break;
            case 'date': echo '<input type="date" name="' . $col . '" value="' . h($val ? substr((string)$val, 0, 10) : '') . '"' . $req . '>'; break;
            case 'money': case 'number': echo '<input type="number" step="any" name="' . $col . '" value="' . h($val) . '"' . $req . '>'; break;
            case 'password': echo '<input type="password" name="' . $col . '" autocomplete="new-password">'; break;
            case 'image': case 'file':
                if ($val) echo ($type === 'image' ? '<img src="' . h(upload_url($val)) . '" class="thumb" style="width:120px;height:90px"><br>' : '<a target="_blank" href="' . h(upload_url($val)) . '">View file</a><br>') . '<label style="display:inline"><input type="checkbox" style="width:auto" name="' . $col . '_remove" value="1"> remove</label>';
                echo '<input type="file" name="' . $col . '" accept="' . ($type === 'image' ? 'image/*' : 'image/*,application/pdf') . '">'; break;
            default: echo '<input type="' . ($type === 'phone' ? 'tel' : 'text') . '" name="' . $col . '" value="' . h($val) . '"' . $req . '>';
        }
        echo $help . '</div>';
    }
    echo '</div><div style="margin-top:16px;display:flex;gap:8px"><button class="btn">Save</button><a class="btn light" href="crud.php?e=' . h($key) . '">Cancel</a></div></form>';
    if ($editId && is_owner($me)) echo '<form method="post" style="margin-top:12px" onsubmit="return confirm(\'Delete this ' . h($cfg['one']) . '?\')">' . csrf_field() . '<input type="hidden" name="id" value="' . $editId . '"><button class="btn red sm" name="delete" value="1">Delete</button></form>';
    page_end();
    exit;
}

// ---------- list ----------
$where = []; $params = [];
foreach (($cfg['filter'] ?? []) as $col => $o) {
    if (($_GET[$col] ?? '') !== '') { $where[] = "`$col`=?"; $params[] = $_GET[$col]; }
}
$s = trim((string)($_GET['s'] ?? ''));
if ($s !== '' && !empty($cfg['search'])) {
    $where[] = '(' . implode(' OR ', array_map(fn($c) => "`$c` LIKE ?", $cfg['search'])) . ')';
    foreach ($cfg['search'] as $c) $params[] = "%$s%";
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$per = 25; $page = max(1, (int)($_GET['p'] ?? 1));
$total = (int)val("SELECT COUNT(*) FROM `$table` $w", $params);
$rows = all("SELECT * FROM `$table` $w ORDER BY {$cfg['order']} LIMIT $per OFFSET " . (($page - 1) * $per), $params);

$actions = '<a class="btn" href="crud.php?e=' . h($key) . '&new=1">+ Add ' . h($cfg['one']) . '</a>';
if (!empty($cfg['extra_page'])) $actions = '<a class="btn light" href="crud.php?e=' . h($cfg['extra_page']) . '">' . h($E[$cfg['extra_page']]['title']) . '</a> ' . $actions;
page_start($cfg['title'], $key === 'reviews' ? 'referrals' : $key, $total . ' entries', $actions);
if (!empty($cfg['note'])) echo '<div class="card muted" style="margin-bottom:12px">' . h($cfg['note']) . '</div>';
echo '<form class="toolbar" method="get"><input type="hidden" name="e" value="' . h($key) . '">';
if (!empty($cfg['search'])) echo '<input name="s" placeholder="Search…" value="' . h($s) . '">';
foreach (($cfg['filter'] ?? []) as $col => $o) {
    $o = is_callable($o) ? $o() : $o;
    echo '<select name="' . h($col) . '" onchange="this.form.submit()">' . options(['' => 'All ' . str_replace('_', ' ', $col)] + $o, $_GET[$col] ?? '') . '</select>';
}
echo '<button class="btn light sm">Filter</button></form>';

$listCols = array_filter($fields, fn($f) => !empty($f[2]['list']));
$optCache = [];
echo '<div class="tablewrap"><table><tr>';
foreach ($listCols as $col => $f) echo '<th>' . h($f[0]) . '</th>';
echo '<th></th></tr>';
foreach ($rows as $r) {
    echo '<tr>';
    foreach ($listCols as $col => $f) {
        $v = $r[$col] ?? null; $type = $f[1];
        echo '<td>';
        if ($type === 'select') {
            $optCache[$col] ??= $opts($f);
            $label = $optCache[$col][$v] ?? $v;
            echo in_array($col, ['status', 'tier'], true) ? pill((string)$v) : h($label);
        } elseif ($type === 'money') echo $v !== null ? inr($v) : '';
        elseif ($type === 'check') echo $v ? '✓' : '—';
        elseif ($type === 'image') echo $v ? '<img class="thumb" src="' . h(upload_url($v)) . '">' : '';
        elseif ($type === 'file') echo $v ? '<a target="_blank" href="' . h(upload_url($v)) . '">View</a>' : '';
        elseif ($type === 'phone') echo $v ? '<a href="tel:' . h($v) . '">' . h($v) . '</a>' : '';
        elseif ($type === 'date' || $col === 'created_at') echo h(d($v, 'd M Y'));
        else echo h(mb_strimwidth((string)$v, 0, 80, '…'));
        if ($col === 'name' && !empty($r['needs_confirmation'])) echo '<span class="tag">confirm</span>';
        echo '</td>';
    }
    echo '<td class="nowrap right">' . (isset($cfg['row_actions']) ? $cfg['row_actions']($r) . ' ' : '') . '<a class="btn sm light" href="crud.php?e=' . h($key) . '&edit=' . $r['id'] . '">Edit</a></td></tr>';
}
if (!$rows) echo '<tr><td colspan="' . (count($listCols) + 1) . '" class="muted">Nothing here yet.</td></tr>';
echo '</table></div>';
$pages = (int)ceil($total / $per);
if ($pages > 1) {
    $qs = $_GET; echo '<div class="pager">';
    for ($i = 1; $i <= $pages; $i++) { $qs['p'] = $i; echo $i === $page ? "<b>$i</b>" : '<a href="?' . h(http_build_query($qs)) . '">' . $i . '</a>'; }
    echo '</div>';
}
page_end();
