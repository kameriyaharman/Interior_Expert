<?php
declare(strict_types=1);

function h($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }

/** Indian number format: 566400 -> 5,66,400 */
function inr_num($n, int $dec = 0): string {
    $n = round((float)$n, $dec);
    $neg = $n < 0; $n = abs($n);
    $int = (string)floor($n);
    $frac = $dec ? substr(number_format($n - floor($n), $dec), 1) : '';
    if (strlen($int) > 3) {
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $int = $rest . ',' . $last3;
    }
    return ($neg ? '-' : '') . $int . $frac;
}
function inr($n): string { return '₹' . inr_num($n); }
/** ₹18.4 L style */
function inr_short($n): string {
    $n = (float)$n;
    if (abs($n) >= 10000000) return '₹' . rtrim(rtrim(number_format($n / 10000000, 2), '0'), '.') . ' Cr';
    if (abs($n) >= 100000) return '₹' . rtrim(rtrim(number_format($n / 100000, 1), '0'), '.') . ' L';
    if (abs($n) >= 1000) return '₹' . rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'k';
    return inr($n);
}
function d($date, string $fmt = 'd M Y'): string { return $date ? date($fmt, strtotime((string)$date)) : ''; }

function base_url(): string {
    $b = $GLOBALS['IE_CONFIG']['base_url'];
    if ($b) return $b;
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $dir = preg_replace('#/(api|pages)$#', '', $dir);
    return "$proto://$host$dir";
}
function upload_url(?string $path): ?string {
    if (!$path) return null;
    if (preg_match('#^https?://#', $path)) return $path;
    return base_url() . '/uploads/' . ltrim($path, '/');
}

