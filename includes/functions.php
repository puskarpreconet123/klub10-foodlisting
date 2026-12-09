<?php
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function format_price(float $price): string {
    return APP_CURRENCY . number_format($price, 2);
}

function sanitize(string $str): string {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

function escHtml(?string $str): string {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function generate_order_number(): string {
    return 'K10-' . strtoupper(substr(md5(uniqid()), 0, 8));
}

function get_status_label(string $status): string {
    $labels = [
        'pending'          => 'Pending',
        'received'         => 'Received',
        'preparing'        => 'Preparing',
        'out_for_delivery' => 'Out for Delivery',
        'delivered'        => 'Delivered',
        'cancelled'        => 'Cancelled',
    ];
    return $labels[$status] ?? ucfirst($status);
}

function get_status_class(string $status): string {
    $classes = [
        'pending'          => 'status-pending',
        'received'         => 'status-received',
        'preparing'        => 'status-preparing',
        'out_for_delivery' => 'status-delivery',
        'delivered'        => 'status-delivered',
        'cancelled'        => 'status-cancelled',
    ];
    return $classes[$status] ?? 'status-pending';
}

function upload_image(array $file, string $prefix = 'item'): ?string {
    $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null; // 5MB max

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $target = UPLOAD_DIR . $filename;

    if (move_uploaded_file($file['tmp_name'], $target)) {
        return $filename;
    }
    return null;
}
