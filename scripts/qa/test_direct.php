<?php
define('ROOT_PATH', __DIR__);
require_once __DIR__ . '/vendor/autoload.php';

// Mock Config
$config = require __DIR__ . '/config/app.php';
\Core\Database::getInstance($config['database']);

$service = new \App\Services\SolicitudService();
$data = [
    'profesional_id' => 1,
    'especialidad_id' => 1, 
    'modalidad_id' => 1, 
    'direccion_id' => 1,
    'fecha_solicitud' => '2026-06-30',
    'hora_inicio' => '10:00',
    'hora_fin' => '11:00',
    'motivo_consulta' => 'Dolor de cabeza fuerte'
];

$result = $service->createSolicitud(2, 1, $data, '127.0.0.1', 'CLI-Test');
print_r($result);
