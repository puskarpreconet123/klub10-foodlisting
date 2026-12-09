<?php
require_once __DIR__ . '/../includes/db.php';

echo "Initializing SQLite database...\n";

try {
    $schema = file_get_contents(__DIR__ . '/schema_sqlite.sql');
    if (!$schema) {
        die("Could not read schema_sqlite.sql file.\n");
    }

    $pdo->exec($schema);
    echo "Database initialized successfully.\n";
    echo "You can now log in with email: admin@foodhouse.com, password: admin123\n";

} catch (PDOException $e) {
    echo "Error initializing database: " . $e->getMessage() . "\n";
}
