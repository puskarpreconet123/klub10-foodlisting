<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth_check.php';
if (is_logged_in()) {
    session_destroy();
}
header('Location: ' . SITE_URL . '/index.php');
exit;
