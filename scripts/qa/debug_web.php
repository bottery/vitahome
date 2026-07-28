<?php
require 'core/Autoloader.php';
Core\Autoloader::register();

define('ROOT_PATH', dirname(__DIR__));

// Config DB
$config = require 'config/database.php';
$pdo = new \PDO(
    "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}",
    $config['username'],
    $config['password'],
    $config['options']
);

$service = new \App\Services\AdminUsuariosService();
$res = $service->getUsuariosPaginated(1, 20);
echo json_encode($res['data']);
