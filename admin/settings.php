<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
$me = require_admin();
if (!is_owner($me)) { flash('Owner only', 'err'); redirect('index.php'); }

$groups = [
    'Business' => [
        'company_name' => ['Company name', 'text'], 'tagline' => ['Tagline', 'text'], 'city' => ['City', 'text'], 'company_phone' => ['Office phone', 'text'],
        'company_whatsapp' => ['WhatsApp number', 'text'], 'company_email' => ['Email', 'text'], 'company_address' => ['Address', 'text'], 'gst_number' => ['GSTIN', 'text'],
    ],
    'Quotation & money' => [
        'gst_percent' => ['GST %', 'number'], 'measure_unit' => ['Measurement unit', 'text', 'Default unit for rates and quantities'],
        'upi_id' => ['UPI ID (shown in customer app)', 'text'], 'monthly_target' => ['Monthly collection target (₹)', 'number'],
        'quote_terms' => ['Quotation terms', 'textarea'],
        'payment_milestones' => ['Payment plan for new projects', 'textarea', 'Format: Name|When|Percent ; Name|When|Percent'],
        'project_stages' => ['Default project stages', 'textarea', 'Separate with ;'],
        'warranty_template' => ['Default warranty', 'textarea', 'Format: Item|Years ; Item|Years'],
    ],
    'Customer app' => [
        'offer_text' => ['Offer banner on home screen', 'text'], 'referral_reward' => ['Referral reward (₹)', 'number'], 'visit_slots' => ['Site visit time slots', 'text', 'Comma separated'],
        'otp_demo' => ['OTP demo mode (1 = on, 0 = off)', 'text', 'Demo mode accepts the code below for every number. Turn off once an SMS provider is connected.'], 'otp_demo_code' => ['Demo OTP code', 'text'],
    ],
    'Cost estimator (approx sq ft per home type)' => [
        'est_area_kitchen' => ['Kitchen', 'text', 'Format 1BHK:60,2BHK:80,3BHK:100,Villa:140'], 'est_area_wardrobe' => ['Wardrobes', 'text'], 'est_area_tv_unit' => ['TV unit', 'text'],
        'est_area_ceiling' => ['False ceiling', 'text'], 'est_area_paint' => ['Painting (wall + ceiling area)', 'text'], 'est_area_tiles' => ['Tiles', 'text'],
        'est_spread_percent' => ['Range spread ±%', 'number', 'Estimate shows min–max range around the calculated value'],
    ],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($groups as $g) foreach ($g as $k => $f) if (isset($_POST[$k])) set_setting($k, trim((string)$_POST[$k]));
    flash('Settings saved');
    redirect('settings.php');
}
page_start('Settings', 'settings', 'Rates are managed in <a href="crud.php?e=rates">Rate list</a>');
echo '<form method="post">' . csrf_field();
foreach ($groups as $title => $fields) {
    echo '<div class="card" style="margin-bottom:14px"><h2>' . h($title) . '</h2><div class="form">';
    foreach ($fields as $k => $f) {
        $v = setting($k, '');
        echo '<div' . ($f[1] === 'textarea' ? ' class="full"' : '') . '><label>' . h($f[0]) . '</label>';
        echo $f[1] === 'textarea' ? '<textarea name="' . $k . '">' . h($v) . '</textarea>' : '<input type="' . ($f[1] === 'number' ? 'number" step="any' : 'text') . '" name="' . $k . '" value="' . h($v) . '">';
        if (!empty($f[2])) echo '<div class="muted" style="font-size:11px;margin-top:3px">' . h($f[2]) . '</div>';
        echo '</div>';
    }
    echo '</div></div>';
}
echo '<button class="btn">Save settings</button></form>';
page_end();
