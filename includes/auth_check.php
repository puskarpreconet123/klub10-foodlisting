<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function require_login(string $redirect = ''): void {
    if (!is_logged_in()) {
        $target = $redirect ?: (SITE_URL . '/login.php');
        if ($redirect === 'checkout') {
            header('Location: ' . SITE_URL . '/login.php?redirect=checkout');
        } else {
            header('Location: ' . $target);
        }
        exit;
    }
}

function current_user(): array {
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'name'  => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'phone' => $_SESSION['user_phone'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'customer',
    ];
}
