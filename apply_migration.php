<?php
require_once __DIR__ . '/core/Database.php';
$db = \Core\Database::getInstance();
try {
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $db->exec("DROP TABLE IF EXISTS payment_methods;");
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
    
    $sql = file_get_contents(__DIR__ . '/database/migrations/002_payment_domain.sql');
    $db->exec($sql);
    $db->exec("INSERT IGNORE INTO payment_methods (id, provider_name, type) VALUES (1, 'mock', 'credit_card')");
    echo "Migration applied successfully.\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
