<?php

/**
 * Script E2E de prueba para Slice 5.3 - Inicio de Atención
 */

echo "Ejecutando pruebas de Servicio directamente para validar reglas de negocio de Inicio de Atención...\n";

// Bootstrap App
define('ROOT_PATH', __DIR__);
require_once __DIR__ . '/core/Autoloader.php';
\Core\Autoloader::register();

// Load core manually needed for test
\Core\Session::start();

$pdo = \Core\Database::getInstance();
// Asegurar profesional
$pdo->exec("INSERT IGNORE INTO profesionales (id, usuario_id, total_atenciones, calificacion_promedio, disponible, acepta_nuevas_solicitudes) VALUES (1, 3, 0, 5.00, 1, 1)");

// Usuario 3 = profesional@vitahome.com (Profesional ID = 1)
$usuarioId = 3; 

$service = new \App\Services\ProfesionalService();

// Preparamos solicitudes (3 y 4)
// Solicitud 3: Estado 2 (Aceptada)
$pdo->exec("INSERT IGNORE INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) VALUES (3, 'TEST-3', 1, 1, 1, 1, 2, CURDATE(), '12:00:00', '13:00:00', 50000) ON DUPLICATE KEY UPDATE estado_id = 2, profesional_id = 1");

// Solicitud 4: Estado 2 (Aceptada)
$pdo->exec("INSERT IGNORE INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) VALUES (4, 'TEST-4', 1, 1, 1, 1, 2, CURDATE(), '14:00:00', '15:00:00', 50000) ON DUPLICATE KEY UPDATE estado_id = 2, profesional_id = 1");

// Por si había alguna otra en estado 7 de pruebas manuales, la limpiamos para no ensuciar
$pdo->exec("UPDATE solicitudes SET estado_id = 2 WHERE estado_id = 7 AND profesional_id = 1");

// Test 1: Iniciar Atención exitosamente
$res1 = $service->iniciarAtencion(3, $usuarioId);
echo "Test 1 - Iniciar Atención (Exito esperado): " . ($res1['success'] ? 'OK' : 'FAIL - ' . $res1['message']) . "\n";

// Test 2: Iniciar otra atención mientras hay una en curso (Debe fallar)
$res2 = $service->iniciarAtencion(4, $usuarioId);
echo "Test 2 - Iniciar Atención concurrente (Debe fallar): " . (!$res2['success'] ? 'OK - ' . $res2['message'] : 'FAIL') . "\n";

// Test 3: Iniciar solicitud en estado incorrecto (Limpiamos el estado 7 de la 3 y ponemos 1)
$pdo->exec("UPDATE solicitudes SET estado_id = 1 WHERE id = 3");
$res3 = $service->iniciarAtencion(3, $usuarioId);
echo "Test 3 - Iniciar Atención en estado Pendiente (Debe fallar): " . (!$res3['success'] ? 'OK - ' . $res3['message'] : 'FAIL') . "\n";

// Limpieza para dejar BD estable
$pdo->exec("UPDATE solicitudes SET estado_id = 1, profesional_id = 1 WHERE id IN (3, 4)");
