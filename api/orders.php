<?php
// api/orders.php — Place order, get orders, update status
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'place_order':
        place_order();
        break;
    case 'update_status':
        update_status();
        break;
    case 'get_orders':
        get_orders();
        break;
    case 'get_order':
        get_order();
        break;
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}

function place_order(): void {
    global $pdo;
    if (!is_logged_in()) {
        json_response(['success' => false, 'message' => 'Please login first.'], 401);
    }

    $user = current_user();
    $cartJson       = $_POST['cart'] ?? '[]';
    $deliveryType   = in_array($_POST['delivery_type'] ?? '', ['delivery','pickup']) ? $_POST['delivery_type'] : 'delivery';
    $paymentMethod  = 'cod';
    $address        = sanitize($_POST['address'] ?? '');
    $phone          = sanitize($_POST['phone'] ?? '');
    $notes          = sanitize($_POST['notes'] ?? '');
    $piId           = sanitize($_POST['payment_intent_id'] ?? '');
    $couponCode     = strtoupper(sanitize($_POST['coupon_code'] ?? ''));

    $cart = json_decode($cartJson, true);
    if (empty($cart)) {
        json_response(['success' => false, 'message' => 'Cart is empty.']);
    }

    // Calculate totals
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += floatval($item['price']) * intval($item['qty']);
    }

    // Validate Coupon
    $discountAmount = 0.00;
    if (!empty($couponCode)) {
        $stmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? AND active = 1");
        $stmt->execute([$couponCode]);
        $coupon = $stmt->fetch();
        if (!$coupon) {
            json_response(['success' => false, 'message' => 'Invalid or expired coupon code.']);
        }
        if ($subtotal < $coupon['min_order']) {
            json_response(['success' => false, 'message' => 'Order subtotal is too low for this coupon.']);
        }

        if ($coupon['type'] === 'percent') {
            $discountAmount = $subtotal * (floatval($coupon['value']) / 100);
        } else {
            $discountAmount = floatval($coupon['value']);
        }
        // Cap discount at subtotal
        if ($discountAmount > $subtotal) {
            $discountAmount = $subtotal;
        }
    }

    $deliveryFee = ($deliveryType === 'delivery' && $subtotal < FREE_DELIVERY_ABOVE) ? DELIVERY_FEE : 0;
    $total = $subtotal - $discountAmount + $deliveryFee;

    $paymentStatus = ($paymentMethod === 'cod') ? 'pending' : 'pending';

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO orders 
            (user_id, status, delivery_type, payment_method, payment_status, stripe_payment_intent, subtotal, delivery_fee, total, delivery_address, phone, notes, coupon_code, discount_amount)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $user['id'], 'pending', $deliveryType, $paymentMethod,
            $paymentStatus, $piId ?: null,
            $subtotal, $deliveryFee, $total,
            $address, $phone, $notes,
            !empty($couponCode) ? $couponCode : null, $discountAmount
        ]);
        $orderId = $pdo->lastInsertId();

        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id,item_id,item_name,size_label,options_label,quantity,unit_price) VALUES (?,?,?,?,?,?,?)");
        foreach ($cart as $item) {
            $itemStmt->execute([
                $orderId,
                $item['id'] ?? null,
                $item['name'],
                $item['size'] ?? null,
                $item['options_label'] ?? null,
                intval($item['qty']),
                floatval($item['price'])
            ]);
        }

        $pdo->commit();
        json_response(['success' => true, 'order_id' => $orderId]);

    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Order failed: ' . $e->getMessage()]);
    }
}

function update_status(): void {
    if (session_status() === PHP_SESSION_NONE) { session_name(SESSION_NAME); session_start(); }
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        json_response(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    global $pdo;
    $orderId = intval($_POST['order_id'] ?? 0);
    $status  = $_POST['status'] ?? '';
    $allowed = ['pending','received','preparing','out_for_delivery','delivered','cancelled'];

    if (!in_array($status, $allowed)) {
        json_response(['success' => false, 'message' => 'Invalid status.']);
    }

    $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status, $orderId]);
    json_response(['success' => true, 'message' => 'Status updated.']);
}

function get_orders(): void {
    global $pdo;
    if (session_status() === PHP_SESSION_NONE) { session_name(SESSION_NAME); session_start(); }

    if (($_SESSION['user_role'] ?? '') === 'admin') {
        $status = $_GET['status'] ?? '';
        $sql    = "SELECT o.*, u.name as customer_name, u.email as customer_email 
                   FROM orders o JOIN users u ON o.user_id=u.id";
        $params = [];
        if ($status) {
            $sql    .= " WHERE o.status=?";
            $params[] = $status;
        }
        $sql .= " ORDER BY o.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        json_response(['success' => true, 'orders' => $stmt->fetchAll()]);
    } elseif (is_logged_in()) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        json_response(['success' => true, 'orders' => $stmt->fetchAll()]);
    } else {
        json_response(['success' => false, 'message' => 'Unauthorized'], 401);
    }
}

function get_order(): void {
    global $pdo;
    if (session_status() === PHP_SESSION_NONE) { session_name(SESSION_NAME); session_start(); }
    $id = intval($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();

    if (!$order) { json_response(['success' => false, 'message' => 'Order not found'], 404); }

    // Security: only admin or the owner can see
    if (($_SESSION['user_role'] ?? '') !== 'admin' && ($_SESSION['user_id'] ?? 0) != $order['user_id']) {
        json_response(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
    $iStmt->execute([$id]);
    $order['items'] = $iStmt->fetchAll();

    json_response(['success' => true, 'order' => $order]);
}
