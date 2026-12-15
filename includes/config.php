<?php
// ============================================================
// Configuration — KLUBB 10 Bar & Sky Lounge
// Reads from environment variables for Docker / Render deploy
// ============================================================

// ─── Database (set these in Render Dashboard → Environment) ──
// define('DB_CONNECTION', getenv('DB_CONNECTION') ?: 'sqlite'); // 'sqlite' or 'mysql'
// define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
// define('DB_NAME', getenv('DB_NAME') ?: 'klubb10');
// define('DB_USER', getenv('DB_USER') ?: 'root');
// define('DB_PASS', getenv('DB_PASS') ?: (getenv('DB_PASSWORD') ?: ''));
// define('DB_PORT', intval(getenv('DB_PORT') ?: 3306));
// ─── Database (set these in Render Dashboard → Environment) ──
define('DB_CONNECTION', getenv('DB_CONNECTION') ?: 'mysql'); // 'sqlite' or 'mysql'
define('DB_HOST', getenv('DB_HOST') ?: '103.160.107.138');
define('DB_NAME', getenv('DB_NAME') ?: 'october2026_foodorder');
define('DB_USER', getenv('DB_USER') ?: 'october2026_foodorderdb');
define('DB_PASS', getenv('DB_PASS') ?: (getenv('DB_PASSWORD') ?: 'october2026_foodorder@123'));
define('DB_PORT', intval(getenv('DB_PORT') ?: 3306));

// ─── Site Settings ────────────────────────────────────────────
define('SITE_NAME', getenv('SITE_NAME') ?: 'KLUBB 10');
define('SITE_FULL_NAME', 'KLUBB 10 Bar & Sky Lounge');
define('SITE_COUNTRY', 'IND');
// Auto-detect URL to fix missing styles on Render/Live servers
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$protocol = $isHttps ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
// Strip known subdirectories from the path so SITE_URL points to the app root
$scriptDir = preg_replace('#/(api|admin|includes|assets)$#', '', $scriptDir);
if ($scriptDir === '/')
    $scriptDir = '';
$autoSiteUrl = $protocol . $host . $scriptDir;

define('SITE_URL', rtrim(getenv('SITE_URL') ?: $autoSiteUrl, '/'));
define('APP_CURRENCY', '₹');
define('APP_CURRENCY_CODE', 'INR');
define('DELIVERY_FEE', 50.00);
define('FREE_DELIVERY_ABOVE', 500.00);
define('MIN_ORDER', 250.00);
define('DELIVERY_TIME', '30-45 min');

// ─── Session ──────────────────────────────────────────────────
define('SESSION_NAME', 'klubb10_session');

// ─── Upload directory ─────────────────────────────────────────
define('UPLOAD_DIR', __DIR__ . '/../assets/images/menu/');
define('UPLOAD_URL', SITE_URL . '/assets/images/menu/');
