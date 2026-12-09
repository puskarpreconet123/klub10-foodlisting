<?php
require_once __DIR__ . '/../includes/config.php';
echo json_encode([
    'SCRIPT_NAME' => $_SERVER['SCRIPT_NAME'],
    'dirname' => dirname($_SERVER['SCRIPT_NAME']),
    'SITE_URL' => SITE_URL
]);
