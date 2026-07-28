<?php
require_once __DIR__ . '/core/Autoloader.php';
\Core\Autoloader::register();
use Core\Database;
$db = Database::getInstance();
$prof = $db->query("SELECT id, usuario_id FROM profesionales LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$pac = $db->query("SELECT id, usuario_id FROM pacientes LIMIT 1")->fetch(PDO::FETCH_ASSOC);
echo "Profesional: id=" . $prof['id'] . " usuario_id=" . $prof['usuario_id'] . "\n";
echo "Paciente: id=" . $pac['id'] . " usuario_id=" . $pac['usuario_id'] . "\n";
