<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = (string)($_POST['act'] ?? 'save');
    $leadId = (int)($_POST['lead_id'] ?? 0) ?: null;
    $lead = $leadId ? one('SELECT * FROM leads WHERE id=?', [$leadId]) : null;
    $custId = (int)($_POST['customer_id'] ?? 0) ?: ($lead['customer_id'] ?? null);
    $data = ['lead_id' => $leadId, 'customer_id' => $custId, 'customer_name' => trim((string)$_POST['customer_name']) ?: ($lead['name'] ?? 'Customer'),
        'gst_percent' => (float)($_POST['gst_percent'] ?? gst_percent()), 'notes' => ($_POST['notes'] ?? '') ?: null];
    if ($id) {
        $old = one('SELECT * FROM quotations WHERE id=?', [$id]);
        if ($act === 'new_version') {
            $data += ['number' => $old['number'], 'version' => (int)$old['version'] + 1, 'status' => 'draft', 'created_by' => $me['id']];
            $id = insert('quotations', $data);
        } else update('quotations', $data, $id);
    } else {
        $data += ['number' => next_quote_number(), 'status' => 'draft', 'created_by' => $me['id']];
        $id = insert('quotations', $data);
    }
    q('DELETE FROM quotation_items WHERE quotation_id=?', [$id]);
    foreach ((array)($_POST['items'] ?? []) as $it) {
        if (trim((string)($it['description'] ?? '')) === '') continue;
        $L = (float)($it['length_ft'] ?? 0); $W = (float)($it['width_ft'] ?? 0);
        $qty = ($L && $W) ? round($L * $W, 2) : (float)$it['qty']; $rate = (float)$it['rate'];
        insert('quotation_items', ['quotation_id' => $id, 'room' => $it['room'] ?: null, 'description' => $it['description'], 'rate_item_id' => (int)($it['rate_item_id'] ?? 0) ?: null,
            'length_ft' => $L ?: null, 'width_ft' => $W ?: null,
            'qty' => $qty, 'unit' => $it['unit'] ?: 'sq ft', 'rate' => $rate, 'amount' => round($qty * $rate)]);
    }
    $sub = (float)val('SELECT COALESCE(SUM(amount),0) FROM quotation_items WHERE quotation_id=?', [$id]);
    $disc = ($_POST['discount_type'] ?? 'amt') === 'pct' ? round($sub * (float)$_POST['discount'] / 100) : (float)$_POST['discount'];
    q('UPDATE quotations SET discount=? WHERE id=?', [$disc, $id]);
    recalc_quotation($id);
    if ($act === 'send') { q("UPDATE quotations SET status='sent' WHERE id=?", [$id]); if ($leadId) q("UPDATE leads SET status='quote_sent' WHERE id=? AND status<>'won'", [$leadId]); flash('Quotation saved and sent — customer can see and sign it in the app'); }
    elseif ($act === 'approve') { q("UPDATE quotations SET status='approved', signed_name=COALESCE(signed_name,?), signed_at=COALESCE(signed_at,NOW()) WHERE id=?", ['Approved in office', $id]); $pid = project_from_quotation($id); flash('Approved — project created'); redirect('project.php?id=' . $pid); }
    elseif ($act === 'reject') { q("UPDATE quotations SET status='rejected' WHERE id=?", [$id]); flash('Marked rejected'); }
    else flash('Quotation saved');
    redirect('quotation_edit.php?id=' . $id);
}

$qt = $id ? one('SELECT * FROM quotations WHERE id=?', [$id]) : null;
$items = $id ? all('SELECT * FROM quotation_items WHERE quotation_id=? ORDER BY id', [$id]) : [];
$leadId = $qt['lead_id'] ?? (int)($_GET['lead_id'] ?? 0);
$lead = $leadId ? one('SELECT * FROM leads WHERE id=?', [$leadId]) : null;
$rates = all('SELECT * FROM rate_items WHERE active=1 ORDER BY sort, id');
$leadOpts = ['' => '—'];
foreach (all('SELECT id, name, phone FROM leads ORDER BY id DESC LIMIT 500') as $l) $leadOpts[$l['id']] = $l['name'] . ' · ' . $l['phone'];
$fromMeasure = false;
if (!$items && $leadId) {
    foreach (all('SELECT m.* FROM measurements m JOIN site_visits v ON v.id=m.visit_id WHERE v.lead_id=? ORDER BY m.room, m.id', [$leadId]) as $m) {
        $items[] = ['room' => $m['room'], 'description' => $m['label'] . ($m['notes'] ? ' (' . $m['notes'] . ')' : ''), 'length_ft' => $m['length_ft'], 'width_ft' => $m['width_ft'],
            'qty' => $m['area_sqft'] ?? '', 'unit' => 'sq ft', 'rate' => '', 'rate_item_id' => ''];
        $fromMeasure = true;
    }
}
if (!$items) $items = [['room' => 'Kitchen', 'description' => '', 'length_ft' => '', 'width_ft' => '', 'qty' => '', 'unit' => 'sq ft', 'rate' => '', 'rate_item_id' => '']];
$gstp = $qt['gst_percent'] ?? gst_percent();

