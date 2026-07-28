<?php
require 'c:\xampp\htdocs\VitaHome\core\Autoloader.php';
Core\Autoloader::register();
session_start();
$s = new App\Services\ProfesionalService();
$res = $s->finalizarAtencion(7771, 998, ['diagnostico' => 'A', 'tratamiento' => 'B']);
print_r($res);
