<?php
$config = require 'config/database.php';
$pdo = new PDO("mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}", $config['username'], $config['password'], $config['options']);
$pdo->exec('UPDATE usuarios SET rol_id=2 WHERE id=2');
$pdo->exec('INSERT INTO solicitudes (paciente_id, profesional_id, estado_id, servicio_id, fecha_solicitud) VALUES (4, 2, 2, 1, NOW())');
echo "OK";
