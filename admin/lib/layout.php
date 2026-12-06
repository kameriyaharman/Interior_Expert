<?php
declare(strict_types=1);

function page_start(string $title, string $active = '', string $sub = '', string $actions = ''): void {
    $u = admin_user();
    $owner = $u && is_owner($u);
    $menu = [
        '' => [['index.php', '▦ Dashboard', 'dashboard']],
        'DESIGN & SALES' => [['crud.php?e=leads', '📞 Leads', 'leads'], ['crud.php?e=visits', '📐 Site visits', 'visits'], ['quotation_edit.php', '📐 New quotation', 'newquote'], ['quotations.php', '🧾 Quotations', 'quotations']],
        'EXECUTION' => [['projects.php', '📁 Projects', 'projects'], ['materials.php', '📦 Material requests', 'materials'], ['crud.php?e=workers', '👷 Workers', 'workers'], ['crud.php?e=vendors', '🏪 Vendors', 'vendors'], ['crud.php?e=service', '🛠 Service requests', 'service']],
        'MONEY' => $owner ? [['payments.php', '💳 Payments', 'payments'], ['crud.php?e=expenses', '💸 Expenses', 'expenses'], ['reports.php', '📊 Reports', 'reports']] : [],
        'SYSTEM' => $owner ? [['crud.php?e=rates', '📋 Rate list', 'rates'], ['crud.php?e=designs', '🖼 Portfolio', 'designs'], ['crud.php?e=users', '👤 Team & customers', 'users'], ['crud.php?e=referrals', '🎁 Referrals & reviews', 'referrals'], ['settings.php', '⚙ Settings', 'settings']] : [],
    ];
    $company = h(setting('company_name', 'Interior Expert'));
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h($title) . ' · ' . $company . '</title><link rel="stylesheet" href="assets/style.css?v=3"></head><body><div class="layout"><aside class="side">';
    echo '<div class="brand"><b>Interior <span>Expert</span></b><small>DESIGN · BUILD · DELIVER</small></div>';
    foreach ($menu as $sec => $items) {
        if (!$items) continue;
        if ($sec) echo '<h6>' . h($sec) . '</h6>';
        foreach ($items as [$href, $label, $key]) echo '<a href="' . h($href) . '" class="' . ($key === $active ? 'on' : '') . '">' . h($label) . '</a>';
    }
    echo '<h6>ACCOUNT</h6><a href="password.php">🔑 Change password</a><a href="logout.php">⎋ Logout</a></aside><main class="main">';
    echo '<div class="top"><div><h1>' . h($title) . '</h1>' . ($sub ? '<div class="sub">' . $sub . '</div>' : '') . '</div><div>' . $actions . ' <span class="muted" style="margin-left:10px">' . h($u['name'] ?? '') . ' · ' . h(strtoupper($u['role'] ?? '')) . '</span></div></div><div class="content">';
    if ($f = flash()) echo '<div class="flash ' . ($f[1] === 'err' ? 'err' : '') . '">' . h($f[0]) . '</div>';
}
function page_end(): void { echo '</div></main></div></body></html>'; }
function pill(?string $s): string { return '<span class="pill ' . h($s) . '">' . h(ucwords(str_replace('_', ' ', (string)$s))) . '</span>'; }
function options(array $opts, $sel): string {
    $o = '';
    foreach ($opts as $k => $v) $o .= '<option value="' . h($k) . '"' . ((string)$k === (string)$sel ? ' selected' : '') . '>' . h($v) . '</option>';
    return $o;
}
function user_options(array $roles): array {
    $in = implode(',', array_map(fn($r) => db()->quote($r), $roles));
    $o = ['' => '—'];
    foreach (all("SELECT id, name, phone FROM users WHERE role IN ($in) AND active=1 ORDER BY name") as $r) $o[$r['id']] = $r['name'] ?: $r['phone'];
    return $o;
}
function project_options(): array {
    $o = ['' => '—'];
    foreach (all('SELECT id, code, title FROM projects ORDER BY id DESC') as $r) $o[$r['id']] = $r['code'] . ' · ' . $r['title'];
    return $o;
}
