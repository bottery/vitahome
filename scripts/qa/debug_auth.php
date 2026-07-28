<?php
require __DIR__ . '/../vendor/autoload.php';
$app = new \Core\App();
$s = new \App\Services\AuthService();
$r = $s->login('qa_coordinador@test.com', 'Paciente2026!', '127.0.0.1');
var_dump($r);
