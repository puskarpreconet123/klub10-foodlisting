<?php
$_SERVER['SCRIPT_NAME'] = '/api/auth.php';
$_SERVER['HTTP_HOST'] = 'localhost:8000';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
echo "Before: $scriptDir\n";
$scriptDir = preg_replace('#/(api|admin|includes|assets)$#', '', $scriptDir);
echo "After: $scriptDir\n";
$protocol = 'http://';
if ($scriptDir === '/') $scriptDir = '';
$autoSiteUrl = $protocol . $_SERVER['HTTP_HOST'] . $scriptDir;
echo "Site URL: $autoSiteUrl\n";
