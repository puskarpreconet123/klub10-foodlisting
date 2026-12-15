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

function ensure_site_settings_table(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT DEFAULT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
}

function get_site_setting(string $key, ?string $default = null): ?string {
    global $pdo;
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        return $default;
    }
    try {
        ensure_site_settings_table($pdo);
        $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function set_site_setting(string $key, ?string $value): void {
    global $pdo;
    ensure_site_settings_table($pdo);
    if ($value === null || $value === '') {
        $stmt = $pdo->prepare("DELETE FROM site_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        return;
    }
    if (DB_CONNECTION === 'mysql') {
        $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
        $stmt->execute([$key, $value]);
    } else {
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO site_settings (setting_key, setting_value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
        $stmt->execute([$key, $value]);
    }
}

function get_site_logo(): string {
    $custom = get_site_setting('site_logo');
    if ($custom) {
        $diskPath = __DIR__ . '/../assets/images/brand/' . $custom;
        if (is_file($diskPath)) {
            return SITE_URL . '/assets/images/brand/' . rawurlencode($custom) . '?v=' . filemtime($diskPath);
        }
    }
    return SITE_URL . '/assets/images/logo-white.png';
}

function get_site_logo_light(): string {
    $custom = get_site_setting('site_logo_light');
    if ($custom) {
        $diskPath = __DIR__ . '/../assets/images/brand/' . $custom;
        if (is_file($diskPath)) {
            return SITE_URL . '/assets/images/brand/' . rawurlencode($custom) . '?v=' . filemtime($diskPath);
        }
    }
    return '';
}

function get_hero_bg(): string {
    $custom = get_site_setting('hero_bg');
    if ($custom) {
        $diskPath = __DIR__ . '/../assets/images/brand/' . $custom;
        if (is_file($diskPath)) {
            return SITE_URL . '/assets/images/brand/' . rawurlencode($custom) . '?v=' . filemtime($diskPath);
        }
    }
    return SITE_URL . '/assets/images/hero-bg.jpg';
}

function upload_brand_image(array $file, string $prefix = 'logo'): ?string {
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/jpg'  => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    ];
    $mime = $file['type'] ?? '';
    if (!isset($allowed[$mime])) return null;
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) return null;

    $brandDir = __DIR__ . '/../assets/images/brand/';
    if (!is_dir($brandDir)) {
        mkdir($brandDir, 0755, true);
    }

    $ext = $allowed[$mime];
    $filename = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $target = $brandDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $target)) {
        return $filename;
    }
    return null;
}

if (!defined('BOOTSTRAP_ICONS_CDN')) {
    define('BOOTSTRAP_ICONS_CDN', 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');
}

if (!defined('LUCIDE_CDN')) {
    define('LUCIDE_CDN', 'https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js');
}

/**
 * Intelligently map a menu category name to a verified Lucide food/dining icon.
 */
function getCategoryIcon(string $categoryName): string {
    $normalized = strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $categoryName)));
    if ($normalized === '') {
        return 'utensils';
    }

    $rules = [
        // Specific dishes & cuisines first
        'biryani'                                        => 'cooking-pot',
        'pizza'                                          => 'pizza',
        'pasta'                                          => 'utensils-crossed',
        'noodle'                                         => 'utensils-crossed',
        'dim sum'                                        => 'chef-hat',
        'dimsum'                                         => 'chef-hat',
        'sushi'                                          => 'fish',
        'salad'                                          => 'salad',
        'soup'                                           => 'soup',
        'dal'                                            => 'soup',
        'thai'                                           => 'soup',
        'bread'                                          => 'wheat',
        'naan'                                           => 'wheat',
        'roti'                                           => 'wheat',
        'rice'                                           => 'wheat',
        'sauce'                                          => 'flame',
        'dessert'                                        => 'cake-slice',
        'cake'                                           => 'cake-slice',
        'sweet'                                          => 'cake-slice',
        'ice cream'                                      => 'ice-cream-bowl',
        'mocktail'                                       => 'martini',
        'cocktail'                                       => 'martini',
        'bar'                                            => 'martini',
        'wine'                                           => 'wine',
        'coffee'                                         => 'coffee',
        'tea'                                            => 'coffee',
        'beverage'                                       => 'cup-soda',
        'drink'                                          => 'cup-soda',
        'juice'                                          => 'cup-soda',
        // Proteins & dietary keywords
        'fish'                                           => 'fish',
        'prawn'                                          => 'fish',
        'seafood'                                        => 'fish',
        'chicken'                                        => 'drumstick',
        'mutton'                                         => 'beef',
        'lamb'                                           => 'beef',
        'beef'                                           => 'beef',
        'paneer'                                         => 'chef-hat',
        'pan asian'                                      => 'flame',
        'continental'                                    => 'utensils',
        'veg'                                            => 'leaf',
        'starter'                                        => 'flame',
    ];

    foreach ($rules as $keyword => $icon) {
        if (str_contains($normalized, $keyword)) {
            return $icon;
        }
    }

    return 'utensils';
}

/**
 * Render a category icon as a Lucide icon (or legacy Bootstrap Icon when explicitly `bi-*`).
 * Legacy emoji or empty values automatically resolve via getCategoryIcon($categoryName).
 */
function render_category_icon(string $icon, string $categoryName = ''): string {
    $trimmed = trim($icon);

    if ($trimmed !== '' && preg_match('/^bi-[a-z0-9-]+$/i', $trimmed)) {
        return '<i class="bi ' . strtolower($trimmed) . '" aria-hidden="true"></i>';
    }

    if ($trimmed !== '' && preg_match('/^[a-z][a-z0-9-]+$/i', $trimmed)) {
        $lucideName = strtolower($trimmed);
    } else {
        $lucideName = getCategoryIcon($categoryName);
    }

    return '<i data-lucide="' . escHtml($lucideName) . '" class="k10-lucide-icon" aria-hidden="true"></i>';
}
