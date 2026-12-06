<?php
declare(strict_types=1);

/** Creates tables + base data on first run. Safe to call on every request (one cheap query). */
function ie_install_if_needed(): void {
    try {
        $exists = val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'settings'");
    } catch (Throwable $e) { $exists = 0; }
    $ver = $exists ? (int)val("SELECT svalue FROM settings WHERE skey='schema_version'") : 0;
    if ($ver >= 2) return;
    if ($ver === 1) { ie_migrate_2(); set_setting('schema_version', '2'); return; }

    $sql = file_get_contents(IE_ROOT . '/database/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) db()->exec($stmt);
    ie_seed_base();
    if ($GLOBALS['IE_CONFIG']['demo_data']) ie_seed_demo();
    set_setting('schema_version', '2');
}

function ie_seed_base(): void {
    $c = $GLOBALS['IE_CONFIG'];
    $settings = [
        'company_name' => 'Interior Expert Team',
        'tagline' => 'One Stop Solution',
        'city' => 'Pune',
        'company_phone' => '',
        'company_whatsapp' => '',
        'company_email' => '',
        'company_address' => 'Pune, Maharashtra',
        'gst_number' => '',
        'gst_percent' => '18',
        'measure_unit' => 'sq ft',
        'upi_id' => '',
        'offer_text' => 'Festive offer: free false ceiling design with full-home interior',
        'referral_reward' => '5000',
        'otp_demo' => '1',
        'otp_demo_code' => '1234',
        'visit_slots' => '11:00 AM,2:00 PM,5:00 PM',
        'quote_terms' => "Rates per sq ft · GST 18% extra · UPVC transportation extra · Final amount after site measurement · Brand / colour as per customer choice · Rates subject to change with material prices.",
        'payment_milestones' => 'Booking|On approval|10;Design + material|Before production|50;Installation|After carpentry|30;Handover|On handover|10',
        'project_stages' => 'Design approved;Civil & electrical;False ceiling;Carpentry;Kitchen install;Painting & cleaning;Handover',
        'warranty_template' => 'Modular kitchen|10;Wardrobes|10;Hardware|5;Workmanship|1',
        // Cost estimator: approx sq ft per home type for each need (editable in Settings)
        'est_area_kitchen' => '1BHK:60,2BHK:80,3BHK:100,Villa:140',
        'est_area_wardrobe' => '1BHK:50,2BHK:100,3BHK:150,Villa:220',
        'est_area_tv_unit' => '1BHK:30,2BHK:40,3BHK:50,Villa:70',
        'est_area_ceiling' => '1BHK:450,2BHK:750,3BHK:1050,Villa:1800',
        'est_area_paint' => '1BHK:1500,2BHK:2400,3BHK:3300,Villa:5500',
        'est_area_tiles' => '1BHK:450,2BHK:750,3BHK:1050,Villa:1800',
        'est_spread_percent' => '10',
    ];
    foreach ($settings as $k => $v) q('INSERT IGNORE INTO settings (skey, svalue) VALUES (?, ?)', [$k, $v]);

    if (!val('SELECT COUNT(*) FROM users WHERE role IN ("owner","admin")')) {
        insert('users', ['name' => 'Owner', 'phone' => $c['admin_phone'], 'role' => 'owner',
            'password_hash' => password_hash($c['admin_password'], PASSWORD_DEFAULT), 'city' => 'Pune']);
    }

    if (!val('SELECT COUNT(*) FROM rate_items')) {
        // Real rates from the Interior Work Rate List (per sq ft, GST extra, final after site measurement)
        $rates = [
            // category, name, tier, rate, rate_max, description, est_key, needs_confirmation
            ['Modular kitchen', 'Kitchen — 10 Years', 'essential', 1500, null, 'Non-brand ply, mica (laminate) finish, channel fittings, life approx. 10 years', 'kitchen', 0],
            ['Modular kitchen', 'Kitchen — 25 Years', 'premium', 1650, null, 'Branded BWP ply (water-proof), acrylic finish (high gloss), rust-free hardware, life approx. 25 years', 'kitchen', 0],
            ['Modular kitchen', 'Kitchen — Lifetime', 'luxury', 2250, null, 'Branded BWP ply, anti-termite treatment, acrylic finish, rust-free hardware, lifetime use', 'kitchen', 0],
            ['False ceiling', 'Ceiling — Standard', 'essential', 130, null, 'TATA channel + JK POP. Wall-to-wall measurement, corners at 50% of running measurement', 'ceiling', 0],
            ['False ceiling', 'Ceiling — Double Slab', 'premium', 150, null, 'Two-level (double slab) design. TATA channel + JK POP. Corners at 50%', 'ceiling', 0],
            ['False ceiling', 'Ceiling — Classic', 'luxury', 180, null, 'Designer classic pattern, best finish. TATA channel + JK POP', 'ceiling', 0],
            ['Paint', 'Base Paint', 'essential', 0, null, 'Rate on request. 2 coat putty, 1 coat primer, 2 coat paint. Bucket range ₹2,000–2,500', 'paint', 1],
            ['Paint', 'Mid Range Paint (shine)', 'premium', 23, null, '2 coat putty, 1 coat primer, 2 coat shine paint. Birla Opus / Interlux / Asian / Berger. Bucket ₹4,000–4,500', 'paint', 0],
            ['Paint', 'Luxury Paint (washable)', 'luxury', 32, 35, '2 coat putty, 1 coat primer, 2 coat washable luxury paint, premium finish', 'paint', 0],
            ['Tile work', 'Tile laying labour — 2 × 2 ft', 'other', 20, null, 'Labour only, tile and chemical by customer', null, 0],
            ['Tile work', 'Tile laying labour — 2 × 4 ft', 'other', 22, null, 'Labour only, tile and chemical by customer', null, 0],
            ['Tile work', 'Tile laying labour — 32 × 64 inch', 'other', 26, null, 'Labour only, tile and chemical by customer', null, 0],
            ['Tile work', 'Tile package — 2 × 2 ft', 'premium', 135, null, 'Tile range ₹50/sq ft + JK tile chemical + labour (supply + fixing)', 'tiles', 0],
            ['Tile work', 'Tile package — 32 × 60 inch', 'luxury', 180, null, 'Large-format tile range ₹80/sq ft + chemical + labour (supply + fixing)', 'tiles', 0],
            ['UPVC', 'UPVC doors & windows — White', 'premium', 730, null, 'White profile, 25-year guarantee, transportation extra', null, 0],
            ['UPVC', 'UPVC doors & windows — Colour', 'luxury', 890, null, 'Coloured / wood-finish profile, 25-year guarantee, transportation extra', null, 0],
            // Not in the real rate list yet — sample rates from the app design. Please confirm in admin.
            ['Wardrobe', 'Wardrobe sliding', 'essential', 1350, null, 'SAMPLE RATE — please confirm', 'wardrobe', 1],
            ['Wardrobe', 'Wardrobe sliding', 'premium', 1750, null, 'SAMPLE RATE — please confirm', 'wardrobe', 1],
            ['Wardrobe', 'Wardrobe sliding', 'luxury', 2600, null, 'SAMPLE RATE — please confirm', 'wardrobe', 1],
            ['Wardrobe', 'Wardrobe hinged', 'essential', 1150, null, 'SAMPLE RATE — please confirm', null, 1],
            ['Wardrobe', 'Wardrobe hinged', 'premium', 1500, null, 'SAMPLE RATE — please confirm', null, 1],
            ['Wardrobe', 'Wardrobe hinged', 'luxury', 2200, null, 'SAMPLE RATE — please confirm', null, 1],
            ['TV unit', 'TV unit', 'essential', 1100, null, 'SAMPLE RATE — please confirm', 'tv_unit', 1],
            ['TV unit', 'TV unit', 'premium', 1450, null, 'SAMPLE RATE — please confirm', 'tv_unit', 1],
            ['TV unit', 'TV unit', 'luxury', 2100, null, 'SAMPLE RATE — please confirm', 'tv_unit', 1],
        ];
        $i = 0;
        foreach ($rates as $r) {
            insert('rate_items', ['category' => $r[0], 'name' => $r[1], 'tier' => $r[2], 'unit' => 'sq ft', 'rate' => $r[3], 'rate_max' => $r[4],
                'description' => $r[5], 'est_key' => $r[6], 'needs_confirmation' => $r[7], 'sort' => $i++]);
        }
    }
}

function ie_seed_demo(): void {
    if (val('SELECT COUNT(*) FROM users WHERE role="customer"')) return;
    $riya = insert('users', ['name' => 'Riya (Designer)', 'phone' => '9000000003', 'role' => 'designer', 'city' => 'Pune']);
    $amit = insert('users', ['name' => 'Amit (Supervisor)', 'phone' => '9000000002', 'role' => 'supervisor', 'city' => 'Pune']);
    $sagar = insert('users', ['name' => 'Sagar (Supervisor)', 'phone' => '9000000004', 'role' => 'supervisor', 'city' => 'Pune']);
    $neha = insert('users', ['name' => 'Neha Kulkarni', 'phone' => '9000000001', 'role' => 'customer', 'city' => 'Pune']);
    $rahul = insert('users', ['name' => 'Rahul Mehta', 'phone' => '9000000005', 'role' => 'customer', 'city' => 'Pune']);

    $designs = [
        ['L-shape white gloss kitchen', 'kitchen', '10 × 8 ft · 2BHK', 'BWP ply + acrylic', 'High gloss white', 'Soft-close, SS baskets', 180000, 220000, '30–35 days'],
        ['Sliding wardrobe with loft', 'wardrobe', '8 × 7.5 ft', 'BWP ply + laminate', 'Matte grey', 'Soft-close sliding', 95000, 120000, '25 days'],
        ['Earthy living room', 'living', '2BHK living', 'Ply + veneer', 'Walnut', 'Cove lights', 240000, 300000, '40 days'],
        ['Calm green bedroom', 'bedroom', 'Master bedroom', 'Ply + laminate', 'Sage green', 'Hydraulic bed', 160000, 200000, '30 days'],
        ['Double slab false ceiling', 'ceiling', '144 sq ft hall', 'TATA channel + JK POP', 'Cove + profile light', '—', 21600, 30000, '7 days'],
        ['Compact office cabin', 'office', '1,200 sq ft office', 'Ply + laminate', 'Oak + white', 'Glass partitions', 450000, 600000, '45 days'],
    ];
    foreach ($designs as $d) insert('designs', ['title' => $d[0], 'room_type' => $d[1], 'size_text' => $d[2], 'material' => $d[3], 'finish' => $d[4], 'hardware' => $d[5], 'cost_min' => $d[6], 'cost_max' => $d[7], 'delivery' => $d[8]]);

    $shree = insert('vendors', ['name' => 'Shree Plywood', 'category' => 'Plywood', 'phone' => '']);
    $decor = insert('vendors', ['name' => 'Decor House', 'category' => 'Laminate & hardware', 'phone' => '']);
    $workers = [];
    foreach ([['Ramesh', 'Carpenter', 1100], ['Suresh', 'Carpenter', 1100], ['Imran', 'Helper', 700], ['Ganesh', 'Electrician', 1000], ['Vijay', 'Painter', 900]] as $w)
        $workers[] = insert('workers', ['name' => $w[0], 'trade' => $w[1], 'daily_wage' => $w[2]]);

    // Leads
    $lNeha = insert('leads', ['name' => 'Neha Kulkarni', 'phone' => '9000000001', 'customer_id' => $neha, 'property' => 'Flat 702, Green Valley, Baner, Pune', 'home_type' => '2BHK', 'needs' => 'kitchen,wardrobe,tv_unit,ceiling', 'source' => 'instagram', 'status' => 'won', 'assigned_to' => $riya]);
    $lRahul = insert('leads', ['name' => 'Rahul Mehta', 'phone' => '9000000005', 'customer_id' => $rahul, 'property' => 'Wakad, Pune', 'home_type' => '3BHK', 'needs' => 'kitchen,wardrobe,paint', 'source' => 'instagram', 'status' => 'visit_fixed', 'budget_min' => 800000, 'budget_max' => 1000000, 'assigned_to' => $amit]);
    insert('leads', ['name' => 'Sana Shaikh', 'phone' => '9000000006', 'property' => 'Kharadi', 'home_type' => '2BHK', 'needs' => 'kitchen', 'source' => 'app', 'status' => 'new', 'budget_min' => 180000, 'budget_max' => 220000]);
    insert('leads', ['name' => 'Kapoor Clinic', 'phone' => '9000000007', 'property' => 'Office 1,200 sq ft, Hinjewadi', 'home_type' => 'Office', 'source' => 'google', 'status' => 'quote_sent']);
    insert('leads', ['name' => 'Deshmukh', 'phone' => '9000000008', 'property' => 'Aundh', 'home_type' => '3BHK', 'needs' => 'wardrobe', 'source' => 'referral', 'status' => 'follow_up', 'notes' => 'Referral from Neha']);

    insert('site_visits', ['lead_id' => $lRahul, 'customer_id' => $rahul, 'address' => 'Wakad, Pune', 'visit_date' => date('Y-m-d'), 'visit_time' => '11:00 AM', 'assigned_to' => $amit]);

    // Quotation for Neha
    $qid = insert('quotations', ['number' => next_quote_number(), 'lead_id' => $lNeha, 'customer_id' => $neha, 'customer_name' => 'Neha Kulkarni', 'version' => 2, 'discount' => 14000, 'gst_percent' => 18, 'status' => 'approved', 'signed_name' => 'Neha Kulkarni', 'signed_at' => date('Y-m-d H:i:s', strtotime('-30 days')), 'created_by' => 1]);
    foreach ([['Kitchen', 'Kitchen — 25 Years, L-shape, acrylic', 116, 1650], ['Master bedroom', 'Wardrobe sliding 8 × 7.5 ft with loft', 62, 1750], ['Kids bedroom', 'Wardrobe hinged 6 × 7 ft', 48, 1500], ['Living', 'TV unit + panel, walnut laminate, cove light', 44, 1450], ['Living + 2 bedrooms', 'False ceiling — Standard', 446, 130]] as $it)
        insert('quotation_items', ['quotation_id' => $qid, 'room' => $it[0], 'description' => $it[1], 'qty' => $it[2], 'unit' => 'sq ft', 'rate' => $it[3], 'amount' => round($it[2] * $it[3])]);
    recalc_quotation($qid);
    $pid = project_from_quotation($qid);
    update('projects', ['title' => 'Neha Kulkarni · 2BHK Baner', 'status' => 'running', 'stage' => 'Carpentry — wardrobes', 'progress' => 62, 'designer_id' => $riya, 'supervisor_id' => $amit,
        'start_date' => date('Y-m-d', strtotime('-25 days')), 'handover_date' => date('Y-m-d', strtotime('+40 days'))], $pid);
    $stages = all('SELECT id FROM project_stages WHERE project_id=? ORDER BY sort', [$pid]);
    foreach ($stages as $i => $s) update('project_stages', ['status' => $i < 3 ? 'done' : ($i === 3 ? 'in_progress' : 'pending'), 'due_date' => date('Y-m-d', strtotime(($i * 8 - 20) . ' days'))], (int)$s['id']);
    $ms = all('SELECT id FROM payment_milestones WHERE project_id=? ORDER BY sort', [$pid]);
    update('payment_milestones', ['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s', strtotime('-30 days')), 'method' => 'UPI'], (int)$ms[0]['id']);
    update('payment_milestones', ['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s', strtotime('-15 days')), 'method' => 'UPI'], (int)$ms[1]['id']);
    update('payment_milestones', ['status' => 'due', 'due_date' => date('Y-m-d', strtotime('+7 days'))], (int)$ms[2]['id']);
    update('payment_milestones', ['status' => 'upcoming'], (int)$ms[3]['id']);

    $pd = insert('project_designs', ['project_id' => $pid, 'title' => 'Living room — 3D view', 'version' => 2, 'notes' => 'Changes done: TV unit in walnut, cove light added', 'status' => 'pending']);
    insert('design_comments', ['project_design_id' => $pd, 'user_id' => $neha, 'comment' => 'Can the sofa wall be beige?']);
    insert('design_comments', ['project_design_id' => $pd, 'user_id' => $riya, 'comment' => 'Updated in v2 ✓']);

    insert('site_updates', ['project_id' => $pid, 'user_id' => $amit, 'stage' => 'False ceiling', 'progress' => 50, 'text' => 'False ceiling cove lights tested', 'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))]);
    insert('site_updates', ['project_id' => $pid, 'user_id' => $amit, 'stage' => 'Carpentry — wardrobes', 'progress' => 62, 'text' => 'Master wardrobe shutters fixed, kids wardrobe carcass done']);

    insert('material_requests', ['project_id' => $pid, 'item' => 'HDHMR board 18 mm', 'qty' => 12, 'unit' => 'sheets', 'vendor_id' => $shree, 'amount' => 48600, 'needed_by' => date('Y-m-d', strtotime('+3 days')), 'requested_by' => $amit]);
    insert('material_requests', ['project_id' => $pid, 'item' => 'Laminate — walnut', 'qty' => 8, 'unit' => 'sheets', 'vendor_id' => $decor, 'needed_by' => date('Y-m-d', strtotime('+3 days')), 'requested_by' => $amit]);
    foreach ([[$workers[0], 'present', 1100], [$workers[1], 'present', 1100], [$workers[2], 'present', 700], [$workers[3], 'half', 500]] as $a)
        insert('attendance', ['project_id' => $pid, 'worker_id' => $a[0], 'work_date' => date('Y-m-d'), 'status' => $a[1], 'wage' => $a[2], 'marked_by' => $amit]);
    insert('expenses', ['project_id' => $pid, 'category' => 'material', 'vendor_id' => $shree, 'amount' => 192300, 'note' => 'Ply, laminate, hardware', 'expense_date' => date('Y-m-d', strtotime('-20 days'))]);
    insert('expenses', ['project_id' => $pid, 'category' => 'labour', 'amount' => 54200, 'note' => 'Wages till last week', 'expense_date' => date('Y-m-d', strtotime('-7 days'))]);
    insert('expenses', ['project_id' => $pid, 'category' => 'vendor', 'amount' => 22000, 'note' => 'Glass, stone', 'expense_date' => date('Y-m-d', strtotime('-10 days'))]);
    insert('expenses', ['project_id' => $pid, 'category' => 'transport', 'amount' => 6400, 'note' => 'Transport & misc', 'expense_date' => date('Y-m-d', strtotime('-10 days'))]);
    insert('expenses', ['project_id' => null, 'category' => 'office', 'amount' => 45000, 'note' => 'Office rent', 'expense_date' => date('Y-m-01')]);
    insert('expenses', ['project_id' => null, 'category' => 'marketing', 'amount' => 30000, 'note' => 'Instagram ads', 'expense_date' => date('Y-m-01')]);
    insert('expenses', ['project_id' => null, 'category' => 'vendor', 'vendor_id' => $shree, 'amount' => 214000, 'status' => 'due', 'note' => 'Plywood bill', 'expense_date' => date('Y-m-d')]);
    insert('snags', ['project_id' => $pid, 'title' => 'Pantry drawer channel', 'status' => 'pending', 'created_by' => $amit]);
    insert('snags', ['project_id' => $pid, 'title' => 'Paint touch-up near AC', 'status' => 'pending', 'created_by' => $amit]);
}

/** v2: length / width (ft) on quotation items, so quotes can be built from measurements. */
function ie_migrate_2(): void {
    $cols = array_column(all('SHOW COLUMNS FROM quotation_items'), 'Field');
    if (!in_array('length_ft', $cols, true)) db()->exec('ALTER TABLE quotation_items ADD length_ft DECIMAL(8,2) NULL AFTER rate_item_id, ADD width_ft DECIMAL(8,2) NULL AFTER length_ft');
}