/** Save an uploaded file (images/PDF only). Returns relative path inside uploads/ or null. */
function save_upload(array $file, string $sub = 'misc'): ?string {
    if (empty($file['tmp_name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 15 * 1024 * 1024) return null;
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'pdf', 'm4a', 'mp3', 'aac'];
    if (!in_array($ext, $allowed, true)) {
        $mime = function_exists('mime_content_type') ? (string)@mime_content_type($file['tmp_name']) : '';
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        if (!isset($map[$mime])) return null;
        $ext = $map[$mime];
    }
    $sub = preg_replace('/[^a-z0-9_-]/', '', $sub) ?: 'misc';
    $dir = IE_ROOT . '/uploads/' . $sub . '/' . date('Y/m');
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = "$dir/$name";
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        if (!@rename($file['tmp_name'], $dest)) return null;
    }
    return $sub . '/' . date('Y/m') . '/' . $name;
}

/** Normalise $_FILES['x'] (single or multiple) into a list of files. */
function files_list(string $field): array {
    if (empty($_FILES[$field])) return [];
    $f = $_FILES[$field];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function gst_percent(): float { return (float)setting('gst_percent', '18'); }

/** Recalculate quotation totals from items. */
function recalc_quotation(int $qid): void {
    $sub = (float)val('SELECT COALESCE(SUM(amount),0) FROM quotation_items WHERE quotation_id=?', [$qid]);
    $q = one('SELECT discount, gst_percent FROM quotations WHERE id=?', [$qid]);
    $taxable = max(0, $sub - (float)$q['discount']);
    $gst = round($taxable * (float)$q['gst_percent'] / 100);
    q('UPDATE quotations SET subtotal=?, gst=?, total=? WHERE id=?', [$sub, $gst, round($taxable + $gst), $qid]);
}

function next_quote_number(): string {
    $n = (int)val('SELECT COUNT(*) FROM quotations') + 1;
    return 'IE/Q/' . date('Y') . '/' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}
function next_project_code(): string {
    $n = (int)val('SELECT COALESCE(MAX(id),0) FROM projects') + 101;
    return 'IE-P-' . $n;
}

/** Create payment milestones for a project from the template in settings (e.g. "Booking:10:On approval|...") */
function create_milestones(int $projectId, float $value): void {
    $tpl = setting('payment_milestones', 'Booking|On approval|10;Design + material|Before production|50;Installation|After carpentry|30;Handover|On handover|10');
    $i = 0;
    foreach (explode(';', $tpl) as $row) {
        $p = array_map('trim', explode('|', $row));
        if (count($p) < 3) continue;
        insert('payment_milestones', ['project_id' => $projectId, 'name' => $p[0], 'note' => $p[1], 'percent' => (float)$p[2],
            'amount' => round($value * (float)$p[2] / 100), 'status' => $i === 0 ? 'due' : 'upcoming', 'sort' => $i++]);
    }
}
function create_default_stages(int $projectId): void {
    $tpl = setting('project_stages', 'Design approved;Civil & electrical;False ceiling;Carpentry;Kitchen install;Painting & cleaning;Handover');
    $i = 0;
    foreach (explode(';', $tpl) as $s) if (trim($s) !== '') insert('project_stages', ['project_id' => $projectId, 'name' => trim($s), 'sort' => $i++]);
}
function create_default_warranties(int $projectId): void {
    $tpl = setting('warranty_template', 'Modular kitchen|10;Wardrobes|10;Hardware|5;Workmanship|1');
    foreach (explode(';', $tpl) as $row) {
        $p = array_map('trim', explode('|', $row));
        if (count($p) === 2) insert('warranties', ['project_id' => $projectId, 'item' => $p[0], 'years' => (int)$p[1]]);
    }
}

/** Create a project (with stages, payment plan, warranty) from an approved quotation. */
function project_from_quotation(int $qid): int {
    $q = one('SELECT * FROM quotations WHERE id=?', [$qid]);
    if (!$q) return 0;
    if ($q['project_id']) return (int)$q['project_id'];
    $lead = $q['lead_id'] ? one('SELECT * FROM leads WHERE id=?', [$q['lead_id']]) : null;
    $pid = insert('projects', [
        'code' => next_project_code(),
        'customer_id' => $q['customer_id'] ?: ($lead['customer_id'] ?? null),
        'lead_id' => $q['lead_id'],
        'title' => implode(' · ', array_filter([$q['customer_name'] ?: ($lead['name'] ?? 'Project'), $lead['home_type'] ?? null])),
        'address' => $lead['property'] ?? null,
        'home_type' => $lead['home_type'] ?? null,
        'contract_value' => $q['total'],
        'status' => 'design', 'stage' => 'Design',
        'start_date' => date('Y-m-d'),
    ]);
    q('UPDATE quotations SET project_id=? WHERE id=?', [$pid, $qid]);
    if ($q['lead_id']) q("UPDATE leads SET status='won' WHERE id=?", [$q['lead_id']]);
    create_default_stages($pid);
    create_milestones($pid, (float)$q['total']);
    create_default_warranties($pid);
    return $pid;
}

/** Project money summary: received, balance, costs, profit, margin. */
function project_pnl(int $pid): array {
    $p = one('SELECT contract_value FROM projects WHERE id=?', [$pid]);
    $value = (float)($p['contract_value'] ?? 0);
    $gstp = gst_percent();
    $exGst = $value / (1 + $gstp / 100);
    $received = (float)val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE project_id=? AND status='paid'", [$pid]);
    $costs = [];
    foreach (all('SELECT category, SUM(amount) amt FROM expenses WHERE project_id=? GROUP BY category', [$pid]) as $r) $costs[$r['category']] = (float)$r['amt'];
    $labour = (float)val('SELECT COALESCE(SUM(wage),0) FROM attendance WHERE project_id=?', [$pid]);
    $costs['labour'] = ($costs['labour'] ?? 0) + $labour;
    $totalCost = array_sum($costs);
    $profit = $exGst - $totalCost;
    return [
        'contract_value' => $value, 'contract_ex_gst' => round($exGst), 'received' => $received, 'balance' => $value - $received,
        'costs' => $costs, 'total_cost' => $totalCost, 'profit' => round($profit), 'margin' => $exGst > 0 ? round($profit / $exGst * 100, 1) : 0,
    ];
}

/** Cost estimator using rate list items tagged with est_key and per-home-type areas from settings. */
function estimate(string $homeType, array $needs, string $tier): array {
    $tier = in_array($tier, ['essential', 'premium', 'luxury'], true) ? $tier : 'premium';
    $lines = []; $min = 0; $max = 0;
    foreach ($needs as $need) {
        $need = preg_replace('/[^a-z_]/', '', strtolower((string)$need));
        $areas = setting('est_area_' . $need);
        if (!$areas) continue;
        $area = 0;
        foreach (explode(',', $areas) as $pair) {
            [$k, $v] = array_pad(explode(':', $pair), 2, '0');
            if (strcasecmp(trim($k), $homeType) === 0) $area = (float)$v;
        }
        if ($area <= 0) continue;
        $item = one("SELECT * FROM rate_items WHERE est_key=? AND tier=? AND active=1 AND rate>0 ORDER BY sort LIMIT 1", [$need, $tier])
            ?? one("SELECT * FROM rate_items WHERE est_key=? AND active=1 AND rate>0 ORDER BY FIELD(tier,'premium','essential','luxury'), sort LIMIT 1", [$need]);
        if (!$item) continue;
        $lo = $area * (float)$item['rate'];
        $hi = $area * (float)($item['rate_max'] ?: $item['rate']);
        $lines[] = ['need' => $need, 'item' => $item['name'], 'area_sqft' => $area, 'rate' => (float)$item['rate'], 'rate_max' => (float)($item['rate_max'] ?: $item['rate']), 'amount_min' => round($lo), 'amount_max' => round($hi)];
        $min += $lo; $max += $hi;
    }
    $spread = (float)setting('est_spread_percent', '10') / 100;
    $min = round($min * (1 - $spread) / 1000) * 1000;
    $max = round($max * (1 + $spread) / 1000) * 1000;
    return ['home_type' => $homeType, 'tier' => $tier, 'lines' => $lines, 'min' => $min, 'max' => $max,
        'label' => $max ? (inr_short($min) . ' – ' . inr_short($max)) : 'On request', 'note' => 'Approx, GST extra. Exact quote after free site visit.'];
}
