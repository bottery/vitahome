<?php
require 'Core/Autoloader.php';
Core\Autoloader::register();
$db = Core\Database::getInstance()->getConnection();
$stmt = $db->query("SELECT id, nombre, codigo FROM tabla_estados ORDER BY id ASC");
$res = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($res);
