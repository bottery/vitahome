<?php
require __DIR__ . '/../vendor/autoload.php';
$app = new \Core\App();
// Override IP
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$coordinadorService = new \App\Services\CoordinadorService();
$res2 = $coordinadorService->asignarProfesionalManual(7771, 2, 777, '127.0.0.1');
var_dump($res2);
