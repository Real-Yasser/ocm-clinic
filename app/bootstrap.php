<?php
declare(strict_types=1);

error_reporting(E_ALL);
if (getenv('OCM_ENV') === 'prod') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
}

require_once __DIR__ . '/config.php';
date_default_timezone_set(APP_TZ);
session_name('OCMSESSID');
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers2.php';
require_once __DIR__ . '/schema2.php';
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/seed2.php';
require_once __DIR__ . '/chatbot.php';

$db = pdo();
install_schema($db);
seed_db($db);
install_schema2($db);
seed_v2($db);

foreach (glob(__DIR__ . '/controllers/*.php') as $cf) require_once $cf;
