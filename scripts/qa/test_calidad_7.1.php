<?php
/**
 * Script de Pruebas Pre-QA para EPIC 07 - Slice 7.1
 * Objetivo: Validar la creación de encuestas automáticas y la lógica de respuestas.
 */

define('ROOT_PATH', __DIR__);
require_once __DIR__ . '/core/Autoloader.php';
\Core\Autoloader::register();

use App\Models\Encuesta;
use App\Models\PreguntaEncuesta;
use App\Services\CalidadService;
use App\Services\ProfesionalService;
use Core\Database;

$db = Database::getInstance();

echo "========================================================\n";
// Insertar usuario y profesional mock si no existen
$db->exec("INSERT IGNORE INTO usuarios (id, nombre, apellido, email, password_hash, rol_id) VALUES (99, 'Test', 'Prof', 'prof@test.com', 'hash', 2)");
$db->exec("INSERT IGNORE INTO profesionales (id, usuario_id) VALUES (99, 99)");
$db->exec("INSERT IGNORE INTO usuarios (id, nombre, apellido, email, password_hash, rol_id) VALUES (100, 'Test', 'Pac', 'pac@test.com', 'hash', 1)");
$db->exec("INSERT IGNORE INTO pacientes (id, usuario_id) VALUES (99, 100)");

$db->exec("DELETE FROM respuestas_encuesta WHERE encuesta_id IN (SELECT id FROM encuestas WHERE atencion_id IN (SELECT id FROM atenciones WHERE solicitud_id = 9999))");
$db->exec("DELETE FROM encuestas WHERE atencion_id IN (SELECT id FROM atenciones WHERE solicitud_id = 9999)");
$db->exec("DELETE FROM atenciones WHERE solicitud_id = 9999");
$db->exec("DELETE FROM solicitudes WHERE id = 9999");

$db->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, estado_id, fecha_solicitud, hora_inicio, hora_fin, tarifa) 
           VALUES (9999, 'TEST-ENC', 99, 99, 1, 1, 7, CURDATE(), '10:00:00', '11:00:00', 50000)");

$profesionalUsuarioId = 99; 
$pacienteUsuarioId = 100;    
$solicitudIdTest = 9999;

// ---------------------------------------------------------
// Test 1: Creación automática de encuestas al finalizar atención
// ---------------------------------------------------------
echo "Test 1: Creación automática de encuestas al finalizar atención...\n";
$profService = new ProfesionalService();
$resFinalizar = $profService->finalizarAtencion($solicitudIdTest, $profesionalUsuarioId, [
    'diagnostico' => 'Diagnóstico de prueba',
    'tratamiento' => 'Tratamiento de prueba',
    'fecha_inicio_real' => date('Y-m-d H:i:s')
], []);

if ($resFinalizar['success']) {
    // Verificar que se crearon 2 encuestas para la atencion_id 
    $encuestas = $db->query("SELECT * FROM encuestas WHERE atencion_id = (SELECT id FROM atenciones WHERE solicitud_id = $solicitudIdTest ORDER BY id DESC LIMIT 1)")->fetchAll(PDO::FETCH_ASSOC);
    if (count($encuestas) === 2) {
        echo "  [PASÓ] Atención finalizada y se crearon 2 encuestas en estado pendiente.\n";
    } else {
        echo "  [FALLÓ] No se crearon las encuestas esperadas (Total: " . count($encuestas) . ").\n";
    }
} else {
    echo "  [FALLÓ] Error al finalizar atención: " . $resFinalizar['message'] . "\n";
}

// ---------------------------------------------------------
// Test 2: Catálogo de preguntas activo
// ---------------------------------------------------------
echo "\nTest 2: Consulta de catálogo de preguntas...\n";
$calidadService = new CalidadService();
$preguntas = $calidadService->getPreguntas('paciente_a_profesional');
if (count($preguntas) === 5) {
    echo "  [PASÓ] Se obtuvieron 5 preguntas para el paciente.\n";
} else {
    echo "  [FALLÓ] Cantidad incorrecta de preguntas para el paciente: " . count($preguntas) . "\n";
}

