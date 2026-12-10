<?php
// api/menu.php — Public menu fetch + Admin CRUD
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? 'get_menu';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'get_menu':
        get_menu();
        break;
    case 'get_categories':
        get_categories();
        break;
    case 'get_item':
        get_item();
        break;
    case 'add_item':
        admin_action('add_item');
        break;
    case 'update_item':
        admin_action('update_item');
        break;
    case 'delete_item':
        admin_action('delete_item');
        break;
    case 'toggle_item':
        admin_action('toggle_item');
        break;
    case 'add_category':
        admin_action('add_category');
        break;
    case 'update_category':
        admin_action('update_category');
        break;
    case 'delete_category':
        admin_action('delete_category');
        break;
    default:
        json_response(['success' => false, 'message' => 'Invalid action'], 400);
}

function get_menu(): void {
    global $pdo;
    $cats = $pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();
    foreach ($cats as &$cat) {
        $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE category_id=? AND is_active=1 ORDER BY sort_order,id");
        $stmt->execute([$cat['id']]);
        $items = $stmt->fetchAll();
        foreach ($items as &$item) {
            $item['has_sizes'] = intval($item['has_sizes']);
            if ($item['has_sizes']) {
                $s = $pdo->prepare("SELECT * FROM item_sizes WHERE item_id=? ORDER BY sort_order");
                $s->execute([$item['id']]);
                $item['sizes'] = $s->fetchAll();
            }
            $o = $pdo->prepare("SELECT * FROM item_options WHERE item_id=?");
            $o->execute([$item['id']]);
            $item['options'] = $o->fetchAll();
        }
        $cat['items'] = $items;
    }
    json_response(['success' => true, 'categories' => $cats]);
}

function get_categories(): void {
    global $pdo;
    $cats = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();
    json_response(['success' => true, 'categories' => $cats]);
}

function get_item(): void {
    global $pdo;
    $id = intval($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id=?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) { json_response(['success' => false, 'message' => 'Item not found'], 404); }
    $item['has_sizes'] = intval($item['has_sizes']);
    if ($item['has_sizes']) {
        $s = $pdo->prepare("SELECT * FROM item_sizes WHERE item_id=? ORDER BY sort_order");
        $s->execute([$id]);
        $item['sizes'] = $s->fetchAll();
    }
    $o = $pdo->prepare("SELECT * FROM item_options WHERE item_id=?");
    $o->execute([$id]);
    $item['options'] = $o->fetchAll();
    json_response(['success' => true, 'item' => $item]);
}

function admin_action(string $act): void {
    // Verify admin
    if (session_status() === PHP_SESSION_NONE) { session_name(SESSION_NAME); session_start(); }
    if (($_SESSION['user_role'] ?? '') !== 'admin') {
        json_response(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    global $pdo;

    switch ($act) {
        case 'add_item':
        case 'update_item':
            $id          = intval($_POST['id'] ?? 0);
            $cat_id      = intval($_POST['category_id'] ?? 0);
            $name        = sanitize($_POST['name'] ?? '');
            $desc        = sanitize($_POST['description'] ?? '');
            $base_price  = floatval($_POST['base_price'] ?? 0);
            $has_sizes   = intval($_POST['has_sizes'] ?? 0);
            $is_active   = intval($_POST['is_active'] ?? 1);
            $image       = null;

            if (!$name || !$cat_id) {
                json_response(['success' => false, 'message' => 'Name and category required.']);
            }

            // Handle image upload
            if (!empty($_FILES['image']['name'])) {
                $image = upload_image($_FILES['image'], 'item');
            }

            if ($act === 'add_item') {
                if ($image) {
                    $stmt = $pdo->prepare("INSERT INTO menu_items (category_id,name,description,base_price,has_sizes,is_active,image) VALUES (?,?,?,?,?,?,?)");
                    $stmt->execute([$cat_id,$name,$desc,$base_price,$has_sizes,$is_active,$image]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO menu_items (category_id,name,description,base_price,has_sizes,is_active) VALUES (?,?,?,?,?,?)");
                    $stmt->execute([$cat_id,$name,$desc,$base_price,$has_sizes,$is_active]);
                }
                $item_id = $pdo->lastInsertId();
            } else {
                if ($image) {
                    $stmt = $pdo->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,base_price=?,has_sizes=?,is_active=?,image=? WHERE id=?");
                    $stmt->execute([$cat_id,$name,$desc,$base_price,$has_sizes,$is_active,$image,$id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE menu_items SET category_id=?,name=?,description=?,base_price=?,has_sizes=?,is_active=? WHERE id=?");
                    $stmt->execute([$cat_id,$name,$desc,$base_price,$has_sizes,$is_active,$id]);
                }
                $item_id = $id;
            }

            // Handle sizes
            if ($has_sizes) {
                $pdo->prepare("DELETE FROM item_sizes WHERE item_id=?")->execute([$item_id]);
                $sizeLabels  = $_POST['size_label'] ?? [];
                $sizePrices  = $_POST['size_price'] ?? [];
                foreach ($sizeLabels as $i => $lbl) {
                    if (empty($lbl)) continue;
                    $s = $pdo->prepare("INSERT INTO item_sizes (item_id,label,price,sort_order) VALUES (?,?,?,?)");
                    $s->execute([$item_id, sanitize($lbl), floatval($sizePrices[$i] ?? 0), $i]);
                }
            }

            json_response(['success' => true, 'message' => 'Item saved.', 'id' => $item_id]);

        case 'delete_item':
            $id = intval($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM menu_items WHERE id=?")->execute([$id]);
            json_response(['success' => true, 'message' => 'Item deleted.']);

        case 'toggle_item':
            $id  = intval($_POST['id'] ?? 0);
            $val = intval($_POST['is_active'] ?? 0);
            $pdo->prepare("UPDATE menu_items SET is_active=? WHERE id=?")->execute([$val, $id]);
            json_response(['success' => true]);

        case 'add_category':
        case 'update_category':
            $id    = intval($_POST['id'] ?? 0);
            $name  = sanitize($_POST['name'] ?? '');
            $icon  = sanitize($_POST['icon'] ?? 'bi-egg-fried');
            $order = intval($_POST['sort_order'] ?? 0);

            if (!$name) { json_response(['success' => false, 'message' => 'Name required.']); }
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

            if ($act === 'add_category') {
                $pdo->prepare("INSERT INTO categories (name,slug,icon,sort_order) VALUES (?,?,?,?)")->execute([$name,$slug,$icon,$order]);
                json_response(['success' => true, 'id' => $pdo->lastInsertId()]);
            } else {
                $pdo->prepare("UPDATE categories SET name=?,slug=?,icon=?,sort_order=? WHERE id=?")->execute([$name,$slug,$icon,$order,$id]);
                json_response(['success' => true]);
            }

        case 'delete_category':
            $id = intval($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
            json_response(['success' => true]);
    }
}
