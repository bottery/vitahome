<?php

/**
 * Script E2E de prueba para Slice 5.2 - Aceptación y Rechazo
 */


// Bootstrap de la aplicación minimalista para tests
define('ROOT_PATH', __DIR__);
require_once __DIR__ . '/core/Autoloader.php';
\Core\Autoloader::register();

// Load core manually needed for test
\Core\Session::start();

echo "Ejecutando pruebas de Servicio directamente para validar reglas de negocio y transacciones...\n";

$pdo = \Core\Database::getInstance();
$pdo->exec("INSERT IGNORE INTO profesionales (id, usuario_id, total_atenciones, calificacion_promedio, disponible, acepta_nuevas_solicitudes) VALUES (1, 3, 0, 5.00, 1, 1)");

// Usuario 3 = profesional@vitahome.com (Profesional ID = 1)
$usuarioId = 3; 
$stmt = $pdo->query("SELECT * FROM profesionales");
$profs = $stmt->fetchAll(\PDO::FETCH_ASSOC);
print_r($profs);

$service = new \App\Services\ProfesionalService();

// Forzamos la solicitud 1 a estar PENDIENTE (estado_id = 1) para el Profesional 1
$pdo->exec("INSERT IGNORE INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) VALUES (1, 'TEST-1', 1, 1, 1, 1, 1, CURDATE(), '10:00:00', '11:00:00', 50000) ON DUPLICATE KEY UPDATE estado_id = 1, profesional_id = 1, fecha_solicitud = CURDATE(), hora_inicio = '10:00:00', hora_fin = '11:00:00'");

// Test 1: Aceptar Exitosamente
$res = $service->procesarDecision(1, $usuarioId, 'ACEPTAR');
echo "Test Aceptar: " . ($res['success'] ? 'OK' : 'FAIL - ' . $res['message']) . "\n";

// Test 2: Aceptar misma solicitud (Doble Aceptación)
$res2 = $service->procesarDecision(1, $usuarioId, 'ACEPTAR');
echo "Test Doble Aceptacion (Debe Fallar): " . (!$res2['success'] ? 'OK' : 'FAIL') . " - " . $res2['message'] . "\n";

// Forzamos la solicitud 2 a estar PENDIENTE en el mismo horario
$pdo->exec("INSERT IGNORE INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) VALUES (2, 'TEST-2', 1, 1, 1, 1, 1, CURDATE(), '10:30:00', '11:30:00', 50000) ON DUPLICATE KEY UPDATE estado_id = 1, profesional_id = 1, fecha_solicitud = CURDATE(), hora_inicio = '10:30:00', hora_fin = '11:30:00'");

// Test 3: Aceptar solicitud con Overlap
$res3 = $service->procesarDecision(2, $usuarioId, 'ACEPTAR');
echo "Test Overlap (Debe Fallar): " . (!$res3['success'] ? 'OK' : 'FAIL') . " - " . $res3['message'] . "\n";

// Test 4: Rechazar solicitud sin motivo
$res4 = $service->procesarDecision(2, $usuarioId, 'RECHAZAR', '');
echo "Test Rechazo Sin Motivo (Debe Fallar): " . (!$res4['success'] ? 'OK' : 'FAIL') . " - " . $res4['message'] . "\n";

// Test 5: Rechazar solicitud con motivo
$res5 = $service->procesarDecision(2, $usuarioId, 'RECHAZAR', 'Clima Extremo');
echo "Test Rechazo Con Motivo (Exito): " . ($res5['success'] ? 'OK' : 'FAIL - ' . $res5['message']) . "\n";

// Verificar que la solicitud 2 no tiene profesional (Devuelta al pool)
$stmt = $pdo->query("SELECT profesional_id FROM solicitudes WHERE id = 2");
$sol = $stmt->fetch(\PDO::FETCH_ASSOC);
echo "Test Desasignacion: " . (is_null($sol['profesional_id']) ? 'OK' : 'FAIL') . "\n";

// Limpieza para dejar la BD estable (Devolvemos al estado base)
$pdo->exec("UPDATE solicitudes SET estado_id = 1, profesional_id = 1 WHERE id IN (1, 2)");
