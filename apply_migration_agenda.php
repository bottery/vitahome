<?php
require_once __DIR__ . '/core/Database.php';
$db = \Core\Database::getInstance();
$sql = file_get_contents(__DIR__ . '/database/migrations/003_agenda_domain.sql');
try {
    $db->exec($sql);
    echo "Migration applied successfully.\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