page_start($qt ? 'Quotation ' . $qt['number'] . ' · v' . $qt['version'] : 'New quotation', 'quotations',
    $qt ? pill($qt['status']) . ($qt['signed_name'] ? ' · signed by ' . h($qt['signed_name']) . ' ' . h(d($qt['signed_at'])) : '') : 'Pick items from the rate list. Qty in ' . h(setting('measure_unit', 'sq ft')) . '.',
    ($qt ? '<a class="btn light" target="_blank" href="quote.php?id=' . $id . '">Print / PDF</a> ' : '') . '<a class="btn light" href="quotations.php">← Quotations</a>');
?>
<form method="post" class="card" id="qf"><?= csrf_field() ?>
<div class="form">
  <div><label>Lead</label><select name="lead_id"><?= options($leadOpts, $leadId) ?></select></div>
  <div><label>Customer name (on quotation)</label><input name="customer_name" value="<?= h($qt['customer_name'] ?? ($lead['name'] ?? '')) ?>"></div>
  <div><label>Customer app account</label><select name="customer_id"><?= options(user_options(['customer']), $qt['customer_id'] ?? ($lead['customer_id'] ?? '')) ?></select></div>
  <div><label>GST %</label><input type="number" step="any" name="gst_percent" id="gstp" value="<?= h($gstp) ?>"></div>
</div>
<h2 style="margin-top:18px">Items — measurement daalo, sq ft aur amount apne aap banega</h2>
<div class="muted" style="margin-bottom:8px">Har line me: Room → Rate list item (e.g. Kitchen — 25 Years) → Length × Width/Height (ft). Sq ft = L × W. Kitchen: running length × height; ceiling: wall-to-wall L × W (corners 50% alag line me).<?= $fromMeasure ? ' <b>Site visit ki measurements yahan bhar di gayi hain — bas rate list item chuno.</b>' : '' ?></div>
<div class="tablewrap"><table id="items"><tr><th style="width:150px">Room</th><th style="width:230px">Rate list item</th><th>Description</th><th style="width:80px">L (ft)</th><th style="width:80px">W/H (ft)</th><th style="width:90px">Qty (sq ft)</th><th style="width:100px">Unit</th><th style="width:110px">Rate ₹</th><th style="width:120px" class="right">Amount</th><th></th></tr>
<?php foreach ($items as $i => $it): ?>
<tr class="it"><td><input name="items[<?= $i ?>][room]" value="<?= h($it['room']) ?>" placeholder="Kitchen"></td>
<td><select class="ri" name="items[<?= $i ?>][rate_item_id]"><option value="">— custom —</option><?php foreach ($rates as $r) echo '<option value="' . $r['id'] . '" data-rate="' . (float)$r['rate'] . '" data-unit="' . h($r['unit']) . '" data-name="' . h($r['name']) . '"' . ((string)$r['id'] === (string)$it['rate_item_id'] ? ' selected' : '') . '>' . h($r['category'] . ' · ' . $r['name'] . ' · ₹' . (float)$r['rate'] . ($r['rate_max'] ? '–' . (float)$r['rate_max'] : '') . '/' . $r['unit']) . '</option>'; ?></select></td>
<td><input class="desc" name="items[<?= $i ?>][description]" value="<?= h($it['description']) ?>"></td>
<td><input class="len" type="number" step="any" name="items[<?= $i ?>][length_ft]" value="<?= h(!empty($it['length_ft']) ? (float)$it['length_ft'] : '') ?>"></td>
<td><input class="wid" type="number" step="any" name="items[<?= $i ?>][width_ft]" value="<?= h(!empty($it['width_ft']) ? (float)$it['width_ft'] : '') ?>"></td>
<td><input class="qty" type="number" step="any" name="items[<?= $i ?>][qty]" value="<?= h($it['qty'] !== '' ? (float)$it['qty'] : '') ?>"></td>
<td><input class="unit" name="items[<?= $i ?>][unit]" value="<?= h($it['unit']) ?>"></td>
<td><input class="rate" type="number" step="any" name="items[<?= $i ?>][rate]" value="<?= h($it['rate'] !== '' ? (float)$it['rate'] : '') ?>"></td>
<td class="right amt"></td><td><button type="button" class="btn sm light del">✕</button></td></tr>
<?php endforeach; ?>
</table></div>
<div style="margin:8px 0"><button type="button" class="btn sm light" id="add">+ Add item</button> <span class="muted">Tip: for sq ft, enter area (L × W). Ceiling: wall-to-wall area + corners at 50%.</span></div>
<div style="display:flex;justify-content:flex-end"><table style="width:360px">
  <tr><td>Subtotal</td><td class="right" id="sub"></td></tr>
  <tr><td>Discount <select name="discount_type" id="dtype" style="width:auto"><option value="amt">₹</option><option value="pct">%</option></select></td><td class="right"><input type="number" step="any" name="discount" id="disc" value="<?= h((float)($qt['discount'] ?? 0)) ?>" style="width:120px;text-align:right"></td></tr>
  <tr><td>GST <span id="gstl"></span>%</td><td class="right" id="gst"></td></tr>
  <tr><td><b>Total</b></td><td class="right"><b id="tot"></b></td></tr>
