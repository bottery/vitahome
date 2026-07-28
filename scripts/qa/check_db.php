<?php
$config = require 'config/database.php';
$pdo = new PDO('mysql:host='.$config['host'].';dbname='.$config['database'].';charset='.$config['charset'], $config['username'], $config['password'], $config['options']);
echo "Admin Activo: " . $pdo->query('SELECT activo FROM usuarios WHERE id = 1')->fetchColumn() . "\n";
$profId = $pdo->query("SELECT profesional_id FROM solicitudes WHERE estado_id NOT IN (8,9,10) LIMIT 1")->fetchColumn();
echo "Prof Activo: " . $pdo->query('SELECT activo FROM usuarios WHERE id = ' . $profId)->fetchColumn() . "\n";
