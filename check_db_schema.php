<?php
require 'app/Core/Database.php';
$db = \Core\Database::getInstance();

$stmt = $db->query('DESCRIBE tarifas');
print_r($stmt->fetchAll(\PDO::FETCH_ASSOC));

$stmt = $db->query('DESCRIBE especialidades');
print_r($stmt->fetchAll(\PDO::FETCH_ASSOC));

$stmt = $db->query('DESCRIBE solicitudes');
print_r($stmt->fetchAll(\PDO::FETCH_ASSOC));