</table></div>
<label>Notes (shown on quotation)</label><textarea name="notes"><?= h($qt['notes'] ?? '') ?></textarea>
<div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
  <button class="btn" name="act" value="save">Save draft</button>
  <button class="btn dark" name="act" value="send">Save & send to customer app</button>
  <?php if ($qt): ?><button class="btn light" name="act" value="new_version">Save as new version</button>
  <?php if ($qt['status'] !== 'approved' && is_owner($me)): ?><button class="btn green" name="act" value="approve" onclick="return confirm('Mark approved and create the project?')">Mark approved → create project</button><button class="btn light" name="act" value="reject">Mark rejected</button><?php endif; ?>
  <?php if ($qt['project_id']): ?><a class="btn light" href="project.php?id=<?= (int)$qt['project_id'] ?>">Open project →</a><?php endif; endif; ?>
</div>
</form>
<script>
const fmt=n=>'₹'+Math.round(n).toLocaleString('en-IN');
const tbl=document.getElementById('items');
function calc(){let s=0;tbl.querySelectorAll('tr.it').forEach(tr=>{const L=+tr.querySelector('.len').value||0,W=+tr.querySelector('.wid').value||0;if(L&&W)tr.querySelector('.qty').value=Math.round(L*W*100)/100;const a=(+tr.querySelector('.qty').value||0)*(+tr.querySelector('.rate').value||0);tr.querySelector('.amt').textContent=fmt(a);s+=a;});
 let d=+document.getElementById('disc').value||0;if(document.getElementById('dtype').value==='pct')d=s*d/100;const g=+document.getElementById('gstp').value||0;const t=Math.max(0,s-d);const gst=t*g/100;
 document.getElementById('sub').textContent=fmt(s);document.getElementById('gstl').textContent=g;document.getElementById('gst').textContent=fmt(gst);document.getElementById('tot').textContent=fmt(t+gst);}
function bind(tr){tr.querySelector('.ri').addEventListener('change',e=>{const o=e.target.selectedOptions[0];if(o.value){tr.querySelector('.rate').value=o.dataset.rate;tr.querySelector('.unit').value=o.dataset.unit;if(!tr.querySelector('.desc').value)tr.querySelector('.desc').value=o.dataset.name;}calc();});
 tr.querySelector('.del').addEventListener('click',()=>{if(tbl.querySelectorAll('tr.it').length>1){tr.remove();calc();}});}
tbl.querySelectorAll('tr.it').forEach(bind);
let n=1000;document.getElementById('add').addEventListener('click',()=>{const c=tbl.querySelector('tr.it').cloneNode(true);n++;c.querySelectorAll('input,select').forEach(el=>{el.name=el.name.replace(/items\[\d+\]/,'items['+n+']');if(el.tagName==='INPUT')el.value=el.classList.contains('unit')?'sq ft':'';else el.selectedIndex=0;});tbl.appendChild(c);bind(c);calc();});
document.getElementById('qf').addEventListener('input',calc);calc();
</script>
<?php page_end();
