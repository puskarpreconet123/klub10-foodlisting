<?php
// api/coupons.php — Validate coupons, list active, and admin CRUD
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'validate':
        validate_coupon();
        break;
    case 'active':
        get_active_coupons();
        break;
    case 'create':
        admin_create();
        break;
    case 'toggle':
        admin_toggle();
        break;
    case 'delete':
        admin_delete();
        break;
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}

function validate_coupon(): void {
    global $pdo;
    $code = strtoupper(sanitize($_POST['code'] ?? ''));
    $subtotal = floatval($_POST['subtotal'] ?? 0);

    if (empty($code)) {
        json_response(['success' => false, 'message' => 'Coupon code is required.']);
    }

    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ?");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        json_response(['success' => false, 'message' => 'Invalid coupon code.']);
    }

    if (!$coupon['active']) {
        json_response(['success' => false, 'message' => 'This coupon has been deactivated.']);
    }

    if ($subtotal < $coupon['min_order']) {
        json_response([
            'success' => false,
            'message' => 'Minimum order for this coupon is ' . APP_CURRENCY . number_format($coupon['min_order'], 2) . '.'
        ]);
    }

    json_response([
        'success' => true,
        'coupon' => [
            'code' => $coupon['code'],
            'type' => $coupon['type'],
            'value' => floatval($coupon['value']),
            'min_order' => floatval($coupon['min_order'])
        ]
    ]);
}

function get_active_coupons(): void {
    global $pdo;
    $stmt = $pdo->query("SELECT code, type, value, min_order FROM coupons WHERE active = 1 ORDER BY created_at DESC");
    json_response(['success' => true, 'coupons' => $stmt->fetchAll()]);
}

function check_admin_auth(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        json_response(['success' => false, 'message' => 'Unauthorized'], 403);
    }
}

function admin_create(): void {
    check_admin_auth();
    global $pdo;

    $code = strtoupper(sanitize($_POST['code'] ?? ''));
    $type = $_POST['type'] ?? 'percent';
    $value = floatval($_POST['value'] ?? 0);
    $min_order = floatval($_POST['min_order'] ?? 0);

    if (empty($code)) {
        json_response(['success' => false, 'message' => 'Coupon code is required.']);
    }
    if ($value <= 0) {
        json_response(['success' => false, 'message' => 'Coupon value must be greater than 0.']);
    }
    if ($type === 'percent' && $value > 100) {
        json_response(['success' => false, 'message' => 'Percentage discount cannot exceed 100%.']);
    }
    if (!in_array($type, ['percent', 'fixed'])) {
        json_response(['success' => false, 'message' => 'Invalid discount type.']);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO coupons (code, type, value, min_order, active) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$code, $type, $value, $min_order]);
        json_response(['success' => true, 'message' => 'Coupon created successfully.']);
    } catch (Exception $e) {
        json_response(['success' => false, 'message' => 'Coupon code already exists.']);
    }
}

function admin_toggle(): void {
    check_admin_auth();
    global $pdo;

    $id = intval($_POST['id'] ?? 0);
    if (!$id) {
        json_response(['success' => false, 'message' => 'Missing coupon ID.']);
    }

    try {
        $pdo->prepare("UPDATE coupons SET active = NOT active WHERE id = ?")->execute([$id]);
        json_response(['success' => true, 'message' => 'Coupon status updated successfully.']);
    } catch (Exception $e) {
        json_response(['success' => false, 'message' => 'Failed to update coupon status: ' . $e->getMessage()]);
    }
}

function admin_delete(): void {
    check_admin_auth();
    global $pdo;

    $id = intval($_POST['id'] ?? 0);
    if (!$id) {
        json_response(['success' => false, 'message' => 'Missing coupon ID.']);
    }

    try {
        $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
        json_response(['success' => true, 'message' => 'Coupon deleted successfully.']);
    } catch (Exception $e) {
        json_response(['success' => false, 'message' => 'Failed to delete coupon: ' . $e->getMessage()]);
    }
}
