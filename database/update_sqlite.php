<?php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain');
echo "Updating database schema for coupons...\n";

try {
    // 1. Create coupons table
    $pdo->exec("CREATE TABLE IF NOT EXISTS coupons (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL UNIQUE,
        type TEXT CHECK(type IN ('percent', 'fixed')) NOT NULL DEFAULT 'percent',
        value REAL NOT NULL,
        min_order REAL DEFAULT 0.00,
        active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Coupons table checked/created.\n";

    // 2. Add columns to orders table
    $columns = [];
    $stmt = $pdo->query("PRAGMA table_info(orders)");
    while ($row = $stmt->fetch()) {
        $columns[] = $row['name'];
    }

    if (!in_array('coupon_code', $columns)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN coupon_code TEXT DEFAULT NULL");
        echo "Added coupon_code column to orders table.\n";
    } else {
        echo "coupon_code column already exists in orders table.\n";
    }

    if (!in_array('discount_amount', $columns)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN discount_amount REAL DEFAULT 0.00");
        echo "Added discount_amount column to orders table.\n";
    } else {
        echo "discount_amount column already exists in orders table.\n";
    }

    echo "Database schema updated successfully.\n";

} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage() . "\n";
}
