<?php
require __DIR__ . '/app/Core/Database.php';
$db = \Core\Database::getInstance();
$stmt = $db->query('SELECT * FROM estados');
print_r($stmt->fetchAll(\PDO::FETCH_ASSOC));
