<?php
require_once __DIR__ . '/auth_check.php';

function require_admin(): void {
    require_login();
    $user = current_user();
    if ($user['role'] !== 'admin') {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}
