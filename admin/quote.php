<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
// Printable quotation. Open from admin (logged in) or from the app link (?k= signed key).
$id = (int)($_GET['id'] ?? 0);
$qt = one('SELECT * FROM quotations WHERE id=?', [$id]);
if (!$qt) { http_response_code(404); exit('Not found'); }
$key = substr(hash('sha256', $id . ($qt['created_at'] ?? '')), 0, 16);
$u = admin_user();
if (!$u && !hash_equals($key, (string)($_GET['k'] ?? ''))) { http_response_code(403); exit('Link expired'); }
$items = all('SELECT * FROM quotation_items WHERE quotation_id=? ORDER BY id', [$id]);
$lead = $qt['lead_id'] ? one('SELECT * FROM leads WHERE id=?', [$qt['lead_id']]) : null;
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($qt['number']) ?> · Quotation</title>
<style>body{font-family:Inter,system-ui,sans-serif;color:#1f2a2a;max-width:860px;margin:24px auto;padding:0 16px;font-size:13.5px}
.hd{display:flex;justify-content:space-between;align-items:flex-start;background:#1f2a2a;color:#fff;border-radius:12px;padding:18px 22px}
.hd b{font-size:22px}.hd b span{color:#d9b36c}.hd small{color:#bdb6a8;letter-spacing:2px;font-size:10px}
table{width:100%;border-collapse:collapse;margin-top:16px}th,td{padding:8px;border-bottom:1px solid #e6dfd3;text-align:left}th{background:#f5f1ea;font-size:11px;text-transform:uppercase;letter-spacing:.5px}
.r{text-align:right}.tot td{border:0;padding:4px 8px}.muted{color:#7a7468}.btn{background:#b8893a;color:#fff;border:0;border-radius:8px;padding:8px 16px;font-weight:600;cursor:pointer}
@media print{.noprint{display:none}body{margin:0}}</style></head><body>
<div class="noprint" style="text-align:right;margin-bottom:10px"><button class="btn" onclick="print()">Print / Save as PDF</button></div>
<div class="hd"><div><b>Interior <span>Expert</span></b><br><small>DESIGN · BUILD · DELIVER</small><div style="margin-top:6px;color:#ddd"><?= h(setting('company_name')) ?> · <?= h(setting('tagline')) ?></div>
<div style="color:#bdb6a8;font-size:12px"><?= h(setting('company_address')) ?> <?= h(setting('company_phone')) ?> <?= setting('gst_number') ? '· GSTIN ' . h(setting('gst_number')) : '' ?></div></div>
<div style="text-align:right"><div style="font-size:18px;font-weight:700">QUOTATION</div><div><?= h($qt['number']) ?> · v<?= (int)$qt['version'] ?></div><div style="color:#bdb6a8"><?= h(d($qt['created_at'])) ?></div></div></div>
<div style="display:flex;justify-content:space-between;margin-top:16px"><div><div class="muted">To</div><b><?= h($qt['customer_name']) ?></b><div><?= h($lead['property'] ?? '') ?></div><div><?= h($lead['phone'] ?? '') ?></div></div>
<div style="text-align:right"><div class="muted">Status</div><b><?= h(ucfirst($qt['status'])) ?></b><?php if ($qt['signed_name']) echo '<div>Signed by ' . h($qt['signed_name']) . '<br>' . h(d($qt['signed_at'], 'd M Y, g:i A')) . '</div>'; ?></div></div>
<table><tr><th>#</th><th>Room</th><th>Description</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Amount</th></tr>
<?php foreach ($items as $i => $it) echo '<tr><td>' . ($i + 1) . '</td><td>' . h($it['room']) . '</td><td>' . h($it['description']) . ((float)$it['length_ft'] && (float)$it['width_ft'] ? '<div class="muted">' . (float)$it['length_ft'] . ' × ' . (float)$it['width_ft'] . ' ft</div>' : '') . '</td><td class="r">' . h((float)$it['qty'] . ' ' . $it['unit']) . '</td><td class="r">' . inr($it['rate']) . '</td><td class="r">' . inr($it['amount']) . '</td></tr>'; ?>
</table>
<table class="tot" style="width:320px;margin-left:auto"><tr><td>Subtotal</td><td class="r"><?= inr($qt['subtotal']) ?></td></tr>
<?php if ((float)$qt['discount']) echo '<tr><td>Discount</td><td class="r">-' . inr($qt['discount']) . '</td></tr>'; ?>
<tr><td>GST <?= (float)$qt['gst_percent'] ?>%</td><td class="r"><?= inr($qt['gst']) ?></td></tr><tr><td><b>Total</b></td><td class="r"><b style="font-size:16px"><?= inr($qt['total']) ?></b></td></tr></table>
<?php if ($qt['notes']) echo '<p><b>Notes:</b> ' . nl2br(h($qt['notes'])) . '</p>'; ?>
<p class="muted" style="margin-top:20px"><b>Terms:</b> <?= h(setting('quote_terms')) ?></p>
<p class="muted"><b>Payment plan:</b> <?= h(implode(' · ', array_map(fn($r) => (function ($p) { return $p[0] . ' ' . ($p[2] ?? '') . '% (' . ($p[1] ?? '') . ')'; })(array_map('trim', explode('|', $r))), explode(';', (string)setting('payment_milestones'))))) ?></p>
</body></html>
