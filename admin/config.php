<?php
/**
 * Configuration.
 *
 * Shared hosting (cPanel etc.): copy config.local.sample.php to config.local.php and fill in your MySQL details.
 * Railway / Docker: set environment variables (MYSQLHOST, MYSQLPORT, MYSQLDATABASE, MYSQLUSER, MYSQLPASSWORD, ...).
 */

$local = __DIR__ . '/config.local.php';
$L = file_exists($local) ? (require $local) : [];

function ie_env($key, $default = null) {
    $v = getenv($key);
    if ($v === false && isset($_ENV[$key])) $v = $_ENV[$key];
    if ($v === false && isset($_SERVER[$key])) $v = $_SERVER[$key];
    return ($v === false || $v === null || $v === '') ? $default : $v;
}

return [
    'db_host'  => $L['db_host'] ?? ie_env('MYSQLHOST', ie_env('DB_HOST', '127.0.0.1')),
    'db_port'  => $L['db_port'] ?? ie_env('MYSQLPORT', ie_env('DB_PORT', '3306')),
    'db_name'  => $L['db_name'] ?? ie_env('MYSQLDATABASE', ie_env('DB_NAME', 'interior')),
    'db_user'  => $L['db_user'] ?? ie_env('MYSQLUSER', ie_env('DB_USER', 'root')),
    'db_pass'  => $L['db_pass'] ?? ie_env('MYSQLPASSWORD', ie_env('DB_PASS', '')),
    // First admin login created on install (phone + password). Change the password after first login.
    'admin_phone'    => $L['admin_phone'] ?? ie_env('ADMIN_PHONE', '9999999999'),
    'admin_password' => $L['admin_password'] ?? ie_env('ADMIN_PASSWORD', 'admin@123'),
    // Load demo customers / projects on first install so the app has something to show.
    'demo_data' => (string)($L['demo_data'] ?? ie_env('DEMO_DATA', '1')) === '1',
    // Public base URL of this admin (used to build photo URLs for the app). Auto-detected when empty.
    'base_url' => rtrim($L['base_url'] ?? ie_env('BASE_URL', ''), '/'),
    'timezone' => 'Asia/Kolkata',
];
