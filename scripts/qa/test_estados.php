<?php
require_once __DIR__ . '/core/Database.php';
$config = require __DIR__ . '/config/app.php';
$db = \Core\Database::getInstance($config['database']);

$stmt = $db->query('SELECT * FROM tabla_estados');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
