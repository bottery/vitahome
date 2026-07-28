<?php
require __DIR__ . '/../vendor/autoload.php';
$app = new \Core\App();
// Override IP
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$coordinadorService = new \App\Services\CoordinadorService();
$res1 = $coordinadorService->validarPago(7771, true, 'OK', 777, '127.0.0.1');
echo "Validar Pago:\n"; var_dump($res1);

$res2 = $coordinadorService->asignarProfesionalManual(7771, 2, 777, '127.0.0.1');
echo "Asignar:\n"; var_dump($res2);

$res3 = $coordinadorService->reasignar(7771, 777, '127.0.0.1');
echo "Reasignar:\n"; var_dump($res3);
