<?php
require 'core/Database.php';
$config = require 'config/app.php';
\Core\Database::getInstance(require 'config/database.php');
$db = \Core\Database::getInstance();
$stmt = $db->prepare('SELECT id, email, rol_id FROM usuarios');
$stmt->execute();
print_r($stmt->fetchAll(\PDO::FETCH_ASSOC));
$stmt2 = $db->prepare('SELECT id, usuario_id FROM profesionales');
$stmt2->execute();
print_r($stmt2->fetchAll(\PDO::FETCH_ASSOC));
