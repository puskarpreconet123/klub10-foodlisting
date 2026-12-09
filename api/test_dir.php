<?php
$tests = [
    '/api/auth.php',
    '\\api\\auth.php',
    '/login.php',
    '\\login.php',
    '/admin/index.php'
];
foreach($tests as $t) {
    $scriptDir = str_replace('\\', '/', dirname($t));
    $scriptDir = preg_replace('#/(api|admin|includes|assets)$#', '', $scriptDir);
    if ($scriptDir === '/') $scriptDir = '';
    echo "$t => '$scriptDir'\n";
}