// ---------------------------------------------------------
// Test 3: Encuestas Pendientes
// ---------------------------------------------------------
echo "\nTest 3: Listar encuestas pendientes...\n";
$pendientesPaciente = $calidadService->getEncuestasPendientes($pacienteUsuarioId);
$encontrada = false;
$encuestaIdPaciente = 0;
foreach ($pendientesPaciente as $pend) {
    if ($pend['solicitud_codigo'] && $pend['direccion'] === 'paciente_a_profesional') {
        $encontrada = true;
        $encuestaIdPaciente = $pend['encuesta_id'];
    }
}
if ($encontrada) {
    echo "  [PASÓ] El paciente tiene la encuesta pendiente.\n";
} else {
    echo "  [FALLÓ] No se encontró la encuesta pendiente para el paciente.\n";
}

// ---------------------------------------------------------
// Test 4: Responder encuesta (Pacientes)
// ---------------------------------------------------------
echo "\nTest 4: Responder encuesta exitosamente (Paciente a Profesional)...\n";
// Respuestas simuladas (ID de la pregunta => puntuación)
$respuestasPaciente = [];
foreach ($preguntas as $preg) {
    $respuestasPaciente[$preg['id']] = 5; // Puntuación perfecta
}

$resResp = $calidadService->responderEncuesta($encuestaIdPaciente, $pacienteUsuarioId, $respuestasPaciente, "Excelente atención, muy recomendado.");
if ($resResp['success']) {
    $encuestaMod = $db->query("SELECT estado, puntuacion_promedio FROM encuestas WHERE id = $encuestaIdPaciente")->fetch(PDO::FETCH_ASSOC);
    if ($encuestaMod['estado'] === 'respondida' && $encuestaMod['puntuacion_promedio'] == 5.00) {
        echo "  [PASÓ] Encuesta respondida, estado y promedio actualizados correctamente.\n";
    } else {
        echo "  [FALLÓ] La encuesta no reflejó el estado o el promedio correcto.\n";
    }
} else {
    echo "  [FALLÓ] Error al responder: " . $resResp['message'] . "\n";
}

// ---------------------------------------------------------
// Test 5: Prevención de respuesta duplicada
// ---------------------------------------------------------
echo "\nTest 5: Validar idempotencia y prevención de respuesta duplicada...\n";
$resRespDup = $calidadService->responderEncuesta($encuestaIdPaciente, $pacienteUsuarioId, $respuestasPaciente, "Intento doble");
if (!$resRespDup['success'] && strpos($resRespDup['message'], 'ya fue respondida') !== false) {
    echo "  [PASÓ] Se previno correctamente el doble envío de la misma encuesta.\n";
} else {
    echo "  [FALLÓ] No se bloqueó la encuesta duplicada. Mensaje: " . $resRespDup['message'] . "\n";
}

// ---------------------------------------------------------
// Test 6: Validar límites de puntuación
// ---------------------------------------------------------
echo "\nTest 6: Validar límites de puntuación (ej. 6 puntos)...\n";
// Obtenemos la del profesional
$pendientesProf = $calidadService->getEncuestasPendientes($profesionalUsuarioId);
$encuestaIdProf = 0;
foreach ($pendientesProf as $pend) {
    if ($pend['direccion'] === 'profesional_a_paciente') {
        $encuestaIdProf = $pend['encuesta_id'];
    }
}

$preguntasProf = $calidadService->getPreguntas('profesional_a_paciente');
$respuestasInvalidas = [];
foreach ($preguntasProf as $preg) {
    $respuestasInvalidas[$preg['id']] = 6; // Puntuación inválida
}

$resRespInvalida = $calidadService->responderEncuesta($encuestaIdProf, $profesionalUsuarioId, $respuestasInvalidas, "Intento inválido");
if (!$resRespInvalida['success'] && strpos($resRespInvalida['message'], 'entre 1 y 5') !== false) {
    echo "  [PASÓ] Se bloquearon correctamente las respuestas con puntuación fuera de rango.\n";
} else {
    echo "  [FALLÓ] Se aceptaron respuestas fuera de rango. Mensaje: " . $resRespInvalida['message'] . "\n";
}


echo "\n========================================================\n";
echo "FIN DE LAS PRUEBAS PRE-QA\n";
echo "========================================================\n";

// Limpieza final
$db->exec("DELETE FROM respuestas_encuesta WHERE encuesta_id IN (SELECT id FROM encuestas WHERE atencion_id IN (SELECT id FROM atenciones WHERE solicitud_id = 9999))");
$db->exec("DELETE FROM encuestas WHERE atencion_id IN (SELECT id FROM atenciones WHERE solicitud_id = 9999)");
$db->exec("DELETE FROM atenciones WHERE solicitud_id = 9999");
$db->exec("DELETE FROM solicitudes WHERE id = 9999");
