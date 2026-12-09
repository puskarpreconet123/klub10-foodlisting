<?php
require_once __DIR__ . '/../includes/db.php';

echo "Seeding test coupons...\n";

try {
    $pdo->exec("INSERT OR IGNORE INTO coupons (code, type, value, min_order, active) VALUES 
        ('WELCOME10', 'percent', 10, 10.00, 1),
        ('SAVE5', 'fixed', 5.00, 15.00, 1)
    ");
    echo "Seed coupons added successfully.\n";
} catch (PDOException $e) {
    echo "Error seeding database: " . $e->getMessage() . "\n";
}
