<?php
/**
 * Interior Expert — JSON API for the React Native app.
 * URL: /api/<route>  (via .htaccess)  or  /api/index.php?r=<route>
 * Auth: "Authorization: Bearer <token>" from POST /api/auth/verify
 */
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }

require dirname(__DIR__) . '/lib/bootstrap.php';

// ---------- helpers ----------
function out($data, int $code = 200): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function fail(string $msg, int $code = 400): void { out(['error' => $msg], $code); }
function input(): array {
    static $in = null;
    if ($in !== null) return $in;
    $in = $_POST;
    $raw = file_get_contents('php://input');
    if ($raw && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $j = json_decode($raw, true);
        if (is_array($j)) $in = array_merge($in, $j);
    }
    return $in;
}
function in(string $k, $default = null) { $v = input()[$k] ?? $default; return is_string($v) ? trim($v) : $v; }
function need_user(): array { $u = api_user(); if (!$u) fail('Please login again', 401); return $u; }
function is_team(array $u): bool { return in_array($u['role'], ['designer', 'supervisor', 'owner', 'admin'], true); }
function is_boss(array $u): bool { return in_array($u['role'], ['owner', 'admin'], true); }
function need_team(): array { $u = need_user(); if (!is_team($u)) fail('Not allowed', 403); return $u; }
function need_owner(): array { $u = need_user(); if (!is_boss($u)) fail('Owner only', 403); return $u; }
function norm_phone(string $p): string { $p = preg_replace('/\D/', '', $p); return strlen($p) > 10 ? substr($p, -10) : $p; }
function user_out(array $u): array { return ['id' => (int)$u['id'], 'name' => $u['name'], 'phone' => $u['phone'], 'role' => $u['role'], 'city' => $u['city'],
    'app' => $u['role'] === 'customer' ? 'customer' : (is_boss($u) ? 'owner' : 'team')]; }
