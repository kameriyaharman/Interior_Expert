<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
$st = (string)($_GET['status'] ?? '');
$rows = $st ? all('SELECT q.*, p.code FROM quotations q LEFT JOIN projects p ON p.id=q.project_id WHERE q.status=? ORDER BY q.id DESC', [$st])
    : all('SELECT q.*, p.code FROM quotations q LEFT JOIN projects p ON p.id=q.project_id ORDER BY q.id DESC');
page_start('Quotations', 'quotations', count($rows) . ' quotations · GST ' . gst_percent() . '% · rates per ' . h(setting('measure_unit', 'sq ft')), '<a class="btn" href="quotation_edit.php">📐 + New quotation (measurement se)</a>');
echo '<div class="tabs">';
foreach (['' => 'All', 'draft' => 'Draft', 'sent' => 'Sent', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $v) echo '<a class="' . ($st === $k ? 'on' : '') . '" href="quotations.php' . ($k ? "?status=$k" : '') . '">' . $v . '</a>';
echo '</div><div class="tablewrap"><table><tr><th>Number</th><th>Customer</th><th>Version</th><th>Subtotal</th><th>Discount</th><th>GST</th><th>Total</th><th>Status</th><th>Project</th><th>Date</th><th></th></tr>';
foreach ($rows as $r)
    echo '<tr><td><a href="quotation_edit.php?id=' . $r['id'] . '"><b>' . h($r['number']) . '</b></a></td><td>' . h($r['customer_name']) . '</td><td>v' . (int)$r['version'] . '</td><td>' . inr($r['subtotal']) . '</td><td>' . inr($r['discount']) . '</td><td>' . inr($r['gst']) . '</td><td><b>' . inr($r['total']) . '</b></td><td>' . pill($r['status']) . '</td><td>' . ($r['project_id'] ? '<a href="project.php?id=' . $r['project_id'] . '">' . h($r['code']) . '</a>' : '') . '</td><td>' . h(d($r['created_at'])) . '</td><td class="nowrap"><a class="btn sm light" target="_blank" href="quote.php?id=' . $r['id'] . '">Print / PDF</a></td></tr>';
if (!$rows) echo '<tr><td colspan="11" class="muted">No quotations yet</td></tr>';
echo '</table></div>';
page_end();
