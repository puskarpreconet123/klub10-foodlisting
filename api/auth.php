<?php
// api/auth.php — Login, Register, Logout
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handle_login();
        break;
    case 'register':
        handle_register();
        break;
    case 'logout':
        handle_logout();
        break;
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}

function handle_login(): void {
    global $pdo;
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        json_response(['success' => false, 'message' => 'Email and password are required.']);
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_response(['success' => false, 'message' => 'Invalid email or password.']);
    }

    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_phone'] = $user['phone'] ?? '';
    $_SESSION['user_role']  = $user['role'];

    $redirect = $user['role'] === 'admin' ? SITE_URL . '/admin/' : SITE_URL . '/index.php';
    if (isset($_SESSION['checkout_redirect']) && $_SESSION['checkout_redirect']) {
        $redirect = SITE_URL . '/checkout.php';
        unset($_SESSION['checkout_redirect']);
    }

    json_response(['success' => true, 'redirect' => $redirect, 'role' => $user['role']]);
}

function handle_register(): void {
    global $pdo;
    $name     = sanitize($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!$name || !$email || !$password) {
        json_response(['success' => false, 'message' => 'Name, email and password are required.']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['success' => false, 'message' => 'Invalid email address.']);
    }
    if (strlen($password) < 6) {
        json_response(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    }
    if ($password !== $confirm) {
        json_response(['success' => false, 'message' => 'Passwords do not match.']);
    }

    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        json_response(['success' => false, 'message' => 'Email already registered.']);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $hash, $phone]);
    $userId = $pdo->lastInsertId();

    $_SESSION['user_id']    = $userId;
    $_SESSION['user_name']  = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_phone'] = $phone;
    $_SESSION['user_role']  = 'customer';

    $redirect = SITE_URL . '/index.php';
    if (isset($_SESSION['checkout_redirect']) && $_SESSION['checkout_redirect']) {
        $redirect = SITE_URL . '/checkout.php';
        unset($_SESSION['checkout_redirect']);
    }

    json_response(['success' => true, 'redirect' => $redirect]);
}

function handle_logout(): void {
    session_destroy();
    json_response(['success' => true, 'redirect' => SITE_URL . '/index.php']);
}
