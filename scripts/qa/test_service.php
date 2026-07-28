<?php
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Autoloader.php';
Core\Autoloader::register();
$pdo = \Core\Database::getInstance();
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM solicitudes WHERE id = 7771");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id = 7771");
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7771, 'VH-QA-2', 888, 1, 1, 1, '2026-08-01', '10:00', '11:00', 2, 100)"); 
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

$service = new \App\Services\CoordinadorService();
$res = $service->reasignar(7771, 777, '127.0.0.1');

var_dump($res);