function design_out(array $d): array {
    return ['id' => (int)$d['id'], 'title' => $d['title'], 'room_type' => $d['room_type'], 'size_text' => $d['size_text'], 'material' => $d['material'], 'finish' => $d['finish'],
        'hardware' => $d['hardware'], 'cost_min' => (float)$d['cost_min'], 'cost_max' => (float)$d['cost_max'], 'delivery' => $d['delivery'], 'image' => upload_url($d['image']),
        'cost_label' => $d['cost_min'] ? (inr_short($d['cost_min']) . ($d['cost_max'] ? ' – ' . inr_short($d['cost_max']) : '')) : null,
        'from_label' => $d['cost_min'] ? 'from ' . inr_short($d['cost_min']) : null];
}
/** Can user see project? */
function project_access(array $u, int $pid): array {
    $p = one('SELECT p.*, c.name customer_name, c.phone customer_phone, s.name supervisor_name, dz.name designer_name FROM projects p
        LEFT JOIN users c ON c.id=p.customer_id LEFT JOIN users s ON s.id=p.supervisor_id LEFT JOIN users dz ON dz.id=p.designer_id WHERE p.id=?', [$pid]);
    if (!$p) fail('Project not found', 404);
    $ok = is_boss($u) || (int)$p['customer_id'] === (int)$u['id'] || (int)$p['supervisor_id'] === (int)$u['id'] || (int)$p['designer_id'] === (int)$u['id'];
    if (!$ok) fail('Not allowed', 403);
    return $p;
}
function project_card(array $p): array {
    $delayDays = 0;
    if ($p['handover_date'] && !in_array($p['status'], ['completed', 'handover'], true)) {
        $late = one("SELECT MIN(due_date) d FROM project_stages WHERE project_id=? AND status<>'done' AND due_date < CURDATE()", [$p['id']]);
        if ($late && $late['d']) $delayDays = (int)floor((time() - strtotime($late['d'])) / 86400);
    }
    return ['id' => (int)$p['id'], 'code' => $p['code'], 'title' => $p['title'], 'address' => $p['address'], 'home_type' => $p['home_type'],
        'status' => $p['status'], 'stage' => $p['stage'], 'progress' => (int)$p['progress'], 'contract_value' => (float)$p['contract_value'],
        'handover_date' => $p['handover_date'], 'handover_label' => d($p['handover_date'], 'd M Y'), 'customer_name' => $p['customer_name'] ?? null,
        'supervisor_name' => $p['supervisor_name'] ?? null, 'delay_days' => $delayDays];
}
function photos_for_updates(array $ids): array {
    if (!$ids) return [];
    $in = implode(',', array_map('intval', $ids));
    $map = [];
    foreach (all("SELECT update_id, path FROM update_photos WHERE update_id IN ($in)") as $r) $map[$r['update_id']][] = upload_url($r['path']);
    return $map;
}

// ---------- routing ----------
$route = $_GET['r'] ?? ($_SERVER['PATH_INFO'] ?? '');
if ($route === '') {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#/api/(.*)$#', $uri, $m)) $route = $m[1];
}
$route = trim((string)$route, '/');
$route = preg_replace('#^index\.php/?#', '', $route);
$method = $_SERVER['REQUEST_METHOD'];
$seg = $route === '' ? [] : explode('/', $route);
$id = 0;
foreach ($seg as $sg) if (ctype_digit($sg)) { $id = (int)$sg; break; }
$key = $method . ' ' . preg_replace('#/\d+#', '/{id}', $route);

try {
switch ($key) {

// ===== public =====
case 'GET ':
case 'GET health':
    out(['ok' => true, 'name' => 'Interior Expert API', 'time' => date('c')]);

case 'GET config':
    out([
        'company_name' => setting('company_name'), 'tagline' => setting('tagline'), 'city' => setting('city'),
        'phone' => setting('company_phone'), 'whatsapp' => setting('company_whatsapp'), 'offer_text' => setting('offer_text'),
        'gst_percent' => gst_percent(), 'measure_unit' => setting('measure_unit', 'sq ft'), 'upi_id' => setting('upi_id'),
        'referral_reward' => (float)setting('referral_reward', '5000'), 'visit_slots' => array_map('trim', explode(',', (string)setting('visit_slots', ''))),
        'otp_demo' => setting('otp_demo') === '1', 'quote_terms' => setting('quote_terms'),
    ]);

case 'POST auth/otp':
    $phone = norm_phone((string)in('phone', ''));
    if (strlen($phone) !== 10) fail('Enter a valid 10-digit mobile number');
    $demo = setting('otp_demo') === '1';
    $code = $demo ? (string)setting('otp_demo_code', '1234') : (string)random_int(1000, 9999);
    q('REPLACE INTO otps (phone, code, expires_at) VALUES (?,?,?)', [$phone, password_hash($code, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + 600)]);
    // TODO: when an SMS provider (MSG91 / Fast2SMS) is added, send $code here when !$demo.
    out(['sent' => true, 'demo' => $demo, 'hint' => $demo ? "Demo mode: use OTP $code" : null]);

case 'POST auth/verify':
    $phone = norm_phone((string)in('phone', ''));
    $code = (string)in('code', '');
    $row = one('SELECT * FROM otps WHERE phone=?', [$phone]);
    if (!$row || strtotime($row['expires_at']) < time() || !password_verify($code, $row['code'])) fail('Wrong or expired OTP');
    q('DELETE FROM otps WHERE phone=?', [$phone]);
    $u = one('SELECT * FROM users WHERE phone=?', [$phone]);
    if (!$u) {
        $uid = insert('users', ['name' => (string)in('name', ''), 'phone' => $phone, 'role' => 'customer', 'city' => setting('city')]);
        $u = one('SELECT * FROM users WHERE id=?', [$uid]);
    }
    if (!$u['active']) fail('Account disabled. Please call the office.', 403);
    out(['token' => issue_token((int)$u['id']), 'user' => user_out($u)]);

case 'GET designs':
    $room = (string)($_GET['room'] ?? '');
    $rows = $room && $room !== 'all' ? all('SELECT * FROM designs WHERE published=1 AND room_type=? ORDER BY id DESC', [$room]) : all('SELECT * FROM designs WHERE published=1 ORDER BY id DESC');
    out(['count' => count($rows), 'designs' => array_map('design_out', $rows)]);

case 'GET designs/{id}':
    $dz = one('SELECT * FROM designs WHERE id=? AND published=1', [$id]);
    if (!$dz) fail('Design not found', 404);
    $o = design_out($dz);
    $u = api_user();
    $o['saved'] = $u ? (bool)val('SELECT 1 FROM saved_designs WHERE user_id=? AND design_id=?', [$u['id'], $id]) : false;
    out($o);

case 'GET rates':
    $rows = all('SELECT id, category, name, tier, unit, rate, rate_max, description, needs_confirmation FROM rate_items WHERE active=1 ORDER BY sort, id');
    foreach ($rows as &$r) { $r['rate'] = (float)$r['rate']; $r['rate_max'] = $r['rate_max'] !== null ? (float)$r['rate_max'] : null; $r['id'] = (int)$r['id']; }
    out(['gst_percent' => gst_percent(), 'unit' => setting('measure_unit', 'sq ft'), 'items' => $rows]);

case 'POST self-quote':
    // Customer builds their own quotation from measurements. Rates always come from the rate list (server side).
    // Creates a lead (name + mobile) for the office and returns the full quotation to show in the app.
    $u = api_user();
    $name = trim((string)in('name', $u['name'] ?? ''));
    $phone = norm_phone((string)in('phone', $u['phone'] ?? ''));
    if ($name === '' || strlen($phone) !== 10) fail('Enter your name and 10-digit mobile number');
    $lines = [];
    foreach ((array)in('items', []) as $it) {
        $ri = one('SELECT * FROM rate_items WHERE id=? AND active=1', [(int)($it['rate_item_id'] ?? 0)]);
        if (!$ri) continue;
        $L = max(0, (float)($it['length_ft'] ?? 0)); $W = max(0, (float)($it['width_ft'] ?? 0));
        $qty = ($L && $W) ? round($L * $W, 2) : max(0, (float)($it['qty'] ?? 0));
        if ($qty <= 0 || $qty > 100000) continue;
        $lines[] = ['room' => mb_substr(trim((string)($it['room'] ?? '')), 0, 80) ?: $ri['category'], 'description' => $ri['name'], 'rate_item_id' => (int)$ri['id'],
            'length_ft' => $L ?: null, 'width_ft' => $W ?: null, 'qty' => $qty, 'unit' => $ri['unit'], 'rate' => (float)$ri['rate'], 'rate_max' => $ri['rate_max'] !== null ? (float)$ri['rate_max'] : null];
    }
    if (!$lines) fail('Add at least one item with measurement');
    $custId = $u['id'] ?? (one('SELECT id FROM users WHERE phone=?', [$phone])['id'] ?? null);
    if ($u && !$u['name']) update('users', ['name' => $name], (int)$u['id']);
    $rooms = implode(', ', array_unique(array_column($lines, 'room')));
    $lead = one("SELECT * FROM leads WHERE phone=? AND status IN ('new','follow_up') AND created_at >= NOW() - INTERVAL 7 DAY ORDER BY id DESC LIMIT 1", [$phone]);
    $leadId = $lead ? (int)$lead['id'] : insert('leads', ['name' => $name, 'phone' => $phone, 'customer_id' => $custId, 'property' => in('property') ?: null,
        'needs' => mb_substr($rooms, 0, 250), 'source' => 'app', 'status' => 'new']);
    $qid = insert('quotations', ['number' => next_quote_number(), 'lead_id' => $leadId, 'customer_id' => $custId, 'customer_name' => $name, 'discount' => 0,
        'gst_percent' => gst_percent(), 'status' => 'draft', 'notes' => 'Self-quotation made by customer in app. Approx — final after free site visit.']);
    $hasRange = false;
    foreach ($lines as $l) {
        if ($l['rate_max']) $hasRange = true;
        unset($l['rate_max']);
        insert('quotation_items', ['quotation_id' => $qid, 'amount' => round($l['qty'] * $l['rate'])] + $l);
    }
    recalc_quotation($qid);
    $q = one('SELECT * FROM quotations WHERE id=?', [$qid]);
    q('UPDATE leads SET notes=CONCAT(COALESCE(notes,""), ?) WHERE id=?', [($lead ? "\n" : '') . 'Self-quotation ' . $q['number'] . ' · ' . inr($q['total']) . ' (' . $rooms . ')', $leadId]);
    $q['items'] = all('SELECT room, description, length_ft, width_ft, qty, unit, rate, amount FROM quotation_items WHERE quotation_id=? ORDER BY id', [$qid]);
    $q['terms'] = setting('quote_terms');
    $q['note'] = 'Approx quotation, GST ' . (float)$q['gst_percent'] . '% included. Final amount after free site measurement.' . ($hasRange ? ' Luxury paint shown at lowest rate.' : '');
    $q['pdf_url'] = base_url() . '/quote.php?id=' . $qid . '&k=' . substr(hash('sha256', $qid . ($q['created_at'] ?? '')), 0, 16);
    out($q);

case 'POST estimate':
    $needs = in('needs', []);
    if (is_string($needs)) $needs = array_filter(explode(',', $needs));
    out(estimate((string)in('home_type', '2BHK'), (array)$needs, (string)in('tier', 'premium')));

// ===== any logged-in user =====
case 'GET me':
    out(['user' => user_out(need_user())]);

case 'POST me':
    $u = need_user();
    update('users', array_filter(['name' => in('name'), 'city' => in('city')], fn($v) => $v !== null), (int)$u['id']);
    out(['user' => user_out(one('SELECT * FROM users WHERE id=?', [$u['id']]))]);

case 'POST auth/logout':
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+([a-f0-9]{64})/i', $hdr, $m)) q('DELETE FROM api_tokens WHERE token=?', [strtolower($m[1])]);
    out(['ok' => true]);

case 'POST designs/{id}/save':
    $u = need_user();
    if (val('SELECT 1 FROM saved_designs WHERE user_id=? AND design_id=?', [$u['id'], $id])) { q('DELETE FROM saved_designs WHERE user_id=? AND design_id=?', [$u['id'], $id]); out(['saved' => false]); }
    insert('saved_designs', ['user_id' => $u['id'], 'design_id' => $id]);
    out(['saved' => true]);

case 'POST designs/{id}/interest':
    $u = need_user();
    $dz = one('SELECT title FROM designs WHERE id=?', [$id]);
    insert('leads', ['name' => $u['name'] ?: 'App user', 'phone' => $u['phone'], 'customer_id' => $u['id'], 'source' => 'app', 'status' => 'new', 'notes' => 'Wants this design: ' . ($dz['title'] ?? "#$id")]);
    out(['ok' => true, 'message' => 'Thanks! Our designer will call you shortly.']);

// ----- customer: site visit booking -----
case 'POST visits':
    $u = need_user();
    $address = (string)in('address', '');
    $date = (string)in('visit_date', '');
    if ($address === '' || !strtotime($date)) fail('Property address and date are required');
    $plan = null;
    foreach (files_list('floor_plan') as $f) $plan = save_upload($f, 'floorplans');
    if (in('name') && !$u['name']) update('users', ['name' => in('name')], (int)$u['id']);
    $est = in('estimate');
    $leadId = insert('leads', ['name' => in('name') ?: ($u['name'] ?: 'App user'), 'phone' => $u['phone'], 'customer_id' => $u['id'], 'property' => $address,
        'home_type' => in('home_type'), 'needs' => is_array(in('needs')) ? implode(',', in('needs')) : in('needs'), 'source' => 'app', 'status' => 'visit_fixed',
        'budget_min' => in('budget_min') ?: null, 'budget_max' => in('budget_max') ?: null, 'notes' => $est ? "Estimator: $est" : null]);
    $vid = insert('site_visits', ['lead_id' => $leadId, 'customer_id' => $u['id'], 'address' => $address, 'visit_date' => date('Y-m-d', strtotime($date)),
        'visit_time' => in('visit_time'), 'floor_plan' => $plan, 'notes' => in('notes')]);
    out(['ok' => true, 'visit_id' => $vid, 'message' => 'Site visit booked. Our team will call to confirm.']);

case 'GET visits':
    $u = need_user();
    $rows = is_team($u)
        ? all('SELECT v.*, l.name lead_name, l.phone lead_phone, l.home_type FROM site_visits v LEFT JOIN leads l ON l.id=v.lead_id WHERE (? OR v.assigned_to=?) ORDER BY v.visit_date DESC LIMIT 100', [is_boss($u) ? 1 : 0, $u['id']])
        : all('SELECT * FROM site_visits WHERE customer_id=? ORDER BY visit_date DESC', [$u['id']]);
    foreach ($rows as &$r) { $r['floor_plan'] = upload_url($r['floor_plan']); $r['date_label'] = d($r['visit_date'], 'D, d M'); }
    out(['visits' => $rows]);

// ----- projects (customer / team / owner) -----
case 'GET my/projects':
    $u = need_user();
    if (is_boss($u)) $rows = all('SELECT p.*, c.name customer_name, s.name supervisor_name FROM projects p LEFT JOIN users c ON c.id=p.customer_id LEFT JOIN users s ON s.id=p.supervisor_id ORDER BY FIELD(p.status,"running","snag","design","handover","on_hold","completed"), p.id DESC');
    elseif (is_team($u)) $rows = all('SELECT p.*, c.name customer_name, s.name supervisor_name FROM projects p LEFT JOIN users c ON c.id=p.customer_id LEFT JOIN users s ON s.id=p.supervisor_id WHERE p.supervisor_id=? OR p.designer_id=? ORDER BY p.id DESC', [$u['id'], $u['id']]);
    else $rows = all('SELECT p.*, s.name supervisor_name FROM projects p LEFT JOIN users s ON s.id=p.supervisor_id WHERE p.customer_id=? ORDER BY p.id DESC', [$u['id']]);
    out(['projects' => array_map('project_card', $rows)]);

case 'GET projects/{id}':
    $u = need_user();
    $p = project_access($u, $id);
    $card = project_card($p);
    $card['stages'] = array_map(fn($s) => ['id' => (int)$s['id'], 'name' => $s['name'], 'status' => $s['status'], 'date_label' => d($s['due_date'], 'd M')],
        all('SELECT * FROM project_stages WHERE project_id=? ORDER BY sort, id', [$id]));
    $ups = all('SELECT su.*, us.name user_name FROM site_updates su LEFT JOIN users us ON us.id=su.user_id WHERE su.project_id=? ORDER BY su.created_at DESC LIMIT 50', [$id]);
    $ph = photos_for_updates(array_column($ups, 'id'));
    $card['updates'] = array_map(fn($x) => ['id' => (int)$x['id'], 'text' => $x['text'], 'stage' => $x['stage'], 'progress' => $x['progress'] !== null ? (int)$x['progress'] : null,
        'by' => $x['user_name'], 'when' => d($x['created_at'], 'd M, g:i A'), 'photos' => $ph[$x['id']] ?? []], $ups);
    $ms = all('SELECT * FROM payment_milestones WHERE project_id=? ORDER BY sort, id', [$id]);
    $paid = array_sum(array_map(fn($m) => $m['status'] === 'paid' ? (float)$m['amount'] : 0, $ms));
    $card['payments'] = ['total' => (float)$p['contract_value'], 'paid' => $paid, 'balance' => (float)$p['contract_value'] - $paid, 'upi_id' => setting('upi_id'),
        'milestones' => array_map(fn($m) => ['id' => (int)$m['id'], 'name' => $m['name'] . ($m['percent'] ? ' ' . rtrim(rtrim((string)$m['percent'], '0'), '.') . '%' : ''), 'note' => $m['note'],
            'amount' => (float)$m['amount'], 'status' => $m['status'], 'due_label' => d($m['due_date'], 'd M'), 'paid_label' => d($m['paid_at'], 'd M'), 'reference' => $m['reference']], $ms)];
    $card['designs3d'] = array_map(function ($x) {
        $x['image'] = upload_url($x['image']); $x['id'] = (int)$x['id'];
        $x['comments'] = all('SELECT dc.comment, dc.created_at, us.name, us.role FROM design_comments dc LEFT JOIN users us ON us.id=dc.user_id WHERE dc.project_design_id=? ORDER BY dc.id', [$x['id']]);
        return $x;
    }, all('SELECT * FROM project_designs WHERE project_id=? ORDER BY id DESC', [$id]));
    $card['quotations'] = all("SELECT id, number, version, total, status, signed_at FROM quotations WHERE project_id=? OR (project_id IS NULL AND customer_id=? AND status IN ('sent','approved')) ORDER BY id DESC", [$id, $p['customer_id'] ?? 0]);
    $card['warranties'] = all('SELECT item, years FROM warranties WHERE project_id=?', [$id]);
    $card['snags'] = all('SELECT id, title, status FROM snags WHERE project_id=? ORDER BY status, id', [$id]);
    $card['customer_phone'] = $p['customer_phone'];
    $card['designer_name'] = $p['designer_name'];
    if (is_boss($u)) $card['pnl'] = project_pnl($id);
    out($card);

case 'POST designs3d/{id}/approve':
case 'POST designs3d/{id}/changes':
case 'POST designs3d/{id}/comment':
    $u = need_user();
    $x = one('SELECT * FROM project_designs WHERE id=?', [$id]);
    if (!$x) fail('Not found', 404);
    project_access($u, (int)$x['project_id']);
    $action = $seg[2];
    if ($action === 'approve') update('project_designs', ['status' => 'approved'], $id);
    if ($action === 'changes') update('project_designs', ['status' => 'changes'], $id);
    if (in('comment')) insert('design_comments', ['project_design_id' => $id, 'user_id' => $u['id'], 'comment' => (string)in('comment')]);
    out(['ok' => true]);

case 'GET quotations/{id}':
    $u = need_user();
    $qt = one('SELECT * FROM quotations WHERE id=?', [$id]);
    if (!$qt) fail('Not found', 404);
    if (!is_team($u) && (int)$qt['customer_id'] !== (int)$u['id']) fail('Not allowed', 403);
    $qt['items'] = all('SELECT room, description, length_ft, width_ft, qty, unit, rate, amount FROM quotation_items WHERE quotation_id=? ORDER BY id', [$id]);
    $qt['terms'] = setting('quote_terms');
    $qt['pdf_url'] = base_url() . '/quote.php?id=' . $id . '&k=' . substr(hash('sha256', $id . ($qt['created_at'] ?? '')), 0, 16);
    out($qt);

case 'POST quotations/{id}/sign':
    $u = need_user();
    $qt = one('SELECT * FROM quotations WHERE id=?', [$id]);
    if (!$qt || (int)$qt['customer_id'] !== (int)$u['id']) fail('Not allowed', 403);
    $name = (string)in('name', '');
    if ($name === '') fail('Type your full name to sign');
    q("UPDATE quotations SET status='approved', signed_name=?, signed_at=NOW() WHERE id=?", [$name, $id]);
    $pid = project_from_quotation($id);
    out(['ok' => true, 'project_id' => $pid]);

case 'POST payments/{id}/pay':
    $u = need_user();
    $m = one('SELECT * FROM payment_milestones WHERE id=?', [$id]);
    if (!$m) fail('Not found', 404);
    project_access($u, (int)$m['project_id']);
    $ref = (string)in('reference', '');
    if ($ref === '') fail('Enter the UPI transaction / UTR number');
    update('payment_milestones', ['reference' => $ref, 'method' => in('method', 'UPI')], $id);
    out(['ok' => true, 'message' => 'Thanks! Payment will be confirmed by our office shortly.']);

case 'POST service-requests':
    $u = need_user();
    $photo = null;
    foreach (files_list('photo') as $f) $photo = save_upload($f, 'service');
    $pid = (int)in('project_id', 0) ?: null;
    if ($pid) project_access($u, $pid);
    $sid = insert('service_requests', ['project_id' => $pid, 'customer_id' => $u['id'], 'issue' => (string)in('issue', 'Other'), 'description' => in('description'), 'photo' => $photo]);
    out(['ok' => true, 'id' => $sid, 'message' => 'Service request raised. We will call you within 24 hours.']);

case 'GET service-requests':
    $u = need_user();
    $rows = is_team($u) ? all('SELECT sr.*, us.name customer_name FROM service_requests sr LEFT JOIN users us ON us.id=sr.customer_id ORDER BY sr.id DESC LIMIT 100')
        : all('SELECT * FROM service_requests WHERE customer_id=? ORDER BY id DESC', [$u['id']]);
    foreach ($rows as &$r) $r['photo'] = upload_url($r['photo']);
    out(['requests' => $rows]);

case 'POST reviews':
    $u = need_user();
    $rating = max(1, min(5, (int)in('rating', 5)));
    insert('reviews', ['project_id' => (int)in('project_id', 0) ?: null, 'customer_id' => $u['id'], 'rating' => $rating, 'comment' => in('comment')]);
    out(['ok' => true]);

case 'POST referrals':
    $u = need_user();
    $phone = norm_phone((string)in('phone', ''));
    if (!in('name') || strlen($phone) !== 10) fail('Friend name and 10-digit mobile are required');
    insert('referrals', ['customer_id' => $u['id'], 'name' => (string)in('name'), 'phone' => $phone]);
    insert('leads', ['name' => (string)in('name'), 'phone' => $phone, 'source' => 'referral', 'status' => 'new', 'notes' => 'Referred by ' . ($u['name'] ?: $u['phone'])]);
    out(['ok' => true, 'message' => 'Thanks! You get ' . inr((float)setting('referral_reward', '5000')) . ' when they book.']);

// ===== team app =====
case 'GET team/today':
    $u = need_team();
    $all = is_boss($u) ? 1 : 0;
    $visits = all('SELECT v.*, l.name lead_name, l.phone lead_phone, l.home_type FROM site_visits v LEFT JOIN leads l ON l.id=v.lead_id
        WHERE v.status="scheduled" AND v.visit_date<=CURDATE() + INTERVAL 1 DAY AND (? OR v.assigned_to=?) ORDER BY v.visit_date, v.visit_time', [$all, $u['id']]);
    foreach ($visits as &$v) { $v['floor_plan'] = upload_url($v['floor_plan']); $v['date_label'] = d($v['visit_date'], 'D, d M'); }
    $sites = all('SELECT p.*, c.name customer_name, s.name supervisor_name FROM projects p LEFT JOIN users c ON c.id=p.customer_id LEFT JOIN users s ON s.id=p.supervisor_id
        WHERE p.status IN ("running","snag","design") AND (? OR p.supervisor_id=? OR p.designer_id=?) ORDER BY p.id DESC', [$all, $u['id'], $u['id']]);
    $sites = array_map(function ($p) {
        $c = project_card($p);
        $c['workers_today'] = (int)val("SELECT COUNT(*) FROM attendance WHERE project_id=? AND work_date=CURDATE() AND status<>'absent'", [$p['id']]);
        return $c;
    }, $sites);
    out(['user' => user_out($u), 'visits' => $visits, 'sites' => $sites]);

case 'POST visits/{id}/done':
    need_team();
    q("UPDATE site_visits SET status='done' WHERE id=?", [$id]);
    out(['ok' => true]);

case 'GET measurements':
    need_team();
    $rows = !empty($_GET['visit_id']) ? all('SELECT * FROM measurements WHERE visit_id=? ORDER BY id', [(int)$_GET['visit_id']])
        : all('SELECT * FROM measurements WHERE project_id=? ORDER BY id', [(int)($_GET['project_id'] ?? 0)]);
    foreach ($rows as &$r) $r['photo'] = upload_url($r['photo']);
    out(['measurements' => $rows, 'total_sqft' => array_sum(array_map(fn($r) => (float)$r['area_sqft'], $rows))]);

case 'POST measurements':
    $u = need_team();
    $L = (float)in('length_ft', 0); $W = (float)in('width_ft', 0);
    $photo = null;
    foreach (files_list('photo') as $f) $photo = save_upload($f, 'measurements');
    $mid = insert('measurements', ['visit_id' => (int)in('visit_id', 0) ?: null, 'project_id' => (int)in('project_id', 0) ?: null, 'room' => (string)in('room', 'Room'),
        'label' => (string)in('label', 'Wall'), 'length_ft' => $L ?: null, 'width_ft' => $W ?: null, 'area_sqft' => ($L && $W) ? round($L * $W, 2) : ($L ?: null),
        'notes' => in('notes'), 'photo' => $photo, 'created_by' => $u['id']]);
    out(['ok' => true, 'id' => $mid]);

case 'POST projects/{id}/updates':
    $u = need_team();
    project_access($u, $id);
    $prog = in('progress');
    $uid = insert('site_updates', ['project_id' => $id, 'user_id' => $u['id'], 'stage' => in('stage'), 'progress' => $prog !== null && $prog !== '' ? (int)$prog : null, 'text' => in('text')]);
    $n = 0;
    foreach (files_list('photos') as $f) if ($pth = save_upload($f, 'site')) { insert('update_photos', ['update_id' => $uid, 'path' => $pth]); $n++; }
    $set = [];
    if ($prog !== null && $prog !== '') $set['progress'] = max(0, min(100, (int)$prog));
    if (in('stage')) $set['stage'] = in('stage');
    if ($set) update('projects', $set, $id);
    out(['ok' => true, 'id' => $uid, 'photos' => $n, 'message' => 'Update posted. Customer can see it now.']);

case 'POST stages/{id}':
    $u = need_team();
    $s = one('SELECT * FROM project_stages WHERE id=?', [$id]);
    if (!$s) fail('Not found', 404);
    project_access($u, (int)$s['project_id']);
    update('project_stages', ['status' => in('status', 'done')], $id);
    out(['ok' => true]);

case 'GET materials':
    $u = need_team();
    $pid = (int)($_GET['project_id'] ?? 0);
    $rows = all('SELECT m.*, v.name vendor_name, p.title project_title, us.name requested_by_name FROM material_requests m LEFT JOIN vendors v ON v.id=m.vendor_id
        LEFT JOIN projects p ON p.id=m.project_id LEFT JOIN users us ON us.id=m.requested_by WHERE (?=0 OR m.project_id=?) AND (? OR p.supervisor_id=? OR p.designer_id=? OR m.requested_by=?) ORDER BY m.id DESC LIMIT 100',
        [$pid, $pid, is_boss($u) ? 1 : 0, $u['id'], $u['id'], $u['id']]);
    out(['materials' => $rows, 'vendors' => all('SELECT id, name, category FROM vendors ORDER BY name')]);

case 'POST materials':
    $u = need_team();
    $pid = (int)in('project_id', 0);
    project_access($u, $pid);
    $items = in('items');
    if (!is_array($items)) $items = [['item' => in('item'), 'qty' => in('qty', 1), 'unit' => in('unit'), 'vendor_id' => in('vendor_id')]];
    $n = 0;
    foreach ($items as $it) {
        if (empty($it['item'])) continue;
        insert('material_requests', ['project_id' => $pid, 'item' => (string)$it['item'], 'qty' => (float)($it['qty'] ?? 1), 'unit' => $it['unit'] ?? null,
            'vendor_id' => !empty($it['vendor_id']) ? (int)$it['vendor_id'] : null, 'amount' => !empty($it['amount']) ? (float)$it['amount'] : null,
            'needed_by' => in('needed_by') ?: null, 'requested_by' => $u['id']]);
        $n++;
    }
    if (!$n) fail('Add at least one item');
    out(['ok' => true, 'count' => $n, 'message' => 'Request sent to owner for approval']);

case 'GET workers':
    need_team();
    $date = (string)($_GET['date'] ?? date('Y-m-d'));
    $pid = (int)($_GET['project_id'] ?? 0);
    $rows = all('SELECT w.*, a.status att_status FROM workers w LEFT JOIN attendance a ON a.worker_id=w.id AND a.work_date=? AND a.project_id=? WHERE w.active=1 ORDER BY w.name', [$date, $pid]);
    $cost = (float)val('SELECT COALESCE(SUM(wage),0) FROM attendance WHERE project_id=? AND work_date=?', [$pid, $date]);
    out(['workers' => $rows, 'labour_cost' => $cost]);

case 'POST attendance':
    $u = need_team();
    $pid = (int)in('project_id', 0);
    project_access($u, $pid);
    $date = (string)in('date', date('Y-m-d'));
    foreach ((array)in('entries', []) as $e) {
        $w = one('SELECT * FROM workers WHERE id=?', [(int)($e['worker_id'] ?? 0)]);
        if (!$w) continue;
        $st = in_array($e['status'] ?? '', ['present', 'half', 'absent'], true) ? $e['status'] : 'present';
        $wage = $st === 'present' ? (float)$w['daily_wage'] : ($st === 'half' ? round((float)$w['daily_wage'] / 2) : 0);
        q('INSERT INTO attendance (project_id, worker_id, work_date, status, wage, marked_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), wage=VALUES(wage), marked_by=VALUES(marked_by)',
            [$pid, $w['id'], $date, $st, $wage, $u['id']]);
    }
    out(['ok' => true, 'labour_cost' => (float)val('SELECT COALESCE(SUM(wage),0) FROM attendance WHERE project_id=? AND work_date=?', [$pid, $date])]);

case 'GET snags':
    $u = need_user();
    $pid = (int)($_GET['project_id'] ?? 0);
    project_access($u, $pid);
    $rows = all('SELECT * FROM snags WHERE project_id=? ORDER BY FIELD(status,"pending","fixed"), id', [$pid]);
    foreach ($rows as &$r) $r['photo'] = upload_url($r['photo']);
    out(['snags' => $rows]);

case 'POST snags':
    $u = need_team();
    $pid = (int)in('project_id', 0);
    project_access($u, $pid);
    $photo = null;
    foreach (files_list('photo') as $f) $photo = save_upload($f, 'snags');
    $sid = insert('snags', ['project_id' => $pid, 'title' => (string)in('title', 'Snag'), 'photo' => $photo, 'created_by' => $u['id']]);
    q("UPDATE projects SET status='snag', stage='Snag list check' WHERE id=? AND status='running'", [$pid]);
    out(['ok' => true, 'id' => $sid]);

case 'POST snags/{id}':
    $u = need_team();
    $s = one('SELECT * FROM snags WHERE id=?', [$id]);
    if (!$s) fail('Not found', 404);
    project_access($u, (int)$s['project_id']);
    update('snags', ['status' => in('status') === 'pending' ? 'pending' : 'fixed'], $id);
    out(['ok' => true]);

// ===== owner app =====
case 'GET owner/dashboard':
    need_owner();
    $weekAgo = date('Y-m-d', strtotime('-7 days'));
    $monthStart = date('Y-m-01');
    $collected = (float)val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE status='paid' AND paid_at>=?", [$monthStart]);
    $receivable = (float)val("SELECT COALESCE(SUM(pm.amount),0) FROM payment_milestones pm JOIN projects p ON p.id=pm.project_id WHERE pm.status<>'paid' AND p.status<>'completed'");
    $vendorDue = (float)val("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE status='due'");
    $approvals = [];
    foreach (all("SELECT m.id, m.item, m.qty, m.unit, m.amount, p.title FROM material_requests m LEFT JOIN projects p ON p.id=m.project_id WHERE m.status='pending' ORDER BY m.id DESC LIMIT 10") as $m)
        $approvals[] = ['type' => 'material', 'id' => (int)$m['id'], 'title' => 'Material request — ' . $m['item'] . ' (' . rtrim(rtrim((string)$m['qty'], '0'), '.') . ' ' . $m['unit'] . ')', 'sub' => $m['title'], 'amount' => (float)$m['amount']];
    foreach (all("SELECT pm.id, pm.name, pm.amount, pm.reference, p.title FROM payment_milestones pm JOIN projects p ON p.id=pm.project_id WHERE pm.status<>'paid' AND pm.reference IS NOT NULL AND pm.reference<>''") as $m)
        $approvals[] = ['type' => 'payment', 'id' => (int)$m['id'], 'title' => 'Confirm payment — ' . $m['name'] . ' (UTR ' . $m['reference'] . ')', 'sub' => $m['title'], 'amount' => (float)$m['amount']];
    out([
        'new_leads_week' => (int)val('SELECT COUNT(*) FROM leads WHERE created_at>=?', [$weekAgo]),
        'visits_week' => (int)val('SELECT COUNT(*) FROM site_visits WHERE visit_date>=?', [$weekAgo]),
        'running_projects' => (int)val("SELECT COUNT(*) FROM projects WHERE status IN ('running','snag','design')"),
        'collected_month' => $collected, 'collected_label' => inr_short($collected),
        'receivable' => $receivable, 'receivable_label' => inr_short($receivable),
        'vendor_due' => $vendorDue, 'vendor_due_label' => inr_short($vendorDue),
        'approvals' => $approvals,
        'month_label' => date('F Y'),
    ]);

case 'POST approvals/material/{id}':
    need_owner();
    $st = in('status') === 'rejected' ? 'rejected' : (in('status') === 'delivered' ? 'delivered' : 'approved');
    update('material_requests', ['status' => $st], $id);
    if ($st === 'approved') {
        $m = one('SELECT * FROM material_requests WHERE id=?', [$id]);
        if ($m['amount']) insert('expenses', ['project_id' => $m['project_id'], 'category' => 'material', 'vendor_id' => $m['vendor_id'], 'amount' => $m['amount'], 'status' => 'due', 'note' => $m['item'], 'expense_date' => date('Y-m-d')]);
    }
    out(['ok' => true]);

case 'POST approvals/payment/{id}':
    need_owner();
    q("UPDATE payment_milestones SET status='paid', paid_at=NOW() WHERE id=?", [$id]);
    $m = one('SELECT project_id, sort FROM payment_milestones WHERE id=?', [$id]);
    q("UPDATE payment_milestones SET status='due' WHERE project_id=? AND status='upcoming' ORDER BY sort LIMIT 1", [$m['project_id']]);
    out(['ok' => true]);

case 'GET leads':
    need_owner();
    $st = (string)($_GET['status'] ?? '');
    $rows = $st ? all('SELECT * FROM leads WHERE status=? ORDER BY id DESC LIMIT 200', [$st]) : all('SELECT * FROM leads ORDER BY id DESC LIMIT 200');
    $counts = [];
    foreach (all('SELECT status, COUNT(*) n FROM leads GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
    out(['leads' => $rows, 'counts' => $counts, 'week' => (int)val('SELECT COUNT(*) FROM leads WHERE created_at>=?', [date('Y-m-d', strtotime('-7 days'))])]);

case 'POST leads':
    need_owner();
    if (!in('name')) fail('Name is required');
    $lid = insert('leads', ['name' => (string)in('name'), 'phone' => in('phone') ? norm_phone((string)in('phone')) : null, 'property' => in('property'), 'home_type' => in('home_type'),
        'needs' => in('needs'), 'source' => in('source', 'call'), 'status' => 'new', 'budget_min' => in('budget_min') ?: null, 'budget_max' => in('budget_max') ?: null, 'notes' => in('notes')]);
    out(['ok' => true, 'id' => $lid]);

case 'POST leads/{id}':
    need_owner();
    $data = array_filter(['status' => in('status'), 'notes' => in('notes'), 'assigned_to' => in('assigned_to')], fn($v) => $v !== null && $v !== '');
    update('leads', $data, $id);
    out(['ok' => true]);

case 'GET quotations':
    need_owner();
    out(['quotations' => all('SELECT id, number, customer_name, version, total, status, created_at FROM quotations ORDER BY id DESC LIMIT 100')]);

case 'POST quotations':
    $u = need_owner();
    $items = (array)in('items', []);
    if (!$items) fail('Add at least one item');
    $leadId = (int)in('lead_id', 0) ?: null;
    $lead = $leadId ? one('SELECT * FROM leads WHERE id=?', [$leadId]) : null;
    $qid = insert('quotations', ['number' => next_quote_number(), 'lead_id' => $leadId, 'customer_id' => $lead['customer_id'] ?? null,
        'customer_name' => in('customer_name') ?: ($lead['name'] ?? 'Customer'), 'discount' => 0, 'gst_percent' => gst_percent(), 'status' => 'draft', 'created_by' => $u['id']]);
    foreach ($items as $it) {
        $rate = (float)($it['rate'] ?? 0); $L = (float)($it['length_ft'] ?? 0); $W = (float)($it['width_ft'] ?? 0);
        $qty = ($L && $W) ? round($L * $W, 2) : (float)($it['qty'] ?? 0);
        if (!empty($it['rate_item_id']) && !$rate) $rate = (float)val('SELECT rate FROM rate_items WHERE id=?', [(int)$it['rate_item_id']]);
        insert('quotation_items', ['quotation_id' => $qid, 'room' => $it['room'] ?? null, 'description' => (string)($it['description'] ?? 'Item'), 'rate_item_id' => !empty($it['rate_item_id']) ? (int)$it['rate_item_id'] : null,
            'length_ft' => $L ?: null, 'width_ft' => $W ?: null, 'qty' => $qty, 'unit' => $it['unit'] ?? 'sq ft', 'rate' => $rate, 'amount' => round($qty * $rate)]);
    }
    $sub = (float)val('SELECT SUM(amount) FROM quotation_items WHERE quotation_id=?', [$qid]);
    $discPct = (float)in('discount_percent', 0);
    q('UPDATE quotations SET discount=? WHERE id=?', [round($sub * $discPct / 100), $qid]);
    recalc_quotation($qid);
    if (in('send')) { q("UPDATE quotations SET status='sent' WHERE id=?", [$qid]); if ($leadId) q("UPDATE leads SET status='quote_sent' WHERE id=?", [$leadId]); }
    out(['ok' => true, 'id' => $qid, 'quotation' => one('SELECT * FROM quotations WHERE id=?', [$qid])]);

case 'POST quotations/{id}/send':
    need_owner();
    q("UPDATE quotations SET status='sent' WHERE id=?", [$id]);
    q("UPDATE leads SET status='quote_sent' WHERE id=(SELECT lead_id FROM quotations WHERE id=?) AND status IN ('new','visit_fixed','follow_up')", [$id]);
    out(['ok' => true]);

case 'GET projects/{id}/pnl':
    $u = need_owner();
    $p = project_access($u, $id);
    out(['project' => project_card($p)] + project_pnl($id));

case 'GET owner/money':
    need_owner();
    $due = all("SELECT pm.id, pm.name, pm.amount, pm.due_date, pm.reference, p.title FROM payment_milestones pm JOIN projects p ON p.id=pm.project_id WHERE pm.status='due' ORDER BY pm.due_date");
    $payout = all("SELECT e.id, e.amount, e.note, v.name vendor_name FROM expenses e LEFT JOIN vendors v ON v.id=e.vendor_id WHERE e.status='due' ORDER BY e.id DESC");
    $wages = (float)val('SELECT COALESCE(SUM(wage),0) FROM attendance WHERE work_date>=?', [date('Y-m-d', strtotime('monday this week'))]);
    $monthStart = date('Y-m-01');
    $office = all("SELECT category, SUM(amount) amount FROM expenses WHERE project_id IS NULL AND expense_date>=? AND status='paid' GROUP BY category", [$monthStart]);
    $in = (float)val("SELECT COALESCE(SUM(amount),0) FROM payment_milestones WHERE status='paid' AND paid_at>=?", [$monthStart]);
    $outAmt = (float)val("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE status='paid' AND expense_date>=?", [$monthStart]) + $wages;
    out(['month_label' => date('F Y'), 'collections_due' => $due, 'pay_out' => $payout, 'wages_week' => $wages, 'office_expenses' => $office, 'money_in' => $in, 'money_out' => $outAmt]);

case 'GET team/users':
    need_team();
    out(['users' => all("SELECT id, name, phone, role FROM users WHERE role IN ('owner','admin','designer','supervisor') AND active=1 ORDER BY name")]);

default:
    fail("Unknown endpoint: $method /$route", 404);
}
} catch (Throwable $e) {
    error_log('[api] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    fail('Server error: ' . $e->getMessage(), 500);
}
