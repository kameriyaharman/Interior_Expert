<?php
declare(strict_types=1);

define('IE_ROOT', dirname(__DIR__));
$GLOBALS['IE_CONFIG'] = require IE_ROOT . '/config.php';
date_default_timezone_set($GLOBALS['IE_CONFIG']['timezone']);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/install.php';
require_once __DIR__ . '/auth.php';

ie_install_if_needed();
