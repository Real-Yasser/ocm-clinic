<?php
// OCM — Online Clinic Management Platform
// Configuration. Values come from environment variables with safe local defaults.

// Optional server-specific overrides (DB credentials on shared hosting).
if (file_exists(__DIR__ . '/config.local.php')) require_once __DIR__ . '/config.local.php';

if (!defined('APP_NAME')) define('APP_NAME', 'OCM — Online Clinic Management');
if (!defined('APP_SHORT')) define('APP_SHORT', 'OCM Clinic');
if (!defined('APP_TZ')) define('APP_TZ', getenv('OCM_TZ') ?: 'Asia/Gaza');

// Database: defaults to local SQLite for development; production sets MySQL env vars.
if (!defined('DB_DSN')) define('DB_DSN', getenv('OCM_DB_DSN') ?: 'sqlite:' . dirname(__DIR__) . '/storage/ocm.sqlite');
if (!defined('DB_USER')) define('DB_USER', getenv('OCM_DB_USER') ?: '');
if (!defined('DB_PASS')) define('DB_PASS', getenv('OCM_DB_PASS') ?: '');

// Outgoing mail (booking confirmation / enquiry replies). Disabled in local dev.
if (!defined('MAIL_ENABLED')) define('MAIL_ENABLED', getenv('OCM_MAIL_ENABLED') === '1');
if (!defined('MAIL_FROM')) define('MAIL_FROM', getenv('OCM_MAIL_FROM') ?: 'no-reply@ocm.clinic');

if (!defined('APP_ENV')) define('APP_ENV', getenv('OCM_ENV') ?: 'dev');
