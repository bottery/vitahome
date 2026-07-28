<?php

/**
 * Script E2E de prueba para Slice 5.4 - Finalización de Atención
 */

echo "Ejecutando pruebas de Servicio para validación de Historias Clínicas y Archivos...\n";

// Bootstrap App
define('ROOT_PATH', __DIR__);
require_once __DIR__ . '/core/Autoloader.php';
\Core\Autoloader::register();
\Core\Session::start();

$pdo = \Core\Database::getInstance();
$pdo->exec("INSERT IGNORE INTO profesionales (id, usuario_id, total_atenciones, calificacion_promedio, disponible, acepta_nuevas_solicitudes) VALUES (1, 3, 0, 5.00, 1, 1)");

$usuarioId = 3; 
$service = new \App\Services\ProfesionalService();

// Creamos un dummy file PDF real para pasar finfo
$dummyPdf = __DIR__ . '/test_dummy.pdf';
// Minimal valid PDF content
$pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \ntrailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n188\n%%EOF";
file_put_contents($dummyPdf, $pdfContent);

$archivos = [
    [
        'name' => 'test_dummy.pdf',
        'type' => 'application/pdf',
        'tmp_name' => $dummyPdf,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($dummyPdf)
    ]
];

// Preparamos solicitudes (5 y 6)
// Solicitud 5: Estado 7 (En Curso)
$pdo->exec("INSERT IGNORE INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) VALUES (5, 'TEST-5', 1, 1, 1, 1, 7, CURDATE(), '16:00:00', '17:00:00', 50000) ON DUPLICATE KEY UPDATE estado_id = 7, profesional_id = 1");

// Solicitud 6: Estado 2 (Aceptada) - No En Curso
$pdo->exec("INSERT IGNORE INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) VALUES (6, 'TEST-6', 1, 1, 1, 1, 2, CURDATE(), '17:00:00', '18:00:00', 50000) ON DUPLICATE KEY UPDATE estado_id = 2, profesional_id = 1");

$dataClinica = [
    'diagnostico' => 'Diagnóstico de prueba',
    'tratamiento' => 'Tratamiento de prueba',
    'observaciones' => 'Observaciones',
    'recomendaciones' => 'Recomendaciones',
    'requiere_seguimiento' => 0,
    'tipos_adjuntos' => ['examen'],
    'descripciones_adjuntos' => ['Prueba de laboratorio']
];

// Test 1: Finalizar Atención sin datos
$res1 = $service->finalizarAtencion(5, $usuarioId, []);
echo "Test 1 - Datos Incompletos (Debe fallar): " . (!$res1['success'] ? 'OK - ' . $res1['message'] : 'FAIL') . "\n";

// Test 2: Finalizar solicitud en estado no válido
$res2 = $service->finalizarAtencion(6, $usuarioId, $dataClinica);
echo "Test 2 - Estado no válido (Debe fallar): " . (!$res2['success'] ? 'OK - ' . $res2['message'] : 'FAIL') . "\n";

// Test 3: Finalización Exitosa sin archivos
$res3 = $service->finalizarAtencion(5, $usuarioId, $dataClinica, []);
if (!$res3['success']) {
    var_dump($res3);
}
echo "Test 3 - Finalización Exitosa sin archivos: " . ($res3['success'] ? 'OK' : 'FAIL - ' . $res3['message']) . "\n";

// Preparamos Solicitud 7 para test con archivo
$pdo->exec("INSERT IGNORE INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) VALUES (7, 'TEST-7', 1, 1, 1, 1, 7, CURDATE(), '16:00:00', '17:00:00', 50000) ON DUPLICATE KEY UPDATE estado_id = 7, profesional_id = 1");

$res4 = $service->finalizarAtencion(7, $usuarioId, $dataClinica, $archivos);
echo "Test 4 - Finalización con Archivos (Exito o Error de move_uploaded_file CLI): " . ($res4['success'] ? 'OK' : 'INFO - ' . $res4['message']) . "\n";

// Limpieza para dejar BD estable
$pdo->exec("DELETE FROM atenciones WHERE solicitud_id IN (5, 6, 7)");
$pdo->exec("UPDATE solicitudes SET estado_id = 1, profesional_id = 1 WHERE id IN (5, 6, 7)");
if (file_exists($dummyPdf)) {
    unlink($dummyPdf);
}
