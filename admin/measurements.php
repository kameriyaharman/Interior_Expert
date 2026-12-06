<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
$vid = (int)($_GET['visit_id'] ?? 0);
$v = one('SELECT v.*, l.name, l.phone FROM site_visits v LEFT JOIN leads l ON l.id=v.lead_id WHERE v.id=?', [$vid]);
if (!$v) { flash('Visit not found', 'err'); redirect('crud.php?e=visits'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['del'])) q('DELETE FROM measurements WHERE id=? AND visit_id=?', [(int)$_POST['del'], $vid]);
    else {
        $L = (float)$_POST['length_ft']; $W = (float)$_POST['width_ft'];
        $ph = null; foreach (files_list('photo') as $f) $ph = save_upload($f, 'measurements');
        insert('measurements', ['visit_id' => $vid, 'room' => $_POST['room'], 'label' => $_POST['label'], 'length_ft' => $L ?: null, 'width_ft' => $W ?: null,
            'area_sqft' => ($L && $W) ? round($L * $W, 2) : ($L ?: null), 'notes' => $_POST['notes'] ?: null, 'photo' => $ph, 'created_by' => $me['id']]);
        flash('Measurement added');
    }
    redirect('measurements.php?visit_id=' . $vid);
}
$rows = all('SELECT * FROM measurements WHERE visit_id=? ORDER BY room, id', [$vid]);
page_start('Measurements — ' . ($v['name'] ?: 'Site visit'), 'visits', h($v['address']) . ' · ' . h(d($v['visit_date'])) . ' ' . h($v['visit_time']),
    '<a class="btn light" href="crud.php?e=visits">← Site visits</a> ' . ($v['lead_id'] ? '<a class="btn" href="quotation_edit.php?lead_id=' . $v['lead_id'] . '">Make quotation →</a>' : ''));
if ($v['floor_plan']) echo '<div class="card" style="margin-bottom:12px">Floor plan from customer: <a target="_blank" href="' . h(upload_url($v['floor_plan'])) . '">Open</a></div>';
echo '<form method="post" enctype="multipart/form-data" class="card">' . csrf_field() . '<h2>Add measurement (feet)</h2><div class="form">
<div><label>Room</label><input name="room" required placeholder="Kitchen"></div><div><label>Item / wall</label><input name="label" required placeholder="Wall A"></div>
<div><label>Length (ft)</label><input type="number" step="any" name="length_ft"></div><div><label>Width / height (ft)</label><input type="number" step="any" name="width_ft"></div>
<div><label>Photo</label><input type="file" name="photo" accept="image/*"></div><div class="full"><label>Notes</label><input name="notes" placeholder="Gas pipe on wall B"></div></div>
<div style="margin-top:10px"><button class="btn">Add</button></div></form>';
echo '<div class="tablewrap" style="margin-top:14px"><table><tr><th>Room</th><th>Item</th><th>L (ft)</th><th>W/H (ft)</th><th>Area (sq ft)</th><th>Notes</th><th>Photo</th><th></th></tr>';
$tot = 0;
foreach ($rows as $m) { $tot += (float)$m['area_sqft'];
    echo '<tr><td>' . h($m['room']) . '</td><td>' . h($m['label']) . '</td><td>' . h((float)$m['length_ft']) . '</td><td>' . h((float)$m['width_ft']) . '</td><td><b>' . h((float)$m['area_sqft']) . '</b></td><td>' . h($m['notes']) . '</td><td>' . ($m['photo'] ? '<a target="_blank" href="' . h(upload_url($m['photo'])) . '"><img class="thumb" src="' . h(upload_url($m['photo'])) . '"></a>' : '') . '</td>
    <td><form method="post">' . csrf_field() . '<button class="btn sm light" name="del" value="' . $m['id'] . '">✕</button></form></td></tr>'; }
echo '<tr><td colspan="4"><b>Total</b></td><td><b>' . round($tot, 2) . ' sq ft</b></td><td colspan="3"></td></tr></table></div>';
page_end();
