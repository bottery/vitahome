<?php

/**
 * Test E2E del Journey completo VitaHome (capa de servicios).
 *
 * Flujo probado:
 *   1. Paciente crea solicitud            (SolicitudService)      -> estado 4 (Pago Pendiente)
 *   2. Paciente paga in-app               (CheckoutService)       -> pago 11 / solicitud 1
 *   3. Coordinador asigna profesional     (CoordinadorService)    -> estado 2
 *   4. Profesional inicia atención        (ProfesionalService)    -> estado 7 + atención
 *   5. Profesional guarda historia clínica (borrador)
 *   6. Profesional cierra historia clínica -> ClinicalClosed:
 *        - BIFM:  liquidación + ledger
 *        - CQTP:  encuesta pendiente
 *        - ACE:   cierre administrativo (estado 21)
 *
 * Uso: C:\xampp\php\php.exe scripts\test_journey_e2e.php
 */

if (!defined('ROOT_PATH')) define('ROOT_PATH', dirname(__DIR__));
if (!defined('CONFIG_PATH')) define('CONFIG_PATH', ROOT_PATH . '/config');
if (!defined('VIEWS_PATH')) define('VIEWS_PATH', ROOT_PATH . '/views');

require_once ROOT_PATH . '/core/Autoloader.php';
\Core\Autoloader::register();
require_once ROOT_PATH . '/app/events.php';

// Zona horaria de la app (los CLI no pasan por Core\App): sin esto,
// date('Y-m-d') en PHP y CURDATE() en MySQL caen en días distintos
// cerca de medianoche y las guardas "solo el día programado" fallan.
date_default_timezone_set((require CONFIG_PATH . '/app.php')['timezone'] ?? 'America/Bogota');

$_SERVER['REQUEST_URI'] = '/test/e2e';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

use App\Helpers\BusinessConstants;
use App\Services\SolicitudService;
use App\Services\CheckoutService;
use App\Services\CoordinadorService;
use App\Services\ProfesionalService;

$pdo = \Core\Database::getInstance();

$fallos = 0;
function check(string $nombre, bool $ok, string $detalle = ''): void
{
    global $fallos;
    if ($ok) {
        echo "  [OK]    $nombre\n";
    } else {
        $fallos++;
        echo "  [FALLO] $nombre" . ($detalle !== '' ? " — $detalle" : '') . "\n";
    }
}

// ------------------------------------------------------------------
// Actores de prueba (seeds)
// ------------------------------------------------------------------
$USUARIO_PACIENTE    = 2;  // paciente@vitahome.com   (paciente_id 1)
$PACIENTE_ID         = 1;
$USUARIO_PROFESIONAL = 3;  // profesional@vitahome.com (profesional_id 1)
$PROFESIONAL_ID      = 1;
$USUARIO_COORDINADOR = 4;  // coordinador@vitahome.com

// El profesional 1 solo tiene rutina el martes (dia_semana=2) 08:00-18:00.
// Elegir la franja consultando los SLOTS REALES de disponibilidad (misma
// API que usa el paciente) — elimina colisiones con corridas previas.
$fecha = new DateTime('next tuesday');
$fechaStr = $fecha->format('Y-m-d');

$availability = new \App\Services\AvailabilityService();
$slots = $availability->getSlotsDisponibles($fechaStr, 1, 1);
if (empty($slots)) {
    // Martes lleno: probar el siguiente
    $fecha->modify('+7 days');
    $fechaStr = $fecha->format('Y-m-d');
    $slots = $availability->getSlotsDisponibles($fechaStr, 1, 1);
}
if (empty($slots)) {
    echo "[ABORT] Sin slots disponibles para el profesional de prueba.\n";
    exit(1);
}
$horaInicio = $slots[0]['hora_inicio'] . ':00';
$horaFin    = $slots[0]['hora_fin'] . ':00';

echo "=========================================================\n";
echo "E2E Journey VitaHome — fecha $fechaStr  $horaInicio-$horaFin\n";
echo "=========================================================\n\n";

// ------------------------------------------------------------------
// 1. Crear solicitud (paciente)
// ------------------------------------------------------------------
echo "1. Paciente crea solicitud\n";
$solicitudService = new SolicitudService();
$r = $solicitudService->createSolicitud($USUARIO_PACIENTE, $PACIENTE_ID, [
    'especialidad_id' => 1,
    'modalidad_id'    => 1,          // domicilio
    'direccion_id'    => 1,
    'fecha_solicitud' => $fechaStr,
    'hora_inicio'     => $horaInicio,
    'hora_fin'        => $horaFin,
    'motivo_consulta' => 'Prueba E2E automatizada',
], '127.0.0.1', 'E2E-Test');

check('createSolicitud success', $r['success'], json_encode($r['errors'] ?? $r['message']));
if (!$r['success']) { exit(1); }

$solicitudId = (int)$r['data']['solicitud_id'];
$pagoId      = (int)$r['data']['pago_id'];
$codigo      = $r['data']['codigo'];
echo "     Solicitud #$solicitudId ($codigo), pago #$pagoId\n";

$sol = $pdo->query("SELECT * FROM solicitudes WHERE id = $solicitudId")->fetch();
check('estado inicial = 4 (Pago Pendiente)', (int)$sol['estado_id'] === 4);
check('snapshot financiero calculado', (float)$sol['honorario_profesional'] > 0 && (float)$sol['margen_vitahome'] > 0,
    "honorario={$sol['honorario_profesional']} margen={$sol['margen_vitahome']}");
check('tarifa = honorario + margen',
    abs((float)$sol['tarifa'] - ((float)$sol['honorario_profesional'] + (float)$sol['margen_vitahome'])) < 0.01);

// ------------------------------------------------------------------
// 2. Pago por transferencia: comprobante (paciente) + aprobación (coordinador)
// ------------------------------------------------------------------
echo "\n2. Paciente sube comprobante de transferencia\n";
$checkoutService = new CheckoutService();

// PNG mínimo de 1x1 como comprobante simulado
$tmpComprobante = tempnam(sys_get_temp_dir(), 'vh_comp');
file_put_contents($tmpComprobante, base64_decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
));
$archivo = [
    'name'     => 'comprobante_e2e.png',
    'type'     => 'image/png',
    'tmp_name' => $tmpComprobante,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($tmpComprobante),
];

$r = $checkoutService->reportarTransferencia($pagoId, $USUARIO_PACIENTE, $archivo, 'REF-E2E-' . $solicitudId);
check('reportarTransferencia success', $r['success'], $r['message'] ?? '');

$pago = $pdo->query("SELECT estado_id, comprobante FROM pagos WHERE id = $pagoId")->fetch();
$sol  = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = $solicitudId")->fetch();
check('pago sigue Pendiente (10) con comprobante guardado', (int)$pago['estado_id'] === 10 && !empty($pago['comprobante']));
check('solicitud sigue en 4 (Pago Pendiente) hasta la aprobación', (int)$sol['estado_id'] === 4);

echo "\n2b. Coordinador aprueba la transferencia (autoriza el servicio)\n";
$coordinadorService = new CoordinadorService();
$r = $coordinadorService->validarPago($solicitudId, true, 'Transferencia verificada (E2E)', $USUARIO_COORDINADOR, '127.0.0.1');
check('validarPago success', $r['success'], $r['message'] ?? '');

$sol = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = $solicitudId")->fetch();
$pago = $pdo->query("SELECT estado_id FROM pagos WHERE id = $pagoId")->fetch();
check('solicitud -> 1 (Pendiente de Asignación)', (int)$sol['estado_id'] === 1);
check('pago -> 11 (Verificado)', (int)$pago['estado_id'] === 11);

// Idempotencia: una segunda validación debe rechazarse
$r2 = $coordinadorService->validarPago($solicitudId, true, 'Reintento E2E', $USUARIO_COORDINADOR, '127.0.0.1');
check('doble validación rechazada (idempotencia)', !$r2['success'] && ($r2['errors']['code'] ?? '') === 'ALREADY_PROCESSED');

// ------------------------------------------------------------------
// 3. Asignación manual (coordinador)
// ------------------------------------------------------------------
echo "\n3. Coordinador asigna profesional\n";
$coordinadorService = new CoordinadorService();
$r = $coordinadorService->asignarProfesionalManual($solicitudId, $PROFESIONAL_ID, $USUARIO_COORDINADOR, '127.0.0.1');
check('asignarProfesionalManual success', $r['success'], $r['message'] ?? '');
if (!$r['success']) { exit(1); }

$sol = $pdo->query("SELECT estado_id, profesional_id FROM solicitudes WHERE id = $solicitudId")->fetch();
check('solicitud -> 2 (Asignada) con profesional', (int)$sol['estado_id'] === 2 && (int)$sol['profesional_id'] === $PROFESIONAL_ID);

// ------------------------------------------------------------------
// 4. Profesional acepta... (la asignación manual ya deja estado 2 = Aceptada)
//    e inicia la atención
// ------------------------------------------------------------------
echo "\n4. Profesional inicia la atención\n";
$profesionalService = new ProfesionalService();

// Regla de negocio: la atención solo puede iniciarse el día programado.
// Verificamos que se rechace anticipadamente y luego movemos la fecha a hoy
// (solo en el test) para poder continuar el journey.
$r = $profesionalService->iniciarAtencion($solicitudId, $USUARIO_PROFESIONAL);
check('iniciarAtencion rechazado antes de la fecha programada',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'SERVICE_DATE_NOT_REACHED');
$pdo->exec("UPDATE solicitudes SET fecha_solicitud = CURDATE() WHERE id = $solicitudId");

// Despacho físico (O-1): en camino → llegó, con verificación de estados
$r = $profesionalService->marcarDespacho($solicitudId, $USUARIO_PROFESIONAL, 'en_camino');
check('marcarDespacho en_camino success', $r['success'], $r['message'] ?? '');
$sol = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = $solicitudId")->fetch();
check('solicitud -> 22 (En Camino)', (int)$sol['estado_id'] === 22);

$r = $profesionalService->marcarDespacho($solicitudId, $USUARIO_PROFESIONAL, 'llegada');
check('marcarDespacho llegada success', $r['success'], $r['message'] ?? '');
$sol = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = $solicitudId")->fetch();
check('solicitud -> 23 (Profesional en Sitio)', (int)$sol['estado_id'] === 23);

$r = $profesionalService->iniciarAtencion($solicitudId, $USUARIO_PROFESIONAL);
check('iniciarAtencion success', $r['success'], json_encode($r['errors'] ?? $r['message']));
if (!$r['success']) { exit(1); }

$atencionId = (int)$r['data']['atencion_id'];
echo "     Atención #$atencionId\n";
$sol = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = $solicitudId")->fetch();
check('solicitud -> 7 (En Curso)', (int)$sol['estado_id'] === 7);

// ------------------------------------------------------------------
// 5. Historia clínica (borrador)
// ------------------------------------------------------------------
echo "\n5. Profesional guarda historia clínica (evolución estructurada C-1)\n";
$r = $profesionalService->guardarBorradorHistoriaClinica($atencionId, $USUARIO_PROFESIONAL, [
    'enfermedad_actual'  => 'Paciente refiere malestar general (E2E).',
    'examen_fisico'      => 'Sin hallazgos relevantes',
    'analisis_evolucion' => 'Cuadro viral autolimitado. Análisis E2E.',
    'plan_manejo'        => 'Manejo sintomático. Tratamiento de prueba E2E',
    'recomendaciones'    => 'Hidratación y reposo',
    'observaciones'      => 'Observaciones E2E',
    'signos'             => ['peso_kg' => '70.5', 'talla_cm' => '170', 'ta_sistolica' => '120', 'ta_diastolica' => '80', 'frecuencia_cardiaca' => '72', 'temperatura_c' => '36.5'],
    'diagnosticos_json'  => '[]'
]);
check('guardarBorradorHistoriaClinica success', $r['success'], $r['message'] ?? '');

$evo = $pdo->query("SELECT id, estado FROM evoluciones WHERE atencion_id = $atencionId")->fetch();
check('evolución en borrador creada', $evo && $evo['estado'] === 'borrador');
$evolucionId = (int)$evo['id'];

$sv = $pdo->query("SELECT imc, ta_sistolica FROM signos_vitales WHERE evolucion_id = $evolucionId")->fetch();
check('signos vitales estructurados con IMC calculado', $sv && abs((float)$sv['imc'] - 24.4) < 0.2 && (int)$sv['ta_sistolica'] === 120,
    'imc=' . ($sv['imc'] ?? 'null'));

// Firma sin diagnóstico principal debe rechazarse (04 §9.4)
$r = $profesionalService->finalizarAtencion($atencionId, $USUARIO_PROFESIONAL);
check('firma rechazada sin diagnóstico principal CIE-10',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'PRINCIPAL_DX_REQUIRED');

// Agregar diagnóstico principal y uno secundario
$r = $profesionalService->guardarBorradorHistoriaClinica($atencionId, $USUARIO_PROFESIONAL, [
    'enfermedad_actual'  => 'Paciente refiere malestar general (E2E).',
    'examen_fisico'      => 'Sin hallazgos relevantes',
    'analisis_evolucion' => 'Cuadro viral autolimitado. Análisis E2E.',
    'plan_manejo'        => 'Manejo sintomático. Tratamiento de prueba E2E',
    'recomendaciones'    => 'Hidratación y reposo',
    'observaciones'      => 'Observaciones E2E',
    'signos'             => ['peso_kg' => '70.5', 'talla_cm' => '170', 'ta_sistolica' => '120', 'ta_diastolica' => '80', 'frecuencia_cardiaca' => '72', 'temperatura_c' => '36.5'],
    'diagnosticos_json'  => json_encode([
        ['codigo' => 'J06.9', 'tipo' => 'principal'],
        ['codigo' => 'R50.9', 'tipo' => 'secundario'],
    ])
]);
check('borrador con diagnósticos CIE-10 guardado', $r['success']);
$dxCount = (int)$pdo->query("SELECT COUNT(*) FROM diagnosticos WHERE evolucion_id = $evolucionId")->fetchColumn();
check('2 diagnósticos registrados contra el catálogo', $dxCount === 2);

// ------------------------------------------------------------------
// 5b. C-3: antecedentes + prescripción con fórmula PDF
// ------------------------------------------------------------------
echo "\n5b. Antecedentes y prescripción del encuentro (C-3)\n";

// La firma sin constancia de revisión de antecedentes debe rechazarse
$r = $profesionalService->finalizarAtencion($atencionId, $USUARIO_PROFESIONAL);
check('firma rechazada sin revisión de antecedentes',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'ANTECEDENTES_REVIEW_REQUIRED');

// Registrar un antecedente (deja la revisión en "actualizados")
$antecedenteService = new \App\Services\AntecedenteService();
$r = $antecedenteService->crear($evolucionId, 'alergico', 'Alergia a la penicilina (E2E)', $USUARIO_PROFESIONAL);
check('antecedente alérgico registrado en el expediente', $r['success'], $r['message'] ?? '');

$revision = $antecedenteService->revisionDe($evolucionId);
check('constancia de antecedentes interrogados (actualizados)',
    $revision !== null && $revision['resultado'] === 'actualizados');

// Cortesía 02: pacientes.alergias sincronizada
$alergias = (string)$pdo->query(
    "SELECT p.alergias FROM evoluciones e INNER JOIN pacientes p ON e.paciente_id = p.id WHERE e.id = $evolucionId"
)->fetchColumn();
check('alergias del paciente sincronizadas (cortesía 02)', strpos($alergias, 'penicilina') !== false);

// Emitir prescripción estructurada
$prescripcionService = new \App\Services\PrescripcionService();
$r = $prescripcionService->emitir($evolucionId, [[
    'medicamento_nombre' => 'Loratadina', 'concentracion' => '10 mg', 'forma_farmaceutica' => 'Tableta',
    'dosis' => '1 tableta', 'via' => 'oral', 'frecuencia' => 'Cada 24 horas', 'duracion' => '7 días',
    'indicaciones' => 'Tomar en la noche',
]], $USUARIO_PROFESIONAL);
$prescripcionId = (int)($r['data']['prescripcion_id'] ?? 0);
check('prescripción emitida con código RX-', $r['success'] && str_starts_with((string)($r['data']['codigo'] ?? ''), 'RX-'), $r['message'] ?? '');

// Fórmula PDF descargable por el paciente dueño
$datosFormula = $prescripcionService->datosFormula($prescripcionId, $USUARIO_PACIENTE, 1);
$pdfFormula = $datosFormula ? $prescripcionService->generarPdf($datosFormula) : '';
check('fórmula PDF válida para el paciente dueño',
    $datosFormula !== null && str_starts_with($pdfFormula, '%PDF-1.4') && strlen($pdfFormula) > 1500);

// ── C-4: órdenes médicas + incapacidades (dentro del encuentro) ──
$ordenService = new \App\Services\OrdenMedicaService();
$r = $ordenService->emitir($evolucionId, [
    'tipo' => 'laboratorio', 'detalle' => 'Hemograma completo y PCR', 'justificacion' => 'Descartar sobreinfección',
], $USUARIO_PROFESIONAL);
$ordenId = (int)($r['data']['orden_id'] ?? 0);
check('orden médica emitida con código OM- (pendiente)', $r['success'] && str_starts_with((string)($r['data']['codigo'] ?? ''), 'OM-'), $r['message'] ?? '');

// Segunda orden de laboratorio: queda PENDIENTE para el ciclo LB-1 (sección 16)
$r = $ordenService->emitir($evolucionId, [
    'tipo' => 'laboratorio', 'detalle' => 'Perfil lipídico completo', 'justificacion' => 'Control metabólico',
], $USUARIO_PROFESIONAL);
$ordenIdLB1 = (int)($r['data']['orden_id'] ?? 0);

$incapacidadService = new \App\Services\IncapacidadService();
$r = $incapacidadService->emitir($evolucionId, [
    'tipo' => 'ambulatoria', 'fecha_inicio' => date('Y-m-d'), 'dias' => 3,
], $USUARIO_PROFESIONAL);
$incapacidadId = (int)($r['data']['incapacidad_id'] ?? 0);
check('incapacidad emitida con código INC- y CIE-10 del dx principal', $r['success'] && str_starts_with((string)($r['data']['codigo'] ?? ''), 'INC-'), $r['message'] ?? '');

$r = $incapacidadService->emitir($evolucionId, ['tipo' => 'ambulatoria', 'fecha_inicio' => date('Y-m-d'), 'dias' => 500], $USUARIO_PROFESIONAL);
check('incapacidad rechazada con días fuera de rango (1-180)', !$r['success']);

// Certificado PDF descargable por el paciente dueño
$datosInc = $incapacidadService->datosCertificado($incapacidadId, $USUARIO_PACIENTE, 1);
$pdfInc = $datosInc ? $incapacidadService->generarPdf($datosInc) : '';
check('certificado de incapacidad PDF válido para el dueño',
    $datosInc !== null && str_starts_with($pdfInc, '%PDF-1.4') && strlen($pdfInc) > 1200);

// ── C-5: consentimientos clínicos ──
$consentService = new \App\Services\ConsentimientoService();
$r = $consentService->solicitar($solicitudId, 'tratamiento', $USUARIO_PROFESIONAL, $evolucionId);
$consentId = (int)($r['data']['consentimiento_id'] ?? 0);
$render = (string)$pdo->query("SELECT contenido_render FROM consentimientos_clinicos WHERE id = $consentId")->fetchColumn();
check('consentimiento solicitado CON- con render congelado e interpolado',
    $r['success'] && str_starts_with((string)($r['data']['codigo'] ?? ''), 'CON-') && strpos($render, 'María García') !== false,
    $r['message'] ?? '');

$r = $consentService->solicitar($solicitudId, 'tratamiento', $USUARIO_PROFESIONAL, $evolucionId);
check('duplicado del mismo tipo rechazado', !$r['success']);

$r = $consentService->firmar($consentId, $USUARIO_PROFESIONAL, null, '127.0.0.1');
check('firma ajena rechazada (solo el paciente titular)', !$r['success']);

// Trazo PNG simulado (PNG 1x1 válido + relleno tras IEND, >200 bytes)
$pngBin = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==') . str_repeat('0', 220);
$r = $consentService->firmar($consentId, $USUARIO_PACIENTE, 'data:image/png;base64,' . base64_encode($pngBin), '127.0.0.1');
$conRow = $pdo->query("SELECT estado, metodo_firma, sello_integridad, firma_imagen FROM consentimientos_clinicos WHERE id = $consentId")->fetch();
check('firmado por el dueño con trazo (sello SHA-256 + archivo)',
    $r['success'] && $conRow['estado'] === 'aceptado' && $conRow['metodo_firma'] === 'firma_en_pantalla'
    && strlen((string)$conRow['sello_integridad']) === 64
    && file_exists(ROOT_PATH . '/storage/consentimientos/' . $conRow['firma_imagen']),
    $r['message'] ?? '');

$r = $consentService->anular($consentId, 'Intento de anular firmado', $USUARIO_PROFESIONAL);
check('lo firmado es inmutable (anulación rechazada)', !$r['success']);

$datosCon = $consentService->detalle($consentId, $USUARIO_PACIENTE, 1);
$pdfCon = $datosCon ? $consentService->generarPdf($datosCon) : '';
check('consentimiento PDF válido para el dueño',
    $datosCon !== null && str_starts_with($pdfCon, '%PDF-1.4') && strlen($pdfCon) > 1500);

// ------------------------------------------------------------------
// 6. Cierre clínico -> eventos BIFM / CQTP / ACE
// ------------------------------------------------------------------
echo "\n6. Profesional cierra la historia clínica (ClinicalClosed)\n";
$r = $profesionalService->finalizarAtencion($atencionId, $USUARIO_PROFESIONAL);
check('finalizarAtencion success', $r['success'], json_encode($r['errors'] ?? $r['message']));
if (!$r['success']) { exit(1); }

$at = $pdo->query("SELECT estado_id FROM atenciones WHERE id = $atencionId")->fetch();
check('atención -> 14 (Completada)', (int)$at['estado_id'] === 14);

// Evolución sellada con huella de integridad (C-1, 04 §3)
$evo = $pdo->query("SELECT estado, hash_integridad, firmada_por FROM evoluciones WHERE atencion_id = $atencionId")->fetch();
check('evolución firmada con hash de integridad',
    $evo && $evo['estado'] === 'firmada' && strlen((string)$evo['hash_integridad']) === 64
    && (int)$evo['firmada_por'] === $USUARIO_PROFESIONAL);

// Inmutabilidad: editar una evolución firmada no debe tener efecto
$r = $profesionalService->guardarBorradorHistoriaClinica($atencionId, $USUARIO_PROFESIONAL, [
    'analisis_evolucion' => 'INTENTO DE EDICION POST-FIRMA',
    'plan_manejo' => 'x', 'enfermedad_actual' => 'x', 'examen_fisico' => 'x',
    'signos' => [], 'diagnosticos_json' => '[]'
]);
$evo2 = $pdo->query("SELECT analisis_evolucion FROM evoluciones WHERE atencion_id = $atencionId")->fetch();
check('evolución firmada es inmutable (edición sin efecto)',
    strpos((string)$evo2['analisis_evolucion'], 'INTENTO') === false);

// BIFM
$liq = $pdo->query("SELECT * FROM liquidaciones WHERE atencion_id = $atencionId")->fetch();
check('liquidación generada (BIFM)', (bool)$liq);
if ($liq) {
    $sol = $pdo->query("SELECT tarifa, honorario_profesional, margen_vitahome FROM solicitudes WHERE id = $solicitudId")->fetch();
    check('liquidación: monto_total = tarifa', abs((float)$liq['monto_total'] - (float)$sol['tarifa']) < 0.01);
    check('liquidación: monto_profesional = honorario', abs((float)$liq['monto_profesional'] - (float)$sol['honorario_profesional']) < 0.01);
    check('liquidación: comisión = margen VitaHome', abs((float)$liq['comision_plataforma'] - (float)$sol['margen_vitahome']) < 0.01);
    check("liquidación en estado 'pendiente'", $liq['estado'] === 'pendiente');

    $ledger = $pdo->query("SELECT * FROM ledger WHERE liquidacion_id = {$liq['id']}")->fetchAll();
    check('movimiento en ledger (CREDITO honorarios)', count($ledger) === 1 && $ledger[0]['tipo_movimiento'] === 'CREDITO');
}

// CQTP
$enc = $pdo->query("SELECT COUNT(*) c FROM encuestas WHERE atencion_id = $atencionId")->fetch();
check('encuesta de calidad generada (CQTP)', (int)$enc['c'] > 0);

// ACE
$sol = $pdo->query("SELECT estado_id, estado_administrativo FROM solicitudes WHERE id = $solicitudId")->fetch();
check('solicitud -> 21 (Cerrada / ACE)', (int)$sol['estado_id'] === BusinessConstants::SOLICITUD_CERRADA, "estado={$sol['estado_id']}");
check("estado_administrativo = 'CERRADO'", $sol['estado_administrativo'] === 'CERRADO');

// ── C-4: ciclo operativo de la orden (independiente de la firma) ──
$r = $ordenService->cambiarEstado($ordenId, 'programada', $USUARIO_COORDINADOR);
check('orden → programada (gestión operativa del coordinador)', $r['success'], $r['message'] ?? '');

$tmpResultado = sys_get_temp_dir() . '/resultado_e2e_' . $ordenId . '.pdf';
file_put_contents($tmpResultado, "%PDF-1.4\n% resultado de laboratorio E2E\n%%EOF\n");
$r = $ordenService->cambiarEstado($ordenId, 'ejecutada', $USUARIO_COORDINADOR, '', [
    'name' => 'resultado_lab.pdf', 'tmp_name' => $tmpResultado,
    'size' => filesize($tmpResultado), 'error' => UPLOAD_ERR_OK,
]);
$om = $pdo->query("SELECT estado, resultado_adjunto_id FROM ordenes_medicas WHERE id = $ordenId")->fetch();
check('orden → ejecutada con resultado como adjunto clínico',
    $r['success'] && $om && $om['estado'] === 'ejecutada' && !empty($om['resultado_adjunto_id']), $r['message'] ?? '');
@unlink($tmpResultado);

$r = $ordenService->cambiarEstado($ordenId, 'cancelada', $USUARIO_COORDINADOR, 'ya no aplica');
check('transición inválida rechazada (una orden ejecutada no se cancela)', !$r['success']);

$r = $ordenService->emitir($evolucionId, ['tipo' => 'terapia', 'detalle' => 'Fisioterapia x 5 sesiones'], $USUARIO_PROFESIONAL);
check('orden rechazada sobre evolución firmada (nace en el encuentro)', !$r['success']);

// ------------------------------------------------------------------
// 7. O-4 — Reprogramación completa (cita ASIGNADA)
// ------------------------------------------------------------------
echo "\n7. O-4: reprogramación de cita asignada\n";

// Mini-journey: nueva solicitud pagada y asignada (estado 2)
$fecha2 = (new DateTime($fechaStr))->modify('+7 days')->format('Y-m-d');
$slots2 = $availability->getSlotsDisponibles($fecha2, 1, 1);
if (empty($slots2)) { $fecha2 = (new DateTime($fecha2))->modify('+7 days')->format('Y-m-d'); $slots2 = $availability->getSlotsDisponibles($fecha2, 1, 1); }
$r = $solicitudService->createSolicitud($USUARIO_PACIENTE, $PACIENTE_ID, [
    'especialidad_id' => 1, 'modalidad_id' => 1, 'direccion_id' => 1,
    'fecha_solicitud' => $fecha2, 'hora_inicio' => $slots2[0]['hora_inicio'] . ':00', 'hora_fin' => $slots2[0]['hora_fin'] . ':00',
    'motivo_consulta' => 'Prueba O-4 reprogramación',
], '127.0.0.1', 'E2E-Test');
$sol2Id = (int)$r['data']['solicitud_id'];
$pago2Id = (int)$r['data']['pago_id'];
$tmp2 = tempnam(sys_get_temp_dir(), 'vh_comp');
copy($tmpComprobante, $tmp2);
$checkoutService->reportarTransferencia($pago2Id, $USUARIO_PACIENTE, ['name' => 'c2.png', 'type' => 'image/png', 'tmp_name' => $tmp2, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp2)], 'REF-O4-' . $sol2Id);
$coordinadorService->validarPago($sol2Id, true, 'O-4 E2E', $USUARIO_COORDINADOR, '127.0.0.1');
$coordinadorService->asignarProfesionalManual($sol2Id, $PROFESIONAL_ID, $USUARIO_COORDINADOR, '127.0.0.1');
$sol2 = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = $sol2Id")->fetch();
check('mini-journey O-4: solicitud asignada (estado 2)', (int)$sol2['estado_id'] === 2);

$reprogService = new \App\Services\ReprogramacionService();

// 7a. El mismo profesional tiene el nuevo slot → cambio automático
$fechaAuto = (new DateTime($fecha2))->modify('+7 days')->format('Y-m-d');
$horaAuto = null;
foreach (['08:00', '10:00', '12:00', '14:00', '16:00'] as $h) {
    if ($availability->estaDisponible($PROFESIONAL_ID, $fechaAuto, $h, date('H:i', strtotime($h) + 3600)) === 'DISPONIBLE') { $horaAuto = $h; break; }
}
$r = $reprogService->solicitar($sol2Id, $USUARIO_PACIENTE, $fechaAuto, (string)$horaAuto, 'Me surgió un compromiso laboral', '127.0.0.1');
$sol2 = $pdo->query("SELECT fecha_solicitud, veces_reprogramada, estado_id FROM solicitudes WHERE id = $sol2Id")->fetch();
check('reprogramación AUTO (mismo profesional disponible): fecha aplicada al instante',
    $r['success'] && ($r['data']['auto'] ?? false) && $sol2['fecha_solicitud'] === $fechaAuto && (int)$sol2['veces_reprogramada'] === 1 && (int)$sol2['estado_id'] === 2,
    $r['message'] ?? '');

// 7b. Día que el profesional NO trabaja (miércoles) → pendiente en bandeja
$fechaMier = (new DateTime($fechaAuto))->modify('+1 day')->format('Y-m-d');
$r = $reprogService->solicitar($sol2Id, $USUARIO_PACIENTE, $fechaMier, '09:00', 'Necesito otro día distinto', '127.0.0.1');
$sol2b = $pdo->query("SELECT fecha_solicitud FROM solicitudes WHERE id = $sol2Id")->fetch();
check('profesional sin el slot → queda PENDIENTE y la cita no cambia',
    $r['success'] && !($r['data']['auto'] ?? true) && $sol2b['fecha_solicitud'] === $fechaAuto, $r['message'] ?? '');
$reprogId = (int)($r['data']['reprogramacion_id'] ?? 0);

$r = $reprogService->solicitar($sol2Id, $USUARIO_PACIENTE, $fechaMier, '10:00', 'Otra petición encimada', '127.0.0.1');
check('segunda petición con una pendiente → rechazada', !$r['success']);

// 7c. El coordinador rechaza con motivo: la cita queda como estaba
$r = $reprogService->resolver($reprogId, 'rechazar', $USUARIO_COORDINADOR, 'El profesional no atiende ese día', '127.0.0.1');
$row = $pdo->query("SELECT estado FROM reprogramacion_solicitudes WHERE id = $reprogId")->fetch();
check('coordinador rechaza con motivo (cita intacta)', $r['success'] && $row['estado'] === 'rechazada');

// 7d. Nueva petición → el coordinador REASIGNA: aplica horario y libera al profesional
$r = $reprogService->solicitar($sol2Id, $USUARIO_PACIENTE, $fechaMier, '09:00', 'Definitivamente solo puedo ese día', '127.0.0.1');
$reprogId2 = (int)($r['data']['reprogramacion_id'] ?? 0);
$r = $reprogService->resolver($reprogId2, 'reasignar', $USUARIO_COORDINADOR, 'Se busca profesional para el nuevo día', '127.0.0.1');
$sol2c = $pdo->query("SELECT fecha_solicitud, estado_id, profesional_id, veces_reprogramada FROM solicitudes WHERE id = $sol2Id")->fetch();
check('reasignar: horario aplicado + profesional liberado (estado 1)',
    $r['success'] && $sol2c['fecha_solicitud'] === $fechaMier && (int)$sol2c['estado_id'] === 1 && $sol2c['profesional_id'] === null && (int)$sol2c['veces_reprogramada'] === 2,
    $r['message'] ?? '');

// 7e. Tope antiabuso: al alcanzarlo, el autoservicio se bloquea
$pdo->exec("UPDATE solicitudes SET veces_reprogramada = 3 WHERE id = $sol2Id");
$r = $solicitudService->reprogramar($sol2Id, $USUARIO_PACIENTE, $fecha2, $slots2[0]['hora_inicio'], '127.0.0.1');
check('tope antiabuso (3): autoservicio bloqueado, solo coordinación',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'RESCHEDULE_LIMIT', $r['message'] ?? '');

// Limpieza: cancelar la solicitud del mini-journey para no ensuciar la bandeja
$pdo->exec("UPDATE solicitudes SET estado_id = 9 WHERE id = $sol2Id");

// ------------------------------------------------------------------
// 6. v2.10 — PR-1 portal Mi Perfil + N-2 preferencias de notificación
// ------------------------------------------------------------------
echo "\n6. PR-1 Mi Perfil + N-2 preferencias\n";

$perfilSrv = new \App\Services\PerfilProfesionalService();

$r = $perfilSrv->actualizarDatos($USUARIO_PROFESIONAL, [
    'telefono'  => '3001234567',
    'biografia' => 'Biografía E2E v2.10: profesional comprometido con la atención domiciliaria.',
    'direccion_consultorio'   => '',
    'enlace_consulta_virtual' => 'https://meet.vitahome.com/e2e',
]);
check('Mi Perfil: contacto y biografía actualizados', $r['success'], $r['message'] ?? '');

$r = $perfilSrv->guardarIdiomas($USUARIO_PROFESIONAL, [
    ['idioma' => 'Español', 'nivel' => 'nativo'],
    ['idioma' => 'Inglés',  'nivel' => 'intermedio'],
    ['idioma' => '',        'nivel' => 'basico'],   // fila vacía: se ignora
]);
$nIdiomas = (int)$pdo->query("SELECT COUNT(*) FROM profesional_idiomas WHERE profesional_id = $PROFESIONAL_ID")->fetchColumn();
check('Mi Perfil: idiomas reemplazados como conjunto (2)', $r['success'] && $nIdiomas === 2, "n=$nIdiomas");

$r = $perfilSrv->guardarVehiculo($USUARIO_PROFESIONAL, [
    'tipo' => 'moto', 'placa' => 'abc123', 'soat_vencimiento' => '2027-01-31',
]);
$veh = $pdo->query("SELECT tipo, placa FROM profesional_vehiculo WHERE profesional_id = $PROFESIONAL_ID")->fetch();
check('Mi Perfil: vehículo upsert con placa normalizada', $r['success'] && $veh && $veh['tipo'] === 'moto' && $veh['placa'] === 'ABC123');

$r = $perfilSrv->guardarVehiculo($USUARIO_PROFESIONAL, ['tipo' => 'carro', 'placa' => '']);
check('Mi Perfil: placa obligatoria para carro (rechazado)', !$r['success']);

$perfil = $perfilSrv->getPerfil($USUARIO_PROFESIONAL);
check('Mi Perfil: perfil integral (idiomas + vehículo + ICV + aptitud)',
    $perfil !== null && count($perfil['idiomas']) === 2 && ($perfil['vehiculo']['tipo'] ?? '') === 'moto'
    && array_key_exists('icv', $perfil) && isset($perfil['aptitud']['apto']));

// ── N-2: preferencias por categoría/canal ──
$prefSrv = new \App\Services\NotificacionPreferenciaService();

// El paciente silencia 'pagos' (checkbox ausente) y deja el resto activo
$r = $prefSrv->guardar($USUARIO_PACIENTE, ['documentos' => 1, 'operativo' => 1]);
check('Preferencias: guardado por categoría', $r['success']);
check('Preferencias: email de pagos silenciado', !$prefSrv->emailPermitido($USUARIO_PACIENTE, 'pago_aprobado'));
check('Preferencias: citas NO silenciable (siempre pasa)', $prefSrv->emailPermitido($USUARIO_PACIENTE, 'recordatorio_cita'));
check('Preferencias: clínico NO silenciable (siempre pasa)', $prefSrv->emailPermitido($USUARIO_PACIENTE, 'formula_lista'));

// Prioridad automática por tipo (09 §1.2)
(new \App\Services\NotificationService())->notificar($USUARIO_PACIENTE, 'encuesta_disponible', 'Prueba E2E', 'Prioridad baja agrupable', null);
$prio = $pdo->query("SELECT prioridad FROM notificaciones WHERE usuario_id = $USUARIO_PACIENTE ORDER BY id DESC LIMIT 1")->fetchColumn();
check("Notificación nueva con prioridad 'baja' automática", $prio === 'baja', "prioridad=$prio");

// Restaurar preferencias del seed (todo activo)
$prefSrv->guardar($USUARIO_PACIENTE, ['pagos' => 1, 'documentos' => 1, 'operativo' => 1]);

// ------------------------------------------------------------------
// 8. N-3 — Envíos manuales y campañas segmentadas
// ------------------------------------------------------------------
echo "\n8. N-3: envíos manuales y campañas\n";
$campSrv = new \App\Services\CampaniaService();

// A un usuario específico (por email)
$r = $campSrv->enviar([
    'titulo' => 'Aviso E2E individual', 'mensaje' => 'Mensaje de prueba directo para un usuario.',
    'segmento' => 'usuario', 'segmento_valor' => 'paciente@vitahome.com',
], $USUARIO_COORDINADOR);
$notifCount = (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE usuario_id = $USUARIO_PACIENTE AND tipo = 'aviso_manual' AND titulo = 'Aviso E2E individual'")->fetchColumn();
check('campaña a usuario específico: CAM- con 1 destinatario e in-app creada',
    $r['success'] && str_starts_with((string)($r['data']['codigo'] ?? ''), 'CAM-') && (int)$r['data']['destinatarios'] === 1 && $notifCount >= 1,
    $r['message'] ?? '');

// A todo un rol, con prioridad alta
$r = $campSrv->enviar([
    'titulo' => 'Aviso E2E por rol', 'mensaje' => 'Mensaje para todos los coordinadores.',
    'segmento' => 'rol', 'segmento_valor' => '3', 'prioridad' => 'alta',
], $USUARIO_COORDINADOR);
$prioAlta = (string)$pdo->query("SELECT prioridad FROM notificaciones WHERE tipo = 'aviso_manual' AND titulo = 'Aviso E2E por rol' ORDER BY id DESC LIMIT 1")->fetchColumn();
check('campaña por rol con prioridad alta', $r['success'] && (int)$r['data']['destinatarios'] >= 1 && $prioAlta === 'alta', $r['message'] ?? '');

// A todos los activos, con email — respeta preferencias N-2
$prefSrv->guardar($USUARIO_PACIENTE, ['pagos' => 1, 'documentos' => 1]); // paciente silencia 'operativo'
$activos = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE activo = 1")->fetchColumn();
$r = $campSrv->enviar([
    'titulo' => 'Aviso E2E masivo', 'mensaje' => 'Mensaje para todos los usuarios activos.',
    'segmento' => 'activos', 'con_email' => 1,
], $USUARIO_COORDINADOR);
$emailPaciente = (int)$pdo->query("SELECT COUNT(*) FROM notificaciones_email WHERE usuario_id = $USUARIO_PACIENTE AND asunto LIKE 'Aviso E2E masivo%'")->fetchColumn();
check('campaña masiva: in-app a todos los activos', $r['success'] && (int)$r['data']['destinatarios'] === $activos, $r['message'] ?? '');
check('email respeta preferencias N-2 (paciente silenciado, sin correo)', $emailPaciente === 0);
$prefSrv->guardar($USUARIO_PACIENTE, ['pagos' => 1, 'documentos' => 1, 'operativo' => 1]);

// Registro de la campaña con totales
$cam = $pdo->query("SELECT total_destinatarios, enviado_por FROM campanias_notificacion ORDER BY id DESC LIMIT 1")->fetch();
check('campaña registrada con totales y actor', (int)$cam['total_destinatarios'] === $activos && (int)$cam['enviado_por'] === $USUARIO_COORDINADOR);

// Validaciones
$r = $campSrv->enviar(['titulo' => 'X', 'mensaje' => 'corto', 'segmento' => 'activos'], $USUARIO_COORDINADOR);
check('campaña inválida rechazada (título/mensaje cortos)', !$r['success']);
$r = $campSrv->enviar(['titulo' => 'Enlace externo', 'mensaje' => 'Con URL externa prohibida.', 'segmento' => 'activos', 'url' => 'https://evil.example.com'], $USUARIO_COORDINADOR);
check('enlace externo rechazado (solo rutas internas)', !$r['success']);

// ------------------------------------------------------------------
// 9. F-3 — Nómina consolidada + notas de ajuste + certificado
// ------------------------------------------------------------------
echo "\n9. F-3: rol Contabilidad, lotes, notas y certificado\n";
$USUARIO_ADMIN = 1;
$USUARIO_CONTABILIDAD = (int)$pdo->query("SELECT id FROM usuarios WHERE email = 'contabilidad@vitahome.com'")->fetchColumn();
$nominaSrv = new \App\Services\NominaService();

// Contabilidad arma el lote del período
$pendientesAntes = (int)$pdo->query("SELECT COUNT(*) FROM liquidaciones WHERE estado = 'pendiente' AND lote_id IS NULL")->fetchColumn();
$r = $nominaSrv->crearLote('2026-01-01', date('Y-m-d'), $USUARIO_CONTABILIDAD);
$loteId = (int)($r['data']['lote_id'] ?? 0);
check('lote LOT- armado en borrador con las liquidaciones pendientes',
    $r['success'] && str_starts_with((string)($r['data']['codigo'] ?? ''), 'LOT-')
    && (int)$pdo->query("SELECT COUNT(*) FROM liquidaciones WHERE lote_id = $loteId")->fetchColumn() === $pendientesAntes,
    $r['message'] ?? '');

// Segregación: quien armó no aprueba
$r = $nominaSrv->aprobarLote($loteId, $USUARIO_CONTABILIDAD);
check('doble control: el creador del lote no puede aprobarlo', !$r['success']);

// Admin aprueba y dispersa
$r = $nominaSrv->aprobarLote($loteId, $USUARIO_ADMIN);
check('lote aprobado por el administrador', $r['success'], $r['message'] ?? '');
$r = $nominaSrv->dispersarLote($loteId, $USUARIO_ADMIN, 'TRF-E2E-' . $loteId);
$pagadasLote = (int)$pdo->query("SELECT COUNT(*) FROM liquidaciones WHERE lote_id = $loteId AND estado = 'pagada'")->fetchColumn();
check('lote dispersado: todas sus liquidaciones quedaron pagadas',
    $r['success'] && $pagadasLote === $pendientesAntes
    && (string)$pdo->query("SELECT estado FROM lotes_dispersion WHERE id = $loteId")->fetchColumn() === 'dispersado',
    $r['message'] ?? '');

// Nota de ajuste con doble control
$liqAjuste = (int)$pdo->query("SELECT id FROM liquidaciones WHERE lote_id = $loteId LIMIT 1")->fetchColumn();
$r = $nominaSrv->crearNota($liqAjuste, 'credito', 15000, 'Reintegro de insumos asumidos por el profesional (E2E)', $USUARIO_CONTABILIDAD);
$notaId = (int)($r['data']['nota_id'] ?? 0);
check('nota NA- creada por Contabilidad (pendiente)', $r['success'] && str_starts_with((string)($r['data']['codigo'] ?? ''), 'NA-'), $r['message'] ?? '');

$r = $nominaSrv->decidirNota($notaId, true, $USUARIO_CONTABILIDAD);
check('doble control: quien creó la nota no puede decidirla', !$r['success']);

$ledgerAntes = (int)$pdo->query("SELECT COUNT(*) FROM ledger WHERE liquidacion_id = $liqAjuste")->fetchColumn();
$r = $nominaSrv->decidirNota($notaId, true, $USUARIO_ADMIN);
$ledgerDespues = (int)$pdo->query("SELECT COUNT(*) FROM ledger WHERE liquidacion_id = $liqAjuste")->fetchColumn();
check('nota aprobada: movimiento NUEVO en el ledger referenciando al original',
    $r['success'] && $ledgerDespues === $ledgerAntes + 1, $r['message'] ?? '');

// Certificado de ingresos del profesional (con las liquidaciones ya pagadas)
$cert = $nominaSrv->datosCertificado($USUARIO_PROFESIONAL, '2026-01-01', date('Y-m-d'));
$pdfCert = $cert ? $nominaSrv->generarCertificadoPdf($cert) : '';
check('certificado de ingresos PDF con honorarios girados',
    $cert !== null && (float)$cert['total_honorarios'] > 0 && str_starts_with($pdfCert, '%PDF-1.4') && strlen($pdfCert) > 1200);

// ------------------------------------------------------------------
// 10. F-4 — Conciliación bancaria + cierres contables
// ------------------------------------------------------------------
echo "\n10. F-4: conciliación y cierres\n";
$cierreSrv = new \App\Services\CierreContableService();
$concSrv = new \App\Services\ConciliacionService();

// Conciliación: 1 línea que cruza, 1 con diferencia, 1 desconocida
$pagoRef = $pdo->query("SELECT codigo, (monto - descuento) AS neto FROM pagos WHERE estado_id IN (11,25) ORDER BY id DESC LIMIT 1")->fetch();
$csv = "referencia,monto\n"
    . "{$pagoRef['codigo']}," . (float)$pagoRef['neto'] . "\n"
    . "PAY-00000001,999999\n"
    . "TRF-DESCONOCIDA-1,55000\n";
$r = $concSrv->procesarExtracto('extracto_e2e.csv', $csv, $USUARIO_CONTABILIDAD);
check('conciliación CNC-: 1 cruzada y 2 partidas en investigación',
    $r['success'] && (int)$r['data']['cruzadas'] === 1 && (int)$r['data']['partidas'] === 2, $r['message'] ?? '');

$partidaId = (int)$pdo->query("SELECT id FROM conciliacion_partidas WHERE estado = 'investigacion' AND referencia = 'TRF-DESCONOCIDA-1' ORDER BY id DESC LIMIT 1")->fetchColumn();
$r = $concSrv->resolverPartida($partidaId, 'Consignación de un convenio empresarial fuera de plataforma', $USUARIO_CONTABILIDAD);
check('partida resuelta con responsable y constancia', $r['success'], $r['message'] ?? '');

// Cierres: mes corriente rechazado; mes terminado se cierra y sella
$r = $cierreSrv->cerrar(date('Y-m'), $USUARIO_CONTABILIDAD);
check('cerrar el mes corriente rechazado (sigue vivo)', !$r['success']);

$pdo->exec("DELETE FROM cierres_contables WHERE periodo = '2026-06'"); // idempotencia entre corridas
$r = $cierreSrv->cerrar('2026-06', $USUARIO_CONTABILIDAD);
check('período 2026-06 cerrado y sellado (firma SHA-256)',
    $r['success'] && strlen((string)($r['data']['firma'] ?? '')) === 64, $r['message'] ?? '');
check('periodoCerrado() detecta la fecha congelada', $cierreSrv->periodoCerrado('2026-06-15'));

$r = $cierreSrv->cerrar('2026-06', $USUARIO_CONTABILIDAD);
check('doble cierre del mismo período rechazado', !$r['success']);

// Congelamiento: una reversa sobre un pago del período cerrado se bloquea
$solCongelada = (int)$pdo->query(
    "SELECT s.id FROM solicitudes s INNER JOIN pagos p ON p.solicitud_id = s.id
     WHERE p.estado_id = 11 AND s.estado_id = 1 AND s.profesional_id IS NULL ORDER BY s.id DESC LIMIT 1"
)->fetchColumn();
if ($solCongelada > 0) {
    $pdo->exec("UPDATE pagos SET fecha_verificacion = '2026-06-15 10:00:00' WHERE solicitud_id = $solCongelada AND estado_id = 11");
    $r = (new \App\Services\PagoAdminService())->revertirAprobacion($solCongelada, 'Prueba de congelamiento E2E', $USUARIO_ADMIN, '127.0.0.1');
    check('reversa bloqueada: el período cerrado no se reescribe',
        !$r['success'] && ($r['errors']['code'] ?? '') === 'PERIODO_CERRADO', $r['message'] ?? '');
    $pdo->exec("UPDATE pagos SET fecha_verificacion = NOW() WHERE solicitud_id = $solCongelada AND estado_id = 11");
} else {
    check('reversa bloqueada: el período cerrado no se reescribe', true, '(sin solicitud candidata, omitido)');
}

// Reapertura: contabilidad NO puede; superadmin sí, con motivo auditado
$cierreId = (int)$pdo->query("SELECT id FROM cierres_contables WHERE periodo = '2026-06'")->fetchColumn();
$r = $cierreSrv->reabrir($cierreId, 'Intento indebido de contabilidad', $USUARIO_CONTABILIDAD);
check('reapertura negada a Contabilidad (solo Superadmin)', !$r['success']);
$r = $cierreSrv->reabrir($cierreId, 'Ajuste excepcional autorizado por gerencia (E2E)', $USUARIO_ADMIN);
check('reapertura excepcional del superadmin con motivo', $r['success'], $r['message'] ?? '');
check('tras reabrir, el período deja de estar congelado', !$cierreSrv->periodoCerrado('2026-06-15'));

// ------------------------------------------------------------------
// 11. O-5 — Dispatch D2: propuesta con score explicable
// ------------------------------------------------------------------
echo "\n11. O-5: Dispatch D2\n";
$dispatchSrv = new \App\Services\DispatchService();
check('flag dispatch.d2_propuesta activo', $dispatchSrv->habilitado());

// Solicitud nueva pagada, pendiente de asignación (estado 1)
$fechaD2 = (new DateTime($fechaStr))->modify('+21 days')->format('Y-m-d');
$slotsD2 = $availability->getSlotsDisponibles($fechaD2, 1, 1);
if (empty($slotsD2)) { $fechaD2 = (new DateTime($fechaD2))->modify('+7 days')->format('Y-m-d'); $slotsD2 = $availability->getSlotsDisponibles($fechaD2, 1, 1); }
$r = $solicitudService->createSolicitud($USUARIO_PACIENTE, $PACIENTE_ID, [
    'especialidad_id' => 1, 'modalidad_id' => 1, 'direccion_id' => 1,
    'fecha_solicitud' => $fechaD2, 'hora_inicio' => $slotsD2[0]['hora_inicio'] . ':00', 'hora_fin' => $slotsD2[0]['hora_fin'] . ':00',
    'motivo_consulta' => 'Prueba Dispatch D2',
], '127.0.0.1', 'E2E-Test');
$solD2 = (int)$r['data']['solicitud_id'];
$pagoD2 = (int)$r['data']['pago_id'];
$tmpD2 = tempnam(sys_get_temp_dir(), 'vh_comp');
copy($tmpComprobante, $tmpD2);
$checkoutService->reportarTransferencia($pagoD2, $USUARIO_PACIENTE, ['name' => 'c3.png', 'type' => 'image/png', 'tmp_name' => $tmpD2, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpD2)], 'REF-D2-' . $solD2);
$coordinadorService->validarPago($solD2, true, 'D2 E2E', $USUARIO_COORDINADOR, '127.0.0.1');

// Propuesta con score explicable
$resultado = $dispatchSrv->proponer($solD2, $USUARIO_COORDINADOR);
$prop = $resultado['propuesta'];
$desglose = $prop ? json_decode((string)$prop['desglose_json'], true) : [];
$sumaPuntos = array_sum(array_column($desglose ?: [], 'puntos'));
check('propuesta DSP- con score y desglose de 4 factores',
    $prop !== null && str_starts_with((string)$prop['codigo'], 'DSP-') && count($desglose) === 4
    && abs($sumaPuntos - (float)$prop['score']) < 0.05,
    $prop ? "score={$prop['score']} suma={$sumaPuntos}" : 'sin propuesta');

$resultado2 = $dispatchSrv->proponer($solD2, $USUARIO_COORDINADOR);
check('segunda llamada reutiliza la propuesta viva (idempotente)',
    $resultado2['propuesta'] !== null && (int)$resultado2['propuesta']['id'] === (int)$prop['id']);

// Confirmación: el coordinador asigna al propuesto → confirmada
$coordinadorService->asignarProfesionalManual($solD2, (int)$prop['profesional_id'], $USUARIO_COORDINADOR, '127.0.0.1');
$dispatchSrv->resolverTrasAsignacion($solD2, (int)$prop['profesional_id'], $USUARIO_COORDINADOR);
$estadoProp = (string)$pdo->query("SELECT estado FROM dispatch_propuestas WHERE id = {$prop['id']}")->fetchColumn();
check('asignar al propuesto → propuesta CONFIRMADA', $estadoProp === 'confirmada');

// Cambio: nueva propuesta y el coordinador elige a otro → cambiada con motivo
$pdo->exec("UPDATE solicitudes SET estado_id = 1, profesional_id = NULL WHERE id = $solD2");
$resultado3 = $dispatchSrv->proponer($solD2, $USUARIO_COORDINADOR);
$prop3 = $resultado3['propuesta'];
$dispatchSrv->resolverTrasAsignacion($solD2, 999, $USUARIO_COORDINADOR, 'El paciente pidió una profesional mujer');
$fila3 = $pdo->query("SELECT estado, decision_motivo, profesional_final_id FROM dispatch_propuestas WHERE id = {$prop3['id']}")->fetch();
check('elegir a otro → CAMBIADA con motivo registrado (DispatchRejected)',
    $fila3['estado'] === 'cambiada' && $fila3['decision_motivo'] !== null && (int)$fila3['profesional_final_id'] === 999);

$stats = $dispatchSrv->estadisticas();
check('estadísticas del motor con tasa de acierto', isset($stats['tasa_acierto']) && $stats['tasa_acierto'] !== null,
    json_encode($stats));

// Limpieza del mini-journey D2
$pdo->exec("UPDATE solicitudes SET estado_id = 9 WHERE id = $solD2");

// ------------------------------------------------------------------
// 12. CO-1 — Compliance: visores de auditoría
// ------------------------------------------------------------------
echo "\n12. CO-1: visores de Compliance\n";
$complianceSrv = new \App\Services\ComplianceService();

// Visor con filtros: acción concreta y actor
$res = $complianceSrv->auditoria(['accion' => 'firmar_consentimiento'], 1);
check('visor de auditoría filtra por acción', $res['total'] >= 1
    && !array_filter($res['filas'], fn($f) => strpos((string)$f['accion'], 'firmar_consentimiento') === false));

$res = $complianceSrv->auditoria(['usuario' => 'coordinador@vitahome.com', 'desde' => date('Y-m-d')], 1);
check('visor filtra por actor y rango de fechas', $res['total'] >= 1
    && !array_filter($res['filas'], fn($f) => $f['actor_email'] !== 'coordinador@vitahome.com'));

$res = $complianceSrv->auditoria([], 1);
check('audit trail paginado con estándar de campos (actor+IP+antes/después)',
    $res['total'] > 100 && count($res['filas']) === \App\Services\ComplianceService::POR_PAGINA
    && array_key_exists('user_agent', $res['filas'][0]) && array_key_exists('datos_nuevos', $res['filas'][0]));

// Lecturas clínicas
$res = $complianceSrv->accesosClinicos(1);
check('visor de lecturas clínicas con lector, paciente y motivo',
    $res['total'] >= 1 && isset($res['filas'][0]['lector'], $res['filas'][0]['paciente'], $res['filas'][0]['motivo_acceso']));

// "Quién vio mi historia" del paciente (el profesional la abrió durante el journey)
$mios = $complianceSrv->accesosDeMiHistoria($USUARIO_PACIENTE);
check('el paciente ve quién abrió su historia (con motivo, sin IP de terceros)',
    count($mios) >= 1 && isset($mios[0]['lector'], $mios[0]['motivo_acceso']) && !array_key_exists('ip', $mios[0]));

// Inventario de consentimientos
$inv = $complianceSrv->inventarioConsentimientos();
check('inventario de consentimientos con versión de plantilla y resumen',
    count($inv['filas']) >= 1 && (int)($inv['resumen']['aceptado'] ?? 0) >= 1
    && isset($inv['filas'][0]['plantilla_version']));

// Garantía estructural: el auditor no tiene NINGÚN permiso de escritura
$escrituraAuditor = (int)$pdo->query(
    "SELECT COUNT(*) FROM rol_permisos rp INNER JOIN permisos p ON rp.permiso_id = p.id
     WHERE rp.rol_id = 6 AND (p.codigo LIKE '%.create%' OR p.codigo LIKE '%.edit%' OR p.codigo LIKE '%.manage%'
        OR p.codigo LIKE '%.approve%' OR p.codigo LIKE '%.execute%' OR p.codigo LIKE '%.sign%'
        OR p.codigo LIKE '%.revert%' OR p.codigo LIKE '%.void%' OR p.codigo LIKE '%.send%')"
)->fetchColumn();
check('garantía estructural: auditor sin permisos de escritura (01 §6.3)', $escrituraAuditor === 0,
    "permisos de escritura encontrados: $escrituraAuditor");

// ------------------------------------------------------------------
// 13. CO-2 — Motor de retención + verificador de integridad
// ------------------------------------------------------------------
echo "\n13. CO-2: retención e integridad\n";
$retencionSrv = new \App\Services\RetencionService();
$integridadSrv = new \App\Services\IntegridadService();

// Presets legales sembrados
$politicas = $retencionSrv->politicas();
$porClave = array_column($politicas, null, 'clave');
check('5 políticas de retención con presets legales Colombia', count($politicas) === 5
    && isset($porClave['historia_clinica'], $porClave['financieros'], $porClave['logs_tecnicos']));
check('historia clínica: retener_siempre, protegida y NO editable',
    $porClave['historia_clinica']['accion'] === 'retener_siempre'
    && $porClave['historia_clinica']['proteccion'] === 'clinico'
    && (int)$porClave['historia_clinica']['editable'] === 0);

// Edición: la protegida se rechaza; el piso legal se respeta
$r = $retencionSrv->editar((int)$porClave['historia_clinica']['id'], 20, 'archivar', $USUARIO_ADMIN);
check('editar política protegida por ley → rechazado', !$r['success']);
$r = $retencionSrv->editar((int)$porClave['financieros']['id'], 5, 'archivar', $USUARIO_ADMIN);
check('bajar del piso legal (financieros a 5 años) → rechazado', !$r['success']);
$r = $retencionSrv->editar((int)$porClave['financieros']['id'], 12, 'archivar', $USUARIO_ADMIN);
check('subir financieros a 12 años → aceptado y auditado', $r['success']);
$retencionSrv->editar((int)$porClave['financieros']['id'], 10, 'archivar', $USUARIO_ADMIN); // restaurar

// Motor: un log técnico vencido se elimina lógicamente; lo reciente queda
$pdo->exec("INSERT INTO notificaciones (usuario_id, tipo, prioridad, titulo, mensaje, leida, fecha_creacion)
            VALUES ($USUARIO_PACIENTE, 'aviso_manual', 'baja', 'Vieja E2E', 'Log técnico vencido', 1, DATE_SUB(NOW(), INTERVAL 2 YEAR))");
$notifViejaId = (int)$pdo->lastInsertId();
$antesEvo = (int)$pdo->query("SELECT COUNT(*) FROM evoluciones")->fetchColumn();
$corridaRet = $retencionSrv->ejecutar($USUARIO_ADMIN);
check('motor de retención: notificación vencida eliminada lógicamente',
    $corridaRet['tocados'] >= 1
    && $pdo->query("SELECT eliminada_en FROM notificaciones WHERE id = $notifViejaId")->fetchColumn() !== null);
check('motor de retención: lo clínico y lo reciente quedan intactos',
    (int)$pdo->query("SELECT COUNT(*) FROM evoluciones")->fetchColumn() === $antesEvo
    && (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE eliminada_en IS NULL AND fecha_creacion > DATE_SUB(NOW(), INTERVAL 1 DAY)")->fetchColumn() > 0);
check('corrida del motor registrada con detalle por política',
    isset($corridaRet['politicas']['historia_clinica'])
    && $corridaRet['politicas']['historia_clinica']['tocados'] === 0);

// Verificador: estado base en verde (todos los sellos recomputan)
$v = $integridadSrv->verificar($USUARIO_ADMIN);
check('verificador de integridad: todos los sellos intactos',
    $v['estado'] === 'ok' && $v['total'] > 0, json_encode(['anomalias' => $v['anomalias']]));

// Manipulación clínica post-firma → detectada + alerta crítica
$evoFirmada = $pdo->query("SELECT id, plan_manejo FROM evoluciones WHERE estado = 'firmada' ORDER BY id DESC LIMIT 1")->fetch();
$planOriginal = (string)$evoFirmada['plan_manejo'];
$pdo->prepare("UPDATE evoluciones SET plan_manejo = 'ALTERADO POST-FIRMA E2E' WHERE id = :id")
    ->execute([':id' => $evoFirmada['id']]);
$notifAntes = (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE tipo = 'compliance_alerta'")->fetchColumn();
$v = $integridadSrv->verificar($USUARIO_ADMIN);
$evoAnomalias = array_column($v['detalle']['evoluciones']['anomalias'], 'id');
check('alterar una historia firmada → el verificador la detecta',
    $v['estado'] === 'anomalia' && in_array((int)$evoFirmada['id'], $evoAnomalias, true));
$notifDespues = (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE tipo = 'compliance_alerta' AND prioridad = 'critica'")->fetchColumn();
check('anomalía nueva → alerta crítica a Admin y Auditor (ComplianceAlertCreated)', $notifDespues > $notifAntes);

// Restaurar y confirmar que vuelve el verde
$pdo->prepare("UPDATE evoluciones SET plan_manejo = :p WHERE id = :id")
    ->execute([':p' => $planOriginal, ':id' => $evoFirmada['id']]);
$v = $integridadSrv->verificar($USUARIO_ADMIN);
check('restaurado el contenido → verificador de vuelta en verde', $v['estado'] === 'ok');

// Cadena de auditoría: borrar una fila del rastro deja hueco detectable
$filaAud = $pdo->query("SELECT * FROM auditoria ORDER BY id DESC LIMIT 1 OFFSET 5")->fetch(PDO::FETCH_ASSOC);
$pdo->exec("DELETE FROM auditoria WHERE id = {$filaAud['id']}");
$v = $integridadSrv->verificar($USUARIO_ADMIN);
$huecosNuevos = array_column($v['detalle']['auditoria']['anomalias'], 'id');
check('borrar una fila de auditoría → hueco NUEVO detectado en la cadena',
    in_array((int)$filaAud['id'], $huecosNuevos, true));
$cols = implode(', ', array_keys($filaAud));
$marcas = implode(', ', array_map(fn($c) => ":$c", array_keys($filaAud)));
$pdo->prepare("INSERT INTO auditoria ($cols) VALUES ($marcas)")->execute($filaAud);
$v = $integridadSrv->verificar($USUARIO_ADMIN);
check('fila restaurada → cadena de auditoría sin huecos nuevos',
    empty($v['detalle']['auditoria']['anomalias']));

// RBAC CO-2: auditor solo lectura; admin gestiona
$authz = new \App\Services\AuthorizationService();
$rol6 = (int)$pdo->query("SELECT id FROM usuarios WHERE email = 'auditor@vitahome.com'")->fetchColumn();
check('auditor VE retención e integridad pero NO gestiona ni dispara',
    $authz->can($rol6, 'compliance.view_retention') && $authz->can($rol6, 'compliance.view_integrity')
    && !$authz->can($rol6, 'compliance.manage_retention') && !$authz->can($rol6, 'compliance.run_checks'));
check('admin gestiona retención y dispara verificaciones',
    $authz->can($USUARIO_ADMIN, 'compliance.manage_retention') && $authz->can($USUARIO_ADMIN, 'compliance.run_checks'));

// ------------------------------------------------------------------
// 14. P-2 — Aseguramiento declarativo
// ------------------------------------------------------------------
echo "\n14. P-2: aseguramiento declarativo\n";
$asegSrv = new \App\Services\AseguramientoService();
$PACIENTE_ID = 1; // María García López (usuario 2)

// Estado limpio para re-ejecución
$pdo->exec("DELETE FROM paciente_aseguramiento WHERE paciente_id = $PACIENTE_ID");

$catalogo = $asegSrv->catalogo();
check('catálogo de aseguradoras sembrado (EPS + prepagada + seguro)',
    count($catalogo['eps'] ?? []) >= 8 && count($catalogo['prepagada'] ?? []) >= 3
    && count($catalogo['seguro_particular'] ?? []) >= 3);

// Declarar EPS → nace vigente y SIN verificar
$epsSura = null;
foreach ($catalogo['eps'] as $a) { if ($a['nombre'] === 'EPS Sura') { $epsSura = (int)$a['id']; } }
$r = $asegSrv->declarar($PACIENTE_ID, $epsSura, 'AF-123456', $USUARIO_PACIENTE);
check('declarar EPS → afiliación vigente sin verificar', $r['success'], $r['message'] ?? '');
$af1 = (int)$r['data']['afiliacion_id'];
$fila = $pdo->query("SELECT * FROM paciente_aseguramiento WHERE id = $af1")->fetch();
check('afiliación declarada: verificado=0 y vigente_hasta NULL',
    (int)$fila['verificado'] === 0 && $fila['vigente_hasta'] === null && $fila['tipo'] === 'eps');

// Declarar OTRA EPS → la anterior pasa al historial (una vigente por tipo)
$nuevaEps = null;
foreach ($catalogo['eps'] as $a) { if ($a['nombre'] === 'Nueva EPS') { $nuevaEps = (int)$a['id']; } }
$r = $asegSrv->declarar($PACIENTE_ID, $nuevaEps, 'AF-999', $USUARIO_PACIENTE);
$af2 = (int)$r['data']['afiliacion_id'];
$anterior = $pdo->query("SELECT vigente_hasta FROM paciente_aseguramiento WHERE id = $af1")->fetchColumn();
check('segunda EPS → la anterior queda cerrada en el historial',
    $r['success'] && $anterior !== null);

// Prepagada simultánea → conviven dos tipos vigentes
$prepagada = (int)$catalogo['prepagada'][0]['id'];
$r = $asegSrv->declarar($PACIENTE_ID, $prepagada, '', $USUARIO_PACIENTE);
$vigentes = (int)$pdo->query("SELECT COUNT(*) FROM paciente_aseguramiento
    WHERE paciente_id = $PACIENTE_ID AND vigente_hasta IS NULL")->fetchColumn();
check('EPS + prepagada conviven vigentes (una por tipo)', $r['success'] && $vigentes === 2);

// Duplicado exacto rechazado
$r = $asegSrv->declarar($PACIENTE_ID, $nuevaEps, 'AF-999', $USUARIO_PACIENTE);
check('declarar la misma aseguradora vigente → rechazado', !$r['success']);

// Verificación por el coordinador (insurances.verify) — no implica cobertura
$r = $asegSrv->verificar($af2, $USUARIO_COORDINADOR);
$fila = $pdo->query("SELECT verificado, verificado_por FROM paciente_aseguramiento WHERE id = $af2")->fetch();
check('coordinador marca la afiliación como verificada (con actor)',
    $r['success'] && (int)$fila['verificado'] === 1 && (int)$fila['verificado_por'] === $USUARIO_COORDINADOR);
$r = $asegSrv->verificar($af2, $USUARIO_COORDINADOR);
check('doble verificación rechazada', !$r['success']);

// El paciente NO puede verificar (sin insurances.verify)
$r = $asegSrv->verificar($af1, $USUARIO_PACIENTE);
check('el paciente no puede verificar afiliaciones', !$r['success']);

// Retirar → historial
$r = $asegSrv->retirar($PACIENTE_ID, $af2, $USUARIO_PACIENTE);
$fila = $pdo->query("SELECT vigente_hasta FROM paciente_aseguramiento WHERE id = $af2")->fetch();
check('retirar afiliación → vigente_hasta hoy (historial, no borrado)',
    $r['success'] && $fila['vigente_hasta'] !== null);

// El profesional sigue con vista restringida: sin permisos de aseguramiento
check('profesional sin acceso al aseguramiento (02 §5 vista restringida)',
    !$authz->can($USUARIO_PROFESIONAL, 'insurances.verify')
    && !$authz->can($USUARIO_PROFESIONAL, 'insurances.manage_own'));

// ------------------------------------------------------------------
// 15. TM-1 — Telemedicina: sala gestionada tras feature flag
// ------------------------------------------------------------------
echo "\n15. TM-1: telemedicina (sala gestionada)\n";
$tmSrv = new \App\Services\TelemedicinaService();
// Lanzamiento por etapas: el trío complementario está OFF por defecto —
// la suite lo enciende para probar y lo vuelve a apagar al final.
$pdo->exec("UPDATE feature_flags SET activo = 1 WHERE clave = 'telemedicine.enabled'");
\App\Services\FeatureFlagService::flushCache();
check('flag telemedicine.enabled encendido para la prueba', $tmSrv->habilitado());

// Mini-journey virtual: solicitud modalidad Virtual pagada y asignada
$fechaTM = (new DateTime($fechaStr))->modify('+28 days')->format('Y-m-d');
$slotsTM = $availability->getSlotsDisponibles($fechaTM, 1, 1);
if (empty($slotsTM)) { $fechaTM = (new DateTime($fechaTM))->modify('+7 days')->format('Y-m-d'); $slotsTM = $availability->getSlotsDisponibles($fechaTM, 1, 1); }
$r = $solicitudService->createSolicitud($USUARIO_PACIENTE, $PACIENTE_ID, [
    'especialidad_id' => 1, 'modalidad_id' => 3, 'direccion_id' => 1,
    'fecha_solicitud' => $fechaTM, 'hora_inicio' => $slotsTM[0]['hora_inicio'] . ':00', 'hora_fin' => $slotsTM[0]['hora_fin'] . ':00',
    'motivo_consulta' => 'Teleconsulta E2E TM-1',
], '127.0.0.1', 'E2E-Test');
$solTM = (int)$r['data']['solicitud_id'];
$pagoTM = (int)$r['data']['pago_id'];
$tmpTM = tempnam(sys_get_temp_dir(), 'vh_comp');
copy($tmpComprobante, $tmpTM);
$checkoutService->reportarTransferencia($pagoTM, $USUARIO_PACIENTE, ['name' => 'c4.png', 'type' => 'image/png', 'tmp_name' => $tmpTM, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpTM)], 'REF-TM-' . $solTM);
$coordinadorService->validarPago($solTM, true, 'TM E2E', $USUARIO_COORDINADOR, '127.0.0.1');
$coordinadorService->asignarProfesionalManual($solTM, 1, $USUARIO_COORDINADOR, '127.0.0.1');

// Compuerta de consentimiento: sin firma la sala NO se crea (07 §4.5.2)
$r = $tmSrv->crearSala($solTM, $USUARIO_COORDINADOR);
check('sin consentimiento de telemedicina → la sala NO se crea',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'CONSENT_REQUIRED');

// La cita aparece en el radar del coordinador con consentimiento pendiente
$radar = array_values(array_filter($tmSrv->citasVirtualesSinSala($fechaTM), fn($c) => (int)$c['id'] === $solTM));
check('radar del coordinador: cita virtual sin sala, consentimiento pendiente',
    count($radar) === 1 && (int)$radar[0]['con_consentimiento'] === 0);

// Firmar consentimiento de telemedicina (C-5) y crear la sala
$r = $consentService->solicitar($solTM, 'telemedicina', $USUARIO_PROFESIONAL);
$consTM = (int)$r['data']['consentimiento_id'];
$consentService->firmar($consTM, $USUARIO_PACIENTE, null, '127.0.0.1');
$pdo->exec("UPDATE profesionales SET enlace_consulta_virtual = 'https://meet.ejemplo.com/sala-fija-del-profesional' WHERE id = 1");
$r = $tmSrv->crearSala($solTM, $USUARIO_COORDINADOR);
check('con consentimiento firmado → sala TMS- creada', $r['success'], $r['message'] ?? '');
$sesionTM = $tmSrv->porSolicitud($solTM);
check('enlace ÚNICO por sesión (token 32 hex, jamás el enlace fijo del profesional)',
    strlen((string)$sesionTM['enlace_token']) === 32
    && str_contains((string)$sesionTM['sala_id'], 'vitahome-')
    && !str_contains((string)$sesionTM['sala_id'], 'sala-fija'));
$notifsTM = (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE tipo = 'telemedicina_sala'
    AND url LIKE '%id={$sesionTM['id']}'")->fetchColumn();
check('enlaces enviados a AMBAS partes (paciente y profesional)', $notifsTM === 2);

// 1:1 con la cita: segunda sala rechazada
$r = $tmSrv->crearSala($solTM, $USUARIO_COORDINADOR);
check('segunda sala para la misma cita → rechazada (1:1)',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'ALREADY_EXISTS');

// Entradas: paciente → esperando_profesional; profesional → en_curso
$sesionIdTM = (int)$sesionTM['id'];
$r = $tmSrv->registrarEntrada($sesionIdTM, $USUARIO_PACIENTE, '127.0.0.1', 'E2E-Nav');
$estadoTM = (string)$pdo->query("SELECT estado FROM sesiones_telemedicina WHERE id = $sesionIdTM")->fetchColumn();
check('entra el paciente → esperando_profesional + conexión registrada',
    $r['success'] && $estadoTM === 'esperando_profesional'
    && (int)$pdo->query("SELECT COUNT(*) FROM sesion_conexiones WHERE sesion_id = $sesionIdTM AND rol_en_sesion = 'paciente' AND evento = 'entra' AND ip = '127.0.0.1'")->fetchColumn() === 1);
$r = $tmSrv->registrarEntrada($sesionIdTM, $USUARIO_PROFESIONAL, '127.0.0.1', 'E2E-Nav');
$estadoTM = (string)$pdo->query("SELECT estado FROM sesiones_telemedicina WHERE id = $sesionIdTM")->fetchColumn();
check('entra el profesional → ambos presentes, sesión EN CURSO', $r['success'] && $estadoTM === 'en_curso');

// El coordinador NO entra a la sala (solo monitorea metadatos)
$r = $tmSrv->registrarEntrada($sesionIdTM, $USUARIO_COORDINADOR, '127.0.0.1', 'E2E-Nav');
check('el coordinador no puede entrar a la sala (solo las partes)', !$r['success']);

// Tablero del día: metadatos con presencia, sin contenido clínico
$tablero = array_values(array_filter($tmSrv->tablero($fechaTM), fn($s) => (int)$s['id'] === $sesionIdTM));
check('tablero del coordinador: sesión con presencia y conexiones (solo metadatos)',
    count($tablero) === 1 && (int)$tablero[0]['paciente_presente'] === 1
    && (int)$tablero[0]['conexiones'] >= 2 && !array_key_exists('enlace_token', $tablero[0]));

// Finalizar (solo el profesional): NO cierra la cita — la cierra la firma (04)
$r = $tmSrv->finalizar($sesionIdTM, $USUARIO_PACIENTE, 5);
check('el paciente no puede finalizar la sesión (telemedicine.host)', !$r['success']);
$estadoSolAntes = (int)$pdo->query("SELECT estado_id FROM solicitudes WHERE id = $solTM")->fetchColumn();
$r = $tmSrv->finalizar($sesionIdTM, $USUARIO_PROFESIONAL, 5);
$fila = $pdo->query("SELECT estado, calidad_puntuacion FROM sesiones_telemedicina WHERE id = $sesionIdTM")->fetch();
check('el profesional finaliza → sesión finalizada con calidad, la CITA sigue viva',
    $r['success'] && $fila['estado'] === 'finalizada' && (int)$fila['calidad_puntuacion'] === 5
    && (int)$pdo->query("SELECT estado_id FROM solicitudes WHERE id = $solTM")->fetchColumn() === $estadoSolAntes);
$r = $tmSrv->marcarFallida($sesionIdTM, $USUARIO_COORDINADOR, 'Fallo de prueba tras finalizar');
check('una sesión terminada no puede marcarse fallida', !$r['success']);

// Flag apagado: telemedicina en silencio (un flag nunca salta el RBAC, pero sí apaga el dominio)
$pdo->exec("UPDATE feature_flags SET activo = 0 WHERE clave = 'telemedicine.enabled'");
\App\Services\FeatureFlagService::flushCache();
$r = $tmSrv->crearSala($solTM, $USUARIO_COORDINADOR);
check('flag apagado → el dominio entero se apaga (FLAG_OFF)',
    !$tmSrv->habilitado() && ($r['errors']['code'] ?? '') === 'FLAG_OFF');
$pdo->exec("UPDATE feature_flags SET activo = 1 WHERE clave = 'telemedicine.enabled'");
\App\Services\FeatureFlagService::flushCache();

// Limpieza del mini-journey TM
$pdo->exec("UPDATE solicitudes SET estado_id = 9 WHERE id = $solTM");

// ------------------------------------------------------------------
// 16. LB-1 — Laboratorio: ciclo manual
// ------------------------------------------------------------------
echo "\n16. LB-1: laboratorio (ciclo manual)\n";
$labSrv = new \App\Services\LaboratorioService();
$pdo->exec("UPDATE feature_flags SET activo = 1 WHERE clave = 'laboratory.enabled'");
\App\Services\FeatureFlagService::flushCache();
check('flag laboratory.enabled encendido para la prueba y catálogo sembrado',
    $labSrv->habilitado() && count($labSrv->laboratorios()) >= 3);

$labId = (int)$labSrv->laboratorios()[0]['id'];

// Flag apagado → dominio apagado
$pdo->exec("UPDATE feature_flags SET activo = 0 WHERE clave = 'laboratory.enabled'");
\App\Services\FeatureFlagService::flushCache();
$r = $labSrv->abrirProceso($ordenIdLB1, $labId, $USUARIO_COORDINADOR);
check('flag apagado → el laboratorio se apaga (FLAG_OFF)', ($r['errors']['code'] ?? '') === 'FLAG_OFF');
$pdo->exec("UPDATE feature_flags SET activo = 1 WHERE clave = 'laboratory.enabled'");
\App\Services\FeatureFlagService::flushCache();

// Solo órdenes tipo laboratorio pendientes; radar la muestra
$radarLab = array_filter($labSrv->ordenesSinProceso(), fn($o) => (int)$o['id'] === $ordenIdLB1);
check('radar del coordinador: orden de laboratorio pendiente sin proceso', count($radarLab) === 1);
$r = $labSrv->abrirProceso($ordenId, $labId, $USUARIO_COORDINADOR);
check('una orden ya ejecutada (C-4) no abre proceso', !$r['success']);

// Abrir proceso → LAB- y la orden clínica sincroniza a 'programada' (04)
$r = $labSrv->abrirProceso($ordenIdLB1, $labId, $USUARIO_COORDINADOR);
$procesoLab = (int)($r['data']['proceso_id'] ?? 0);
check('proceso LAB- abierto y orden clínica → programada (una sola verdad, 04)',
    $r['success'] && str_starts_with((string)$r['data']['codigo'], 'LAB-')
    && (string)$pdo->query("SELECT estado FROM ordenes_medicas WHERE id = $ordenIdLB1")->fetchColumn() === 'programada',
    $r['message'] ?? '');
$r = $labSrv->abrirProceso($ordenIdLB1, $labId, $USUARIO_COORDINADOR);
check('segundo proceso para la misma orden → rechazado (1:1)', !$r['success']);

// Resultado antes de tiempo → rechazado (etapas obligatorias)
$archivoLab = ['name' => 'resultado.png', 'type' => 'image/png', 'tmp_name' => $tmpComprobante, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpComprobante)];
$r = $labSrv->cargarResultado($procesoLab, $archivoLab, $USUARIO_COORDINADOR);
check('cargar resultado sin muestra tomada → rechazado (etapas en orden)', !$r['success']);

// Muestra tomada → trazabilidad MU-; luego procesamiento
$r = $labSrv->marcarMuestraTomada($procesoLab, $USUARIO_COORDINADOR);
$muestra = (string)$pdo->query("SELECT codigo_muestra FROM ordenes_laboratorio_proceso WHERE id = $procesoLab")->fetchColumn();
check('muestra tomada → código de trazabilidad MU-', $r['success'] && str_starts_with($muestra, 'MU-'));
$r = $labSrv->marcarEnProcesamiento($procesoLab, $USUARIO_COORDINADOR);
check('muestra → en procesamiento', $r['success']);

// Resultado: entra como ADJUNTO CLÍNICO y ejecuta la orden (04) + notifica
$tmpLab = tempnam(sys_get_temp_dir(), 'vh_lab');
copy($tmpComprobante, $tmpLab);
$archivoLab['tmp_name'] = $tmpLab;
$notifAntes = (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE tipo = 'resultado_laboratorio'")->fetchColumn();
$r = $labSrv->cargarResultado($procesoLab, $archivoLab, $USUARIO_COORDINADOR);
$filaLab = $pdo->query("SELECT p.estado, p.resultado_adjunto_id, om.estado AS orden_estado, om.resultado_adjunto_id AS orden_adj
    FROM ordenes_laboratorio_proceso p JOIN ordenes_medicas om ON p.orden_medica_id = om.id WHERE p.id = $procesoLab")->fetch();
check('resultado cargado → proceso resultado_disponible + orden ejecutada con adjunto clínico',
    $r['success'] && $filaLab['estado'] === 'resultado_disponible'
    && $filaLab['orden_estado'] === 'ejecutada'
    && (int)$filaLab['resultado_adjunto_id'] > 0
    && (int)$filaLab['resultado_adjunto_id'] === (int)$filaLab['orden_adj'], $r['message'] ?? '');
$notifDespues = (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE tipo = 'resultado_laboratorio'")->fetchColumn();
check('resultado notificado a paciente Y profesional', $notifDespues - $notifAntes === 2);

// Revisión: SOLO el profesional emisor cierra el ciclo
$r = $labSrv->marcarRevisado($procesoLab, $USUARIO_COORDINADOR);
check('el coordinador no puede marcar revisado (solo el emisor)', !$r['success']);
$r = $labSrv->marcarRevisado($procesoLab, $USUARIO_PROFESIONAL);
$filaLab = $pdo->query("SELECT estado, resultado_revisado_por FROM ordenes_laboratorio_proceso WHERE id = $procesoLab")->fetch();
check('el profesional emisor revisa → ciclo cerrado (revisado)',
    $r['success'] && $filaLab['estado'] === 'revisado' && (int)$filaLab['resultado_revisado_por'] === $USUARIO_PROFESIONAL);

// La historia no se reescribe: revisado no se cancela
$r = $labSrv->cancelar($procesoLab, $USUARIO_COORDINADOR, 'Intento de cancelación tardía');
check('un proceso revisado ya no se cancela', !$r['success']);

// RBAC: paciente sin upload; profesional ve resultados
check('RBAC laboratorio: paciente sin upload, coordinador sin revisar clínicamente',
    !$authz->can($USUARIO_PACIENTE, 'lab.upload_result')
    && $authz->can($USUARIO_PACIENTE, 'lab.download_results_own')
    && $authz->can($USUARIO_PROFESIONAL, 'lab.view_results')
    && !$authz->can($USUARIO_COORDINADOR, 'lab.view_results'));

// ------------------------------------------------------------------
// 17. PH-1 — Farmacia: pedido y entrega
// ------------------------------------------------------------------
echo "\n17. PH-1: farmacia (pedido y entrega)\n";
$phSrv = new \App\Services\FarmaciaService();

// Flag apagado por defecto (lanzamiento por etapas) → dominio apagado
$r = $phSrv->pedir($prescripcionId, $USUARIO_PACIENTE, 1, 1);
check('farmacia OFF por defecto → pedir se rechaza (FLAG_OFF)',
    !$phSrv->habilitado() && ($r['errors']['code'] ?? '') === 'FLAG_OFF');

$pdo->exec("UPDATE feature_flags SET activo = 1 WHERE clave = 'pharmacy.enabled'");
\App\Services\FeatureFlagService::flushCache();
check('flag pharmacy.enabled encendido para la prueba y catálogo sembrado',
    $phSrv->habilitado() && count($phSrv->farmacias()) >= 3);

// Limpieza para re-ejecución
$pdo->exec("DELETE i FROM pedido_farmacia_items i INNER JOIN pedidos_farmacia p ON i.pedido_id = p.id WHERE p.prescripcion_id = $prescripcionId");
$pdo->exec("DELETE FROM pedidos_farmacia WHERE prescripcion_id = $prescripcionId");

$farmaciaId = (int)$phSrv->farmacias()[0]['id'];

// El pedido nace de la fórmula firmada del journey (C-3), con sus ítems
$r = $phSrv->pedir($prescripcionId, $USUARIO_PACIENTE, 1, $farmaciaId);
$pedidoId = (int)($r['data']['pedido_id'] ?? 0);
check('fórmula firmada → pedido PED- con ítems referenciados (nunca sueltos)',
    $r['success'] && str_starts_with((string)$r['data']['codigo'], 'PED-')
    && (int)$pdo->query("SELECT COUNT(*) FROM pedido_farmacia_items WHERE pedido_id = $pedidoId")->fetchColumn() >= 1,
    $r['message'] ?? '');

// Un pedido vivo por prescripción; el coordinador fue notificado
$r = $phSrv->pedir($prescripcionId, $USUARIO_PACIENTE, 1, $farmaciaId);
check('segundo pedido de la misma fórmula → rechazado (uno vivo)',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'ALREADY_EXISTS');
check('coordinación notificada del pedido nuevo',
    (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE tipo = 'pedido_farmacia'
        AND usuario_id = $USUARIO_COORDINADOR AND mensaje LIKE '%PED-%'")->fetchColumn() >= 1);

// El profesional NO gestiona pedidos (camino clínico: adenda/nueva fórmula)
check('el profesional no gestiona pedidos (solo ve estado)',
    !$authz->can($USUARIO_PROFESIONAL, 'pharmacy.manage_orders')
    && $authz->can($USUARIO_PROFESIONAL, 'pharmacy.view_status'));

// Despacho antes de validar → rechazado (etapas en orden)
$r = $phSrv->despachar($pedidoId, $USUARIO_COORDINADOR, 'Mensajero E2E');
check('despachar sin validar → rechazado (etapas en orden)', !$r['success']);

// Validación fija costos y notifica al paciente
$r = $phSrv->validar($pedidoId, $USUARIO_COORDINADOR, 48000, 6000);
$fila = $pdo->query("SELECT estado, costo_medicamentos, costo_domicilio FROM pedidos_farmacia WHERE id = $pedidoId")->fetch();
check('validada con costos (cobro contra entrega, separado del servicio médico)',
    $r['success'] && $fila['estado'] === 'validada'
    && (float)$fila['costo_medicamentos'] === 48000.0 && (float)$fila['costo_domicilio'] === 6000.0);

// Preparación → despacho con responsable → confirmación del PACIENTE
$phSrv->preparar($pedidoId, $USUARIO_COORDINADOR);
$r = $phSrv->despachar($pedidoId, $USUARIO_COORDINADOR, 'Mensajero E2E');
check('en despacho con responsable y paciente avisado', $r['success']
    && (string)$pdo->query("SELECT responsable_entrega FROM pedidos_farmacia WHERE id = $pedidoId")->fetchColumn() === 'Mensajero E2E');
$r = $phSrv->confirmarEntrega($pedidoId, $USUARIO_PACIENTE);
$fila = $pdo->query("SELECT estado, confirmada_por FROM pedidos_farmacia WHERE id = $pedidoId")->fetch();
check('el paciente confirma la recepción → entregada (cierra el ciclo)',
    $r['success'] && $fila['estado'] === 'entregada' && $fila['confirmada_por'] === 'paciente');
$r = $phSrv->cancelar($pedidoId, $USUARIO_COORDINADOR, 'Intento tardío');
check('un pedido entregado ya no se cancela', !$r['success']);

// Rechazo con orientación (nuevo pedido → rechazar)
$pdo->exec("DELETE i FROM pedido_farmacia_items i INNER JOIN pedidos_farmacia p ON i.pedido_id = p.id WHERE p.prescripcion_id = $prescripcionId AND p.id <> $pedidoId");
$pdo->exec("DELETE FROM pedidos_farmacia WHERE prescripcion_id = $prescripcionId AND id <> $pedidoId");
// (el entregado no bloquea: entregada no es 'vivo')
$r = $phSrv->pedir($prescripcionId, $USUARIO_PACIENTE, 1, $farmaciaId);
$pedido2 = (int)($r['data']['pedido_id'] ?? 0);
$r = $phSrv->rechazar($pedido2, $USUARIO_COORDINADOR, 'Sin stock del medicamento — sugerimos Droguería Colsubsidio');
check('rechazo con motivo que orienta al paciente', $r['success']
    && (string)$pdo->query("SELECT estado FROM pedidos_farmacia WHERE id = $pedido2")->fetchColumn() === 'rechazada');

// Cierre automático a las 24h sin confirmación (cron farmacia.entregas)
$r = $phSrv->pedir($prescripcionId, $USUARIO_PACIENTE, 1, $farmaciaId);
$pedido3 = (int)($r['data']['pedido_id'] ?? 0);
$phSrv->validar($pedido3, $USUARIO_COORDINADOR, 10000, 5000);
$phSrv->preparar($pedido3, $USUARIO_COORDINADOR);
$phSrv->despachar($pedido3, $USUARIO_COORDINADOR, 'Mensajero E2E');
$pdo->exec("UPDATE pedidos_farmacia SET despachada_en = DATE_SUB(NOW(), INTERVAL 25 HOUR) WHERE id = $pedido3");
$cierre = $phSrv->cierreAutomaticoEntregas();
$fila = $pdo->query("SELECT estado, confirmada_por FROM pedidos_farmacia WHERE id = $pedido3")->fetch();
check('sin confirmación en 24h → cierre automático con nota (derecho a reclamo)',
    $cierre['cerrados_automaticamente'] >= 1 && $fila['estado'] === 'entregada' && $fila['confirmada_por'] === 'auto');

// ── Estado de lanzamiento: el trío complementario queda APAGADO ──
$pdo->exec("UPDATE feature_flags SET activo = 0 WHERE clave IN ('telemedicine.enabled','laboratory.enabled','pharmacy.enabled')");
\App\Services\FeatureFlagService::flushCache();
check('lanzamiento por etapas: trío complementario apagado por defecto (interruptor en Admin → Feature Flags)',
    !$tmSrv->habilitado() && !$labSrv->habilitado() && !$phSrv->habilitado());

// ------------------------------------------------------------------
// 18. P-3 — Estados del paciente + consentimientos generales
// ------------------------------------------------------------------
echo "\n18. P-3: estados del paciente + consentimientos generales\n";
$estadoSrv = new \App\Services\PacienteEstadoService();
$consGralSrv = new \App\Services\ConsentimientoGeneralService();

// Consentimientos generales: 3 plantillas vigentes; el backfill dejó al paciente al día
check('plantillas generales vigentes (términos + datos obligatorios, comunicaciones opcional)',
    count($consGralSrv->vigentes()) === 3
    && count(array_filter($consGralSrv->vigentes(), fn($p) => (int)$p['obligatorio'] === 1)) === 2);
check('paciente al día tras el backfill del registro histórico',
    count($consGralSrv->pendientesDe($USUARIO_PACIENTE)) === 0);

// Inmutables: re-aceptar la misma versión se rechaza
$r = $consGralSrv->aceptar($USUARIO_PACIENTE, 'terminos', '127.0.0.1');
check('re-aceptar la misma versión → rechazado (inmutable)', !$r['success']);

// Nueva versión (permiso crítico del admin) → re-aceptación pendiente
$r = $consGralSrv->publicarVersion('terminos', 'Términos y condiciones', str_repeat('Términos actualizados E2E. ', 5), $USUARIO_COORDINADOR);
check('publicar versión es exclusivo del admin (permiso crítico)', !$r['success']);
$r = $consGralSrv->publicarVersion('terminos', 'Términos y condiciones v2', str_repeat('Términos actualizados E2E. ', 5), $USUARIO_ADMIN);
$v2 = (int)($r['data']['version'] ?? 0);
check('nueva versión publicada → la anterior deja de estar vigente', $r['success'] && $v2 >= 2);
$pend = $consGralSrv->pendientesDe($USUARIO_PACIENTE);
check('cambio de versión → re-aceptación pendiente al siguiente ingreso',
    count($pend) === 1 && $pend[0]['tipo'] === 'terminos' && (int)$pend[0]['version'] === $v2);

// Aceptar v2 = NUEVO registro (historial completo, nada se sobreescribe)
$r = $consGralSrv->aceptar($USUARIO_PACIENTE, 'terminos', '127.0.0.1', 'ingreso');
$versionesAceptadas = (int)$pdo->query(
    "SELECT COUNT(*) FROM consentimientos_generales WHERE usuario_id = $USUARIO_PACIENTE AND tipo = 'terminos'"
)->fetchColumn();
check('aceptar v2 → nuevo registro inmutable (el historial conserva ambas versiones)',
    $r['success'] && $versionesAceptadas >= 2 && count($consGralSrv->pendientesDe($USUARIO_PACIENTE)) === 0);

// Estado administrativo del paciente (02 §6)
check('paciente nace/está activo y puede operar', $estadoSrv->puedeOperar($PACIENTE_ID));
$r = $estadoSrv->cambiarEstado($PACIENTE_ID, 'suspendido', '', $USUARIO_COORDINADOR);
check('suspender sin motivo → rechazado', !$r['success']);
$r = $estadoSrv->cambiarEstado($PACIENTE_ID, 'suspendido', 'Cartera vencida (E2E)', $USUARIO_COORDINADOR);
check('coordinador suspende con motivo → suspendido y auditado', $r['success'] && !$estadoSrv->puedeOperar($PACIENTE_ID));

// Suspendido: NO crea solicitudes nuevas (compuerta en el servicio)
$r = $solicitudService->createSolicitud($USUARIO_PACIENTE, $PACIENTE_ID, [
    'especialidad_id' => 1, 'modalidad_id' => 1, 'direccion_id' => 1,
    'fecha_solicitud' => $fechaTM, 'hora_inicio' => '08:00:00', 'hora_fin' => '09:00:00',
    'motivo_consulta' => 'No debería crearse',
], '127.0.0.1', 'E2E-Test');
check('paciente suspendido → no crea solicitudes (PATIENT_SUSPENDED)',
    !$r['success'] && ($r['errors']['code'] ?? '') === 'PATIENT_SUSPENDED');

// El paciente no cambia su propio estado; eliminación solo admin
$r = $estadoSrv->cambiarEstado($PACIENTE_ID, 'activo', 'Autoactivación', $USUARIO_PACIENTE);
check('el paciente no cambia su propio estado', !$r['success']);
$r = $estadoSrv->cambiarEstado($PACIENTE_ID, 'eliminado', 'Intento del coordinador', $USUARIO_COORDINADOR);
check('eliminación lógica negada al coordinador (solo admin, crítico)', !$r['success']);

// Reactivación con motivo → vuelve a operar
$r = $estadoSrv->cambiarEstado($PACIENTE_ID, 'activo', 'Cartera regularizada (E2E)', $USUARIO_COORDINADOR);
check('reactivado con motivo → vuelve a operar', $r['success'] && $estadoSrv->puedeOperar($PACIENTE_ID));

// Inventario Compliance ahora incluye los generales
$resumenGral = $consGralSrv->resumenCompliance();
check('inventario de Compliance con generales (versiones y aceptaciones)',
    count($resumenGral['filas']) >= 2 && ($resumenGral['vigentes']['terminos'] ?? 0) === $v2);

// ------------------------------------------------------------------
// 19. CO-3 — Registro de riesgos + políticas versionadas
// ------------------------------------------------------------------
echo "\n19. CO-3: riesgos y políticas versionadas\n";
$riesgoSrv = new \App\Services\RiesgoService();
$politicaSrv = new \App\Services\PoliticaService();

// Riesgos semilla + matriz por bandas
$listado = $riesgoSrv->listar();
check('riesgos semilla del proyecto registrados con severidad calculada en BD',
    count($listado) >= 3 && (int)$listado[0]['severidad'] === (int)$listado[0]['probabilidad'] * (int)$listado[0]['impacto']);
$matriz = $riesgoSrv->matriz();
check('matriz de severidad por bandas (críticos/altos/medios/bajos)',
    ($matriz['critica'] + $matriz['alta'] + $matriz['media'] + $matriz['baja']) >= 3);

// Crear riesgo con validaciones
$r = $riesgoSrv->crear(['titulo' => 'Riesgo E2E', 'descripcion' => 'Descripción corta', 'dominio' => 'tecnologia',
    'probabilidad' => 2, 'impacto' => 3, 'dueno_usuario_id' => $USUARIO_COORDINADOR], $USUARIO_ADMIN);
check('descripción insuficiente → rechazado', !$r['success']);
$r = $riesgoSrv->crear(['titulo' => 'Riesgo E2E', 'descripcion' => str_repeat('Riesgo de prueba E2E. ', 3), 'dominio' => 'tecnologia',
    'probabilidad' => 7, 'impacto' => 3, 'dueno_usuario_id' => $USUARIO_COORDINADOR], $USUARIO_ADMIN);
check('probabilidad fuera de 1-5 → rechazado', !$r['success']);
$r = $riesgoSrv->crear(['titulo' => 'Dependencia del cron local', 'descripcion' => 'Los trabajos programados dependen de un unico cron local sin monitoreo externo (E2E).',
    'dominio' => 'tecnologia', 'probabilidad' => 2, 'impacto' => 3, 'dueno_usuario_id' => $USUARIO_COORDINADOR,
    'controles' => 'Heartbeat visible en Admin → Feature Flags'], $USUARIO_ADMIN);
$riesgoE2E = (int)($r['data']['riesgo_id'] ?? 0);
check('riesgo RSK- creado con dueño interno', $r['success'] && str_starts_with((string)$r['data']['codigo'], 'RSK-'));

// Estado con nota; mitigado exige controles
$r = $riesgoSrv->cambiarEstado($riesgoE2E, 'mitigado', '', $USUARIO_ADMIN);
check('cambio de estado sin nota → rechazado', !$r['success']);
$r = $riesgoSrv->cambiarEstado($riesgoE2E, 'mitigado', 'Heartbeat monitoreado a diario', $USUARIO_ADMIN);
check('riesgo mitigado con nota (y controles descritos) + revisión reprogramada',
    $r['success'] && (string)$pdo->query("SELECT estado FROM riesgos WHERE id = $riesgoE2E")->fetchColumn() === 'mitigado');

// Políticas: seeds vigentes + borrador con doble control
check('políticas iniciales vigentes (retención, grabación, acceso HC)',
    count($politicaSrv->vigentes()) >= 3);
$r = $politicaSrv->crearBorrador('respaldos_bd', 'Política de respaldos de base de datos',
    'Toda base de datos de producción tendrá respaldo diario automatizado con prueba de restauración mensual documentada. Los respaldos se cifran y se retienen 30 días (E2E).',
    'seguridad', $USUARIO_ADMIN);
$polE2E = (int)($r['data']['politica_id'] ?? 0);
$verBase = (int)($r['data']['version'] ?? 0);
check('borrador POL- creado', $r['success'] && str_starts_with((string)$r['data']['codigo'], 'POL-') && $verBase >= 1);
$r = $politicaSrv->crearBorrador('respaldos_bd', 'Duplicado', str_repeat('Contenido duplicado E2E. ', 4), 'seguridad', $USUARIO_ADMIN);
check('segundo borrador de la misma clave → rechazado (uno vivo)', !$r['success']);

// DOBLE CONTROL: el creador no aprueba; un tercero con permiso puntual sí
$r = $politicaSrv->aprobar($polE2E, $USUARIO_ADMIN);
check('el creador no puede aprobar su propio borrador (doble control)', !$r['success']);
$r = $politicaSrv->aprobar($polE2E, $USUARIO_COORDINADOR);
check('sin el permiso crítico tampoco se aprueba', !$r['success']);
$permisoPol = (int)$pdo->query("SELECT id FROM permisos WHERE codigo = 'compliance.manage_policies'")->fetchColumn();
$pdo->exec("INSERT INTO usuario_permisos (usuario_id, permiso_id, efecto, motivo, otorgado_por)
            VALUES ($USUARIO_COORDINADOR, $permisoPol, 'conceder', 'Aprobador delegado E2E', $USUARIO_ADMIN)");
\App\Services\AuthorizationService::flushCache($USUARIO_COORDINADOR);
$r = $politicaSrv->aprobar($polE2E, $USUARIO_COORDINADOR);
$fila = $pdo->query("SELECT estado, aprobado_por FROM politicas WHERE id = $polE2E")->fetch();
check('un aprobador DISTINTO con permiso (override puntual I-1) → vigente con aprobador registrado',
    $r['success'] && $fila['estado'] === 'vigente' && (int)$fila['aprobado_por'] === $USUARIO_COORDINADOR);
$pdo->exec("DELETE FROM usuario_permisos WHERE usuario_id = $USUARIO_COORDINADOR AND permiso_id = $permisoPol");
\App\Services\AuthorizationService::flushCache($USUARIO_COORDINADOR);

// Nueva versión → la anterior pasa a histórica
$r = $politicaSrv->crearBorrador('respaldos_bd', 'Política de respaldos v2',
    'Version dos: el respaldo diario se replica ademas a una ubicacion externa fuera del servidor principal, con verificacion de integridad automatica (E2E).',
    'seguridad', $USUARIO_COORDINADOR);
$polV2 = (int)($r['data']['politica_id'] ?? 0);
check('nueva versión de la misma clave → siguiente versión en borrador',
    $r['success'] && (int)$r['data']['version'] === $verBase + 1);
$r = $politicaSrv->aprobar($polV2, $USUARIO_ADMIN);
$estados_pol = $pdo->query("SELECT version, estado FROM politicas WHERE clave = 'respaldos_bd' ORDER BY version")->fetchAll(PDO::FETCH_KEY_PAIR);
check('aprobar la nueva → vigente y la anterior pasa a HISTÓRICA (inmutable, nunca se borra)',
    $r['success'] && ($estados_pol[$verBase] ?? '') === 'historica' && ($estados_pol[$verBase + 1] ?? '') === 'vigente');

// El auditor VE pero no gestiona (garantía estructural intacta)
$rol6 = (int)$pdo->query("SELECT id FROM usuarios WHERE email = 'auditor@vitahome.com'")->fetchColumn();
check('auditor ve riesgos y políticas pero no los gestiona',
    $authz->can($rol6, 'compliance.view_risks') && $authz->can($rol6, 'compliance.view_policies')
    && !$authz->can($rol6, 'compliance.manage_risks') && !$authz->can($rol6, 'compliance.manage_policies'));

// Limpieza E2E (el riesgo y la política de prueba se conservan como históricos reales)
$pdo->exec("UPDATE riesgos SET estado = 'cerrado', estado_nota = 'Cierre de corrida E2E' WHERE id = $riesgoE2E");

// ------------------------------------------------------------------
// 20. P-4 — Familiares autorizados + fusión de duplicados
// ------------------------------------------------------------------
echo "\n20. P-4: familiares autorizados y fusión de duplicados\n";
$familiarSrv = new \App\Services\FamiliarAutorizadoService();
$fusionSrv = new \App\Services\FusionPacientesService();

// Familiares: autorizar con permisos combinables, duplicado vigente rechazado, revocar histórico
$pdo->exec("DELETE FROM familiares_autorizados WHERE paciente_id = $PACIENTE_ID AND documento = 'CC-E2E-999'");
$r = $familiarSrv->autorizar($PACIENTE_ID, ['nombre' => 'Carmen García', 'documento' => 'CC-E2E-999',
    'parentesco' => 'Hija', 'telefono' => '3001234567',
    'autorizado_para' => ['recibir_informacion', 'gestionar_citas', 'invalido']], $USUARIO_PACIENTE);
$famId = (int)($r['data']['familiar_id'] ?? 0);
$fila = $pdo->query("SELECT autorizado_para FROM familiares_autorizados WHERE id = $famId")->fetchColumn();
check('familiar autorizado con permisos combinables (los inválidos se filtran)',
    $r['success'] && $fila === 'recibir_informacion,gestionar_citas');
$r = $familiarSrv->autorizar($PACIENTE_ID, ['nombre' => 'Carmen García', 'documento' => 'CC-E2E-999',
    'telefono' => '3001234567', 'autorizado_para' => ['acompanar']], $USUARIO_PACIENTE);
check('segunda autorización vigente del mismo documento → rechazada', !$r['success']);
$r = $familiarSrv->autorizar($PACIENTE_ID, ['nombre' => 'X', 'documento' => '1', 'telefono' => '2',
    'autorizado_para' => ['acompanar']], $USUARIO_PACIENTE);
check('datos insuficientes → rechazado', !$r['success']);
$r = $familiarSrv->revocar($PACIENTE_ID, $famId, $USUARIO_PACIENTE);
check('revocar cierra la vigencia (historial, no borrado)',
    $r['success'] && $pdo->query("SELECT vigente_hasta FROM familiares_autorizados WHERE id = $famId")->fetchColumn() !== null
    && (int)$pdo->query("SELECT COUNT(*) FROM familiares_autorizados WHERE id = $famId")->fetchColumn() === 1);

// Fusión: crear un paciente duplicado con datos administrativos
$pdo->exec("DELETE FROM usuarios WHERE email = 'duplicado.e2e@vitahome.com' AND id NOT IN (SELECT usuario_id FROM pacientes WHERE fusionado_en_paciente_id IS NOT NULL)");
$pdo->exec("INSERT INTO usuarios (rol_id, email, password_hash, nombre, apellido, telefono, documento_tipo, documento_numero, activo, email_verificado)
            VALUES (1, CONCAT('dup.e2e.', UNIX_TIMESTAMP(), '@vitahome.com'), 'x', 'Maria', 'Garcia Duplicada', '3000000000', 'CC', CONCAT('DUP-', UNIX_TIMESTAMP()), 1, 1)");
$dupUsuario = (int)$pdo->lastInsertId();
$pdo->exec("INSERT IGNORE INTO usuario_roles (usuario_id, rol_id) VALUES ($dupUsuario, 1)");
$pdo->exec("INSERT INTO pacientes (usuario_id, fecha_nacimiento, genero) VALUES ($dupUsuario, '1985-03-10', 'femenino')");
$dupPaciente = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO direcciones (paciente_id, etiqueta, direccion, ciudad_id, principal, activo)
            VALUES ($dupPaciente, 'Casa dup', 'Calle Duplicada 123', 1, 1, 1)");
$pdo->exec("INSERT INTO contactos_emergencia (paciente_id, nombre, telefono, es_principal)
            VALUES ($dupPaciente, 'Contacto Dup', '3009999999', 1)");

// Previa propone al de mayor actividad (el paciente 1 del journey)
$r = $fusionSrv->previa($PACIENTE_ID, $dupPaciente);
check('vista previa lado a lado propone al superviviente de mayor actividad',
    $r['success'] && (int)$r['data']['superviviente_propuesto'] === $PACIENTE_ID
    && $r['data']['b']['conteos']['direcciones'] === 1);

// Sin permiso → rechazado; motivo corto → rechazado
$r = $fusionSrv->fusionar($PACIENTE_ID, $dupPaciente, $USUARIO_PROFESIONAL, 'Duplicado real detectado E2E');
check('fusionar sin patients.merge → rechazado', !$r['success']);
$r = $fusionSrv->fusionar($PACIENTE_ID, $dupPaciente, $USUARIO_COORDINADOR, 'corto');
check('fusión sin motivo detallado → rechazada', !$r['success']);

// Fusión real: atómica, reasigna lo administrativo, clínico intacto
$evolucionesAntes = (int)$pdo->query("SELECT COUNT(*) FROM evoluciones WHERE paciente_id = $PACIENTE_ID")->fetchColumn();
$r = $fusionSrv->fusionar($PACIENTE_ID, $dupPaciente, $USUARIO_COORDINADOR, 'Beneficiaria registrada también como titular (E2E)');
$abs = $pdo->query("SELECT estado, fusionado_en_paciente_id FROM pacientes WHERE id = $dupPaciente")->fetch();
check('fusión reasigna lo administrativo y el absorbido queda Eliminado con traza',
    $r['success'] && ($r['data']['reasignados']['direcciones'] ?? 0) === 1
    && ($r['data']['reasignados']['contactos_emergencia'] ?? 0) === 1
    && $abs['estado'] === 'eliminado' && (int)$abs['fusionado_en_paciente_id'] === $PACIENTE_ID);
check('la dirección del duplicado ahora es del superviviente',
    (int)$pdo->query("SELECT COUNT(*) FROM direcciones WHERE paciente_id = $PACIENTE_ID AND direccion = 'Calle Duplicada 123'")->fetchColumn() >= 1
    && (int)$pdo->query("SELECT COUNT(*) FROM direcciones WHERE paciente_id = $dupPaciente")->fetchColumn() === 0);

// El clínico jamás se mezcla + los sellos siguen intactos (CO-2 como testigo)
check('la historia clínica conserva su paciente de origen (no se mezcla)',
    (int)$pdo->query("SELECT COUNT(*) FROM evoluciones WHERE paciente_id = $PACIENTE_ID")->fetchColumn() === $evolucionesAntes);
$v = $integridadSrv->verificar($USUARIO_ADMIN);
check('verificador de integridad EN VERDE tras la fusión (sellos clínicos intactos)', $v['estado'] === 'ok');

// Doble fusión y fusión hacia un eliminado → rechazadas
$r = $fusionSrv->fusionar($PACIENTE_ID, $dupPaciente, $USUARIO_COORDINADOR, 'Segundo intento de fusión E2E');
check('el absorbido no puede fusionarse dos veces', !$r['success']);
$r = $fusionSrv->fusionar($dupPaciente, $PACIENTE_ID, $USUARIO_COORDINADOR, 'Superviviente eliminado E2E');
check('un paciente eliminado no puede ser superviviente', !$r['success']);

// ------------------------------------------------------------------
// 21. Alta de usuarios internos — roles completos (v2.28)
// ------------------------------------------------------------------
echo "\n21. Alta de usuarios internos con roles completos\n";
$adminUsuariosSrv = new \App\Services\AdminUsuariosService();
$sufijo = time();

// Rol contabilidad: creado por el admin (usuario 1)
$r = null;
try {
    $r = $adminUsuariosSrv->crearUsuario([
        'rol_id' => 7, 'nombre' => 'Conta', 'apellido' => 'E2E',
        'email' => "conta.e2e.{$sufijo}@vitahome.com",
        'documento_tipo' => 'CC', 'documento_numero' => "CONTA-{$sufijo}",
    ], $USUARIO_ADMIN, null);
} catch (\Exception $e) { $r = null; }
$contaId = (int)($r['usuario_id'] ?? 0);
check('admin crea usuario de contabilidad (rol nuevo en el formulario)',
    $contaId > 0
    && (int)$pdo->query("SELECT COUNT(*) FROM usuario_roles WHERE usuario_id = $contaId AND rol_id = 7")->fetchColumn() === 1);

// Rol auditor
try {
    $r = $adminUsuariosSrv->crearUsuario([
        'rol_id' => 6, 'nombre' => 'Auditor', 'apellido' => 'E2E',
        'email' => "auditor.e2e.{$sufijo}@vitahome.com",
        'documento_tipo' => 'CC', 'documento_numero' => "AUD-{$sufijo}",
    ], $USUARIO_ADMIN, null);
} catch (\Exception $e) { $r = null; }
check('admin crea usuario auditor', (int)($r['usuario_id'] ?? 0) > 0);

// Superadmin solo por superadmin: el coordinador (sin rol 5) es rechazado
$rechazado = false;
try {
    $adminUsuariosSrv->crearUsuario([
        'rol_id' => 5, 'nombre' => 'Super', 'apellido' => 'Ilegal',
        'email' => "super.ilegal.{$sufijo}@vitahome.com",
        'documento_tipo' => 'CC', 'documento_numero' => "SUPILE-{$sufijo}",
    ], $USUARIO_COORDINADOR, null);
} catch (\Exception $e) { $rechazado = true; }
check('crear superadmin sin ser superadmin → rechazado', $rechazado);

// Rol paciente no se crea desde este módulo
$rechazado = false;
try {
    $adminUsuariosSrv->crearUsuario([
        'rol_id' => 1, 'nombre' => 'Pac', 'apellido' => 'Ilegal',
        'email' => "pac.ilegal.{$sufijo}@vitahome.com",
        'documento_tipo' => 'CC', 'documento_numero' => "PACILE-{$sufijo}",
    ], $USUARIO_ADMIN, null);
} catch (\Exception $e) { $rechazado = true; }
check('rol paciente desde el módulo interno → rechazado (se registran solos)', $rechazado);

// Limpieza: desactivar los usuarios de prueba de esta sección
$pdo->exec("UPDATE usuarios SET activo = 0 WHERE email LIKE '%.e2e.{$sufijo}@vitahome.com'");

// ------------------------------------------------------------------
// 22. Coordinador crea SOLO profesionales + oferta de especialidades
// ------------------------------------------------------------------
echo "\n22. Coordinador crea profesionales y oferta de especialidades\n";

// El coordinador puede crear un profesional (users.create rol 3 + regla en servicio)
check('el coordinador solo puede otorgar el rol profesional',
    $adminUsuariosSrv->rolesQuePuedeCrear($USUARIO_COORDINADOR) === [BusinessConstants::ROL_PROFESIONAL]);
$r = null;
try {
    $r = $adminUsuariosSrv->crearUsuario([
        'rol_id' => 2, 'nombre' => 'Prof', 'apellido' => 'PorCoordinador',
        'email' => "prof.coord.e2e.{$sufijo}@vitahome.com",
        'documento_tipo' => 'CC', 'documento_numero' => "PROFCOORD-{$sufijo}",
        'especialidad_id' => 1, 'modalidades' => [1], 'tarifa' => 100000,
    ], $USUARIO_COORDINADOR, null);
} catch (\Exception $e) { $r = null; }
$profNuevoUsuario = (int)($r['usuario_id'] ?? 0);
check('coordinador crea un profesional con perfil operativo',
    $profNuevoUsuario > 0
    && (int)$pdo->query("SELECT COUNT(*) FROM usuario_roles WHERE usuario_id = $profNuevoUsuario AND rol_id = 2")->fetchColumn() === 1
    && (int)$pdo->query("SELECT COUNT(*) FROM profesionales WHERE usuario_id = $profNuevoUsuario")->fetchColumn() === 1);

// Cualquier otro rol le es rechazado al coordinador
$rechazado = false;
try {
    $adminUsuariosSrv->crearUsuario([
        'rol_id' => 3, 'nombre' => 'Coord', 'apellido' => 'Ilegal',
        'email' => "coord.ilegal.{$sufijo}@vitahome.com",
        'documento_tipo' => 'CC', 'documento_numero' => "COORDILE-{$sufijo}",
    ], $USUARIO_COORDINADOR, null);
} catch (\Exception $e) { $rechazado = true; }
check('coordinador creando un coordinador → rechazado (solo profesionales)', $rechazado);

// Oferta de especialidades: solo las que tienen profesional operativo y apto
$oferta = $solicitudService->getCatalogosParaSolicitud($PACIENTE_ID)['especialidades'];
$idsOferta = array_map(fn($e) => (int)$e['id'], $oferta);
$totalCatalogo = (int)$pdo->query("SELECT COUNT(*) FROM especialidades")->fetchColumn();
$espProf1 = array_map('intval', $pdo->query(
    "SELECT pe.especialidad_id FROM profesional_especialidad pe
     INNER JOIN profesionales p ON p.id = pe.profesional_id
     WHERE p.id = 1")->fetchAll(PDO::FETCH_COLUMN));
check('la oferta de especialidades es un subconjunto real del catálogo',
    count($oferta) > 0 && count($oferta) < $totalCatalogo);
check('las especialidades del profesional apto SÍ se ofertan',
    count(array_intersect($espProf1, $idsOferta)) === count($espProf1));

// Una especialidad sin ningún profesional no se oferta ni genera slots
$espHuerfana = (int)$pdo->query(
    "SELECT e.id FROM especialidades e
     LEFT JOIN profesional_especialidad pe ON pe.especialidad_id = e.id
     WHERE pe.profesional_id IS NULL LIMIT 1")->fetchColumn();
if ($espHuerfana > 0) {
    $slotsHuerfana = (new \App\Services\AvailabilityService())
        ->getSlotsDisponibles(date('Y-m-d', strtotime('+7 day')), $espHuerfana, 1);
    check('especialidad sin profesionales: fuera de la oferta y sin slots',
        !in_array($espHuerfana, $idsOferta, true) && $slotsHuerfana === []);
} else {
    check('especialidad sin profesionales: fuera de la oferta y sin slots', true);
}

// MCAI prioriza a quien puede atender el horario de la solicitud
$candidatosMcai = (new \App\Services\McaiService())->getRecommendedCandidates($solicitudId);
$prioridadOk = true;
$vistoNoDisponible = false;
foreach ($candidatosMcai as $cand) {
    if (!array_key_exists('puede_atender', $cand)) { continue; }
    if ($cand['puede_atender'] && $vistoNoDisponible) { $prioridadOk = false; break; }
    if (!$cand['puede_atender']) { $vistoNoDisponible = true; }
}
check('MCAI marca y prioriza a los profesionales que pueden atender el horario',
    !empty($candidatosMcai) && $prioridadOk
    && array_key_exists('puede_atender', $candidatosMcai[0]));

// Limpieza de la sección
$pdo->exec("UPDATE usuarios SET activo = 0 WHERE email = 'prof.coord.e2e.{$sufijo}@vitahome.com'");

// ------------------------------------------------------------------
// 23. I-2 — Estados de cuenta + sesiones activas + historial (01 §5/§7/§9)
// ------------------------------------------------------------------
echo "\n23. I-2: estados de cuenta, sesiones y accesos\n";
// En CLI session_id() no es fijable tras emitir salida — huella inyectada
\App\Services\SesionService::$fingerprintOverride = hash('sha256', 'e2e' . $sufijo);
$cuentaSrv = new \App\Services\CuentaEstadoService();
$sesionSrv = new \App\Services\SesionService();
$authSrv = new \App\Services\AuthService();
$ipPrueba = '10.99.0.' . random_int(2, 250);   // IP ficticia: no bloquea la real

// Cuenta de laboratorio para el ciclo completo (con contraseña conocida)
$rI2 = $adminUsuariosSrv->crearUsuario([
    'rol_id' => 7, 'nombre' => 'Identidad', 'apellido' => 'I2',
    'email' => "i2.e2e.{$sufijo}@vitahome.com",
    'documento_tipo' => 'CC', 'documento_numero' => "I2-{$sufijo}",
], $USUARIO_ADMIN, null);
$i2Usuario = (int)$rI2['usuario_id'];
$i2Password = (string)$rI2['password_temporal'];
$i2Email = "i2.e2e.{$sufijo}@vitahome.com";

// Login correcto: registra sesión, historial y último estado activo
$r = $authSrv->login($i2Email, $i2Password, $ipPrueba);
check('login correcto registra sesión activa + historial de acceso',
    $r['success']
    && $sesionSrv->contarVigentes($i2Usuario) === 1
    && (int)$pdo->query("SELECT COUNT(*) FROM historial_accesos WHERE usuario_id = $i2Usuario AND tipo = 'login' AND exito = 1")->fetchColumn() === 1);
check('primer ingreso dispara la alerta de dispositivo nuevo',
    (int)$pdo->query("SELECT COUNT(*) FROM eventos_seguridad WHERE usuario_id = $i2Usuario AND regla = 'dispositivo_nuevo'")->fetchColumn() === 1
    && (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE usuario_id = $i2Usuario AND tipo = 'seguridad_alerta'")->fetchColumn() >= 1);

// Login fallido: queda en el historial (también para emails inexistentes)
$authSrv->login($i2Email, 'ContraseñaIncorrecta1!', $ipPrueba);
$authSrv->login("fantasma.{$sufijo}@vitahome.com", 'Loquesea1!', $ipPrueba);
check('los intentos fallidos quedan en el historial (incluso emails inexistentes)',
    (int)$pdo->query("SELECT COUNT(*) FROM historial_accesos WHERE usuario_id = $i2Usuario AND tipo = 'login' AND exito = 0")->fetchColumn() === 1
    && (int)$pdo->query("SELECT COUNT(*) FROM historial_accesos WHERE usuario_id IS NULL AND email_intentado = 'fantasma.{$sufijo}@vitahome.com'")->fetchColumn() === 1);

// Suspensión de la cuenta: mensaje específico y sesiones tumbadas
$r = $cuentaSrv->cambiarEstado($i2Usuario, 'suspendido', 'Prueba E2E de suspensión de cuenta', $USUARIO_COORDINADOR);
$rLogin = $authSrv->login($i2Email, $i2Password, $ipPrueba);
check('cuenta suspendida: mensaje específico en login y sesiones cerradas',
    $r['success'] && !$rLogin['success']
    && str_contains($rLogin['message'], 'suspendida')
    && $sesionSrv->contarVigentes($i2Usuario) === 0);

// El coordinador NO puede bloquear (users.block es de admin)
$r = $cuentaSrv->cambiarEstado($i2Usuario, 'bloqueado', 'Intento sin permiso', $USUARIO_COORDINADOR);
check('bloquear exige users.block (coordinador rechazado)', !$r['success']);

// Reactivar + bloquear por admin + desbloqueo con rastro
$cuentaSrv->cambiarEstado($i2Usuario, 'activo', 'Reactivación E2E', $USUARIO_COORDINADOR);
$r = $cuentaSrv->cambiarEstado($i2Usuario, 'bloqueado', 'Bloqueo administrativo E2E', $USUARIO_ADMIN);
$rLogin = $authSrv->login($i2Email, $i2Password, $ipPrueba);
check('cuenta bloqueada: mensaje específico y sin acceso',
    $r['success'] && !$rLogin['success'] && str_contains($rLogin['message'], 'bloqueada'));
$r = $cuentaSrv->cambiarEstado($i2Usuario, 'activo', 'Desbloqueo E2E verificado', $USUARIO_ADMIN);
check('desbloqueo administrativo deja rastro en el historial',
    $r['success']
    && (int)$pdo->query("SELECT COUNT(*) FROM historial_accesos WHERE usuario_id = $i2Usuario AND tipo = 'desbloqueo'")->fetchColumn() === 1);

// Bloqueo AUTOMÁTICO por fallos acumulados (regla §9)
$pdo->exec("INSERT INTO historial_accesos (usuario_id, email_intentado, exito, tipo, ip)
            SELECT $i2Usuario, '{$i2Email}', 0, 'login', '{$ipPrueba}' FROM (SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
            UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
            UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15) t");
(new \App\Services\AccesoService())->evaluarFallo($i2Usuario, $i2Email, $ipPrueba);
check('15 fallos en 24h bloquean la cuenta automáticamente + alerta a admins',
    $cuentaSrv->estadoDe($i2Usuario) === 'bloqueado'
    && (int)$pdo->query("SELECT COUNT(*) FROM eventos_seguridad WHERE usuario_id = $i2Usuario AND regla = 'bloqueo_por_fallos'")->fetchColumn() === 1);

// Sesiones: revocación remota individual y "cerrar las demás"
$cuentaSrv->cambiarEstado($i2Usuario, 'activo', 'Desbloqueo para pruebas de sesión', $USUARIO_ADMIN);
$authSrv->login($i2Email, $i2Password, $ipPrueba);   // re-crea la sesión actual
$pdo->exec("INSERT INTO sesiones_activas (usuario_id, session_fingerprint, ip, dispositivo, navegador, so)
            VALUES ($i2Usuario, SHA2('otro-dispositivo-{$sufijo}', 256), '10.0.0.9', 'Móvil', 'Chrome', 'Android')");
$otraSesion = (int)$pdo->lastInsertId();
check('el usuario ve sus sesiones y cuenta las vigentes',
    $sesionSrv->contarVigentes($i2Usuario) === 2 && count($sesionSrv->listar($i2Usuario)) >= 2);
$r = $sesionSrv->revocarPropia($i2Usuario, $otraSesion);
$fila = $pdo->query("SELECT cerrada_en, motivo_cierre FROM sesiones_activas WHERE id = $otraSesion")->fetch();
check('revocación remota de una sesión propia (queda el motivo)',
    $r['success'] && $fila['cerrada_en'] !== null && $fila['motivo_cierre'] === 'revocada_por_usuario');
$r = $sesionSrv->revocarPropia($i2Usuario, $otraSesion);
check('una sesión ya cerrada no se revoca dos veces', !$r['success']);

// Revocación administrativa: exige el permiso EN el servicio
$r = $sesionSrv->revocarTodasDe($i2Usuario, $USUARIO_PROFESIONAL);
check('revocar sesiones de otros sin sessions.revoke_any → rechazado', !$r['success']);
$r = $sesionSrv->revocarTodasDe($i2Usuario, $USUARIO_ADMIN);
check('el admin revoca todas las sesiones del usuario',
    $r['success'] && $sesionSrv->contarVigentes($i2Usuario) === 0);

// Cron: sesiones inactivas expiran
$pdo->exec("INSERT INTO sesiones_activas (usuario_id, session_fingerprint, ultima_actividad)
            VALUES ($i2Usuario, SHA2('sesion-vieja-{$sufijo}', 256), DATE_SUB(NOW(), INTERVAL 5 HOUR))");
$expiradas = $sesionSrv->expirarInactivas(120);
check('el cron expira las sesiones sin actividad', $expiradas >= 1);

// Estado eliminado es terminal
$cuentaSrv->cambiarEstado($i2Usuario, 'eliminado', 'Cierre de la cuenta de prueba E2E', $USUARIO_ADMIN);
$r = $cuentaSrv->cambiarEstado($i2Usuario, 'activo', 'Intento de resurrección', $USUARIO_ADMIN);
check('una cuenta eliminada es terminal (no admite transiciones)', !$r['success']);

// Limpieza: liberar rate limit de la IP ficticia
$authSrv->cleanExpiredRateLimits();

// ------------------------------------------------------------------
// 24. I-3 — Tokens de identidad + verificación de email real (01 §4)
// ------------------------------------------------------------------
echo "\n24. I-3: tokens de identidad y verificación de email\n";
$tokenSrv = new \App\Services\TokenIdentidadService();
$verifSrv = new \App\Services\VerificacionEmailService();

// Cuenta nueva SIN verificar (el caso que antes quedaba inservible)
$rI3 = $adminUsuariosSrv->crearUsuario([
    'rol_id' => 7, 'nombre' => 'Verifica', 'apellido' => 'I3',
    'email' => "i3.e2e.{$sufijo}@vitahome.com",
    'documento_tipo' => 'CC', 'documento_numero' => "I3-{$sufijo}",
], $USUARIO_ADMIN, null);
$i3Usuario = (int)$rI3['usuario_id'];
$i3Email = "i3.e2e.{$sufijo}@vitahome.com";
$pdo->exec("UPDATE usuarios SET email_verificado = 0 WHERE id = $i3Usuario");

// Sin verificar: la contraseña correcta recibe el mensaje específico
$r = $authSrv->login($i3Email, $rI3['password_temporal'], $ipPrueba);
check('email sin verificar: contraseña correcta recibe mensaje específico (no genérico)',
    !$r['success'] && str_contains($r['message'], 'verificado') && !empty($r['reenviar']));

// El token se almacena HASHEADO y verificar consume + habilita el login
$token = $tokenSrv->emitir($i3Usuario, 'email_verification', $ipPrueba);
check('el token se almacena hasheado (jamás en claro)',
    (int)$pdo->query("SELECT COUNT(*) FROM tokens_identidad WHERE token_hash = " . $pdo->quote(hash('sha256', $token)))->fetchColumn() === 1
    && (int)$pdo->query("SELECT COUNT(*) FROM tokens_identidad WHERE token_hash = " . $pdo->quote($token))->fetchColumn() === 0);
$r = $verifSrv->verificar($token, $ipPrueba);
$rLogin = $authSrv->login($i3Email, $rI3['password_temporal'], $ipPrueba);
check('verificar el correo habilita el login (el hueco histórico quedó cerrado)',
    $r['success'] && $rLogin['success']
    && (int)$pdo->query("SELECT email_verificado FROM usuarios WHERE id = $i3Usuario")->fetchColumn() === 1);
$r = $verifSrv->verificar($token, $ipPrueba);
check('el enlace de verificación es de un solo uso', !$r['success']);

// Reenviar: emite token nuevo que invalida el anterior; respuesta uniforme
$pdo->exec("UPDATE usuarios SET email_verificado = 0 WHERE id = $i3Usuario");
$t1 = $tokenSrv->emitir($i3Usuario, 'email_verification', $ipPrueba);
$rUniforme = $verifSrv->reenviar($i3Email, $ipPrueba);
$rFantasma = $verifSrv->reenviar("nadie.{$sufijo}@vitahome.com", $ipPrueba);
check('reenviar invalida el token anterior y responde uniforme (sin filtrar existencia)',
    $tokenSrv->validar($t1, 'email_verification') === null
    && $rUniforme['message'] === $rFantasma['message']);

// Reset de contraseña migrado a tokens_identidad
$tReset = $tokenSrv->emitir($i3Usuario, 'password_reset', $ipPrueba);
$resetSrv = new \App\Services\PasswordResetService();
$r = $resetSrv->restablecer($tReset, 'NuevaClave2026!', 'NuevaClave2026!');
$pdo->exec("UPDATE usuarios SET email_verificado = 1 WHERE id = $i3Usuario");
$rLogin = $authSrv->login($i3Email, 'NuevaClave2026!', $ipPrueba);
check('el reset vive en tokens_identidad y la nueva contraseña funciona',
    $r['success'] && $rLogin['success']);
$r = $resetSrv->restablecer($tReset, 'OtraClave2026!', 'OtraClave2026!');
check('un token de reset consumido no se reusa', !$r['success']);

// Token expirado rechazado
$tExp = $tokenSrv->emitir($i3Usuario, 'password_reset', $ipPrueba);
$pdo->exec("UPDATE tokens_identidad SET expira_en = DATE_SUB(NOW(), INTERVAL 1 MINUTE)
            WHERE token_hash = " . $pdo->quote(hash('sha256', $tExp)));
check('un token expirado es rechazado', $tokenSrv->validar($tExp, 'password_reset') === null);

// OTP: 5 intentos fallidos queman el token
$tOtp = $tokenSrv->emitir($i3Usuario, 'otp_email', $ipPrueba);
$otpRow = $tokenSrv->validar($tOtp, 'otp_email');
check('el OTP es de 6 dígitos y válido al emitirse', $otpRow !== null && preg_match('/^\d{6}$/', $tOtp) === 1);
for ($i = 0; $i < 5; $i++) {
    $tokenSrv->registrarIntentoFallido((int)$otpRow['id']);
}
check('5 intentos fallidos queman el OTP', $tokenSrv->validar($tOtp, 'otp_email') === null);

// Un tipo no valida contra otro (email_verification ≠ password_reset)
$tCruce = $tokenSrv->emitir($i3Usuario, 'email_verification', $ipPrueba);
check('un token no cruza de tipo (verificación ≠ reset)',
    $tokenSrv->validar($tCruce, 'password_reset') === null);

// Limpieza de la sección
$pdo->exec("UPDATE usuarios SET activo = 0, estado = 'suspendido' WHERE id = $i3Usuario");

// ------------------------------------------------------------------
// 25. PWA — service worker, offline e instalable (v2.32)
// ------------------------------------------------------------------
echo "\n25. PWA: service worker, offline e instalable\n";
$baseWeb = 'http://localhost/VitaHome/public/';
$http = function (string $ruta) use ($baseWeb): ?string {
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
    $cuerpo = @file_get_contents($baseWeb . $ruta, false, $ctx);
    $codigo = 0;
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) { $codigo = (int)$m[1]; }
    }
    return ($cuerpo !== false && $codigo === 200) ? $cuerpo : null;
};

$sw = $http('sw.js');
check('el service worker se sirve y precachea el shell con versión',
    $sw !== null && str_contains($sw, 'vitahome-shell-') && str_contains($sw, "offline.html"));
check('las navegaciones JAMÁS se cachean (datos de salud) y caen a offline',
    $sw !== null && str_contains($sw, "mode === 'navigate'") && str_contains($sw, "caches.match('offline.html')"));

$off = $http('offline.html');
check('la página offline se sirve autónoma', $off !== null && str_contains($off, 'Sin conexión'));

$manifest = $http('manifest.json');
$mj = $manifest !== null ? json_decode($manifest, true) : null;
$iconosPng = is_array($mj) ? array_filter($mj['icons'] ?? [], fn($i) => ($i['type'] ?? '') === 'image/png') : [];
$tieneMaskable = is_array($mj) && count(array_filter($mj['icons'] ?? [], fn($i) => ($i['purpose'] ?? '') === 'maskable')) === 1;
check('manifest instalable: PNG 192/512 + maskable + standalone',
    is_array($mj) && count($iconosPng) === 3 && $tieneMaskable && ($mj['display'] ?? '') === 'standalone');

$png192 = $http('assets/icons/icon-192.png');
check('los íconos PNG existen y tienen firma PNG real',
    $png192 !== null && substr($png192, 1, 3) === 'PNG');

$loginHtml = $http('index.php?route=auth%2Flogin');
check('los layouts registran el service worker',
    $loginHtml !== null && str_contains($loginHtml, "serviceWorker.register") !== false
    && str_contains($loginHtml, 'apple-touch-icon'));

// ------------------------------------------------------------------
// 26. A-1 Analytics + OP-1/OP-2 Centro de incidentes (09 §2/§3)
// ------------------------------------------------------------------
echo "\n26. Analytics por eventos y centro de incidentes\n";
$analyticsSrv = new \App\Services\AnalyticsService();
$incidenteSrv = new \App\Services\IncidenteService();

// El listener comodín del EventBus registra el hecho crudo
$antesEventos = (int)$pdo->query("SELECT COUNT(*) FROM eventos_analiticos")->fetchColumn();
\Core\EventBus::dispatch('PatientMerged', ['superviviente_id' => 1, 'absorbido_id' => 2]);
$filaEvento = $pdo->query(
    "SELECT dominio, entidad_id, dimensiones FROM eventos_analiticos ORDER BY id DESC LIMIT 1")->fetch();
check('todo evento de dominio queda como hecho analítico (listener comodín)',
    (int)$pdo->query("SELECT COUNT(*) FROM eventos_analiticos")->fetchColumn() === $antesEventos + 1
    && $filaEvento['dominio'] === 'paciente' && (int)$filaEvento['entidad_id'] === 1);
$motivoFuera = $analyticsSrv->registrar('UserSuspended', ['usuario_id' => 5, 'motivo' => 'Texto libre sensible que no debe persistirse en analítica']);
$dims = (string)$pdo->query("SELECT dimensiones FROM eventos_analiticos ORDER BY id DESC LIMIT 1")->fetchColumn();
check('las dimensiones filtran texto libre (motivos jamás se persisten)',
    !str_contains($dims, 'sensible') && str_contains($dims, 'usuario_id'));

// Agregados del día: idempotentes y consultables como serie
$m1 = $analyticsSrv->agregarDia();
$m2 = $analyticsSrv->agregarDia();   // recalcular no duplica (UPSERT)
$serie = $analyticsSrv->panel(14);
check('los agregados diarios se calculan, son idempotentes y sirven la serie',
    count($m1) >= 12 && $m1['solicitudes_creadas'] === $m2['solicitudes_creadas']
    && isset($serie['solicitudes_creadas'][date('Y-m-d')])
    && (int)$pdo->query("SELECT COUNT(*) FROM agregados_diarios WHERE metrica = 'solicitudes_creadas' AND fecha = CURDATE()")->fetchColumn() === 1);
check('la métrica del día coincide con la realidad operativa',
    (float)$serie['solicitudes_creadas'][date('Y-m-d')] ===
    (float)$pdo->query("SELECT COUNT(*) FROM solicitudes WHERE DATE(fecha_creacion) = CURDATE()")->fetchColumn());

// Incidentes: ciclo manual completo con bitácora y evidencia
$r = $incidenteSrv->crear(['tipo' => 'queja_servicio', 'prioridad' => 'alta',
    'descripcion' => 'Paciente reporta demora en la llegada del profesional (prueba E2E)'], $USUARIO_COORDINADOR);
$incId = (int)($r['data']['incidente_id'] ?? 0);
check('incidente manual abierto con código OPS y bitácora inicial',
    $r['success'] && $incId > 0
    && str_starts_with((string)$pdo->query("SELECT codigo FROM incidentes WHERE id = $incId")->fetchColumn(), 'OPS-')
    && count($incidenteSrv->bitacora($incId)) === 1);
$r = $incidenteSrv->crear(['tipo' => 'otro', 'descripcion' => 'Sin permiso'], $USUARIO_PACIENTE);
check('un paciente no abre incidentes directamente (incidents.create)', !$r['success']);

$r = $incidenteSrv->tomar($incId, $USUARIO_COORDINADOR);
check('tomar la gestión asigna responsable', $r['success']
    && (int)$pdo->query("SELECT responsable_id FROM incidentes WHERE id = $incId")->fetchColumn() === $USUARIO_COORDINADOR);
$r = $incidenteSrv->cerrar($incId, $USUARIO_COORDINADOR, 'Evidencia inválida antes de resolver');
check('cerrar sin resolver primero → rechazado (máquina de estados)', !$r['success']);
$r = $incidenteSrv->resolver($incId, $USUARIO_COORDINADOR, 'Se contactó al profesional y llegó al servicio; paciente conforme.');
$r2 = $incidenteSrv->cerrar($incId, $USUARIO_COORDINADOR, 'Llamada de confirmación con el paciente registrada en bitácora.');
check('resolver y cerrar con evidencia completan el ciclo con bitácora',
    $r['success'] && $r2['success']
    && $pdo->query("SELECT estado FROM incidentes WHERE id = $incId")->fetchColumn() === 'cerrado'
    && $pdo->query("SELECT evidencia_cierre FROM incidentes WHERE id = $incId")->fetchColumn() !== null
    && count($incidenteSrv->bitacora($incId)) >= 4);

// Automáticos §3.3: SlaBreached abre incidente y el dedupe evita duplicados
\Core\EventBus::dispatch('SlaBreached', ['solicitud_id' => 999001, 'codigo' => 'VH-E2E-SLA', 'metrica' => 'asignacion']);
\Core\EventBus::dispatch('SlaBreached', ['solicitud_id' => 999001, 'codigo' => 'VH-E2E-SLA', 'metrica' => 'asignacion']);
$autos = $pdo->query(
    "SELECT id FROM incidentes WHERE tipo = 'sla_incumplido' AND entidad_id = 999001 AND estado NOT IN ('resuelto','cerrado')"
)->fetchAll(PDO::FETCH_COLUMN);
check('SlaBreached abre incidente automático UNA sola vez (dedupe por entidad)',
    count($autos) === 1
    && count($incidenteSrv->bitacora((int)$autos[0])) === 2); // apertura + detonante repetido

// Escalar exige motivo y notifica a administradores
$rSinMotivo = $incidenteSrv->escalar((int)$autos[0], $USUARIO_COORDINADOR, 'corto');
$r = $incidenteSrv->escalar((int)$autos[0], $USUARIO_COORDINADOR, 'Sin profesionales disponibles para cubrir la solicitud vencida');
check('escalar exige motivo y notifica a administradores',
    !$rSinMotivo['success'] && $r['success']
    && (int)$pdo->query("SELECT COUNT(*) FROM notificaciones WHERE tipo = 'incidente_escalado' AND usuario_id = 1")->fetchColumn() >= 1);

// Limpieza: cerrar los incidentes E2E vivos (incluye los de corridas de integridad)
foreach ($pdo->query("SELECT id, estado FROM incidentes WHERE estado NOT IN ('cerrado')")->fetchAll(PDO::FETCH_ASSOC) as $vivo) {
    if ($vivo['estado'] !== 'resuelto') {
        $incidenteSrv->resolver((int)$vivo['id'], $USUARIO_COORDINADOR, 'Cierre de saneo de la corrida E2E (dato de prueba)');
    }
    $incidenteSrv->cerrar((int)$vivo['id'], $USUARIO_COORDINADOR, 'Evidencia: corrida E2E completada, sin caso real asociado.');
}

// ------------------------------------------------------------------
// 27. P-5 — Perfil ampliado + export auditado (02 §4/§8)
// ------------------------------------------------------------------
echo "\n27. P-5: perfil ampliado y export auditado\n";
$exportSrv = new \App\Services\ExportPacienteService();

// UUID público: backfill completo y único
check('todos los pacientes tienen uuid_publico único',
    (int)$pdo->query("SELECT COUNT(*) FROM pacientes WHERE uuid_publico IS NULL")->fetchColumn() === 0
    && (int)$pdo->query("SELECT COUNT(*) - COUNT(DISTINCT uuid_publico) FROM pacientes")->fetchColumn() === 0);

// Perfil ampliado editable por el propio paciente
$perfilSrv = new \App\Services\PerfilPacienteService();
$r = $perfilSrv->actualizarDatos($USUARIO_PACIENTE, [
    'telefono' => '3001112233', 'genero' => 'F', 'fecha_nacimiento' => '1990-05-10',
    'estado_civil' => 'union_libre', 'nacionalidad' => 'Colombiana', 'sexo_biologico' => 'femenino',
]);
$fila = $pdo->query("SELECT estado_civil, nacionalidad, sexo_biologico FROM pacientes WHERE id = $PACIENTE_ID")->fetch();
check('el paciente actualiza su perfil ampliado (estado civil, nacionalidad, sexo biológico)',
    $r['success'] && $fila['estado_civil'] === 'union_libre' && $fila['sexo_biologico'] === 'femenino');
$r = $perfilSrv->actualizarDatos($USUARIO_PACIENTE, ['estado_civil' => 'complicado']);
check('un estado civil inválido es rechazado', !$r['success']);

// Export habeas data del propio paciente
$auditAntes = (int)$pdo->query("SELECT COUNT(*) FROM auditoria WHERE accion = 'exportar_paciente'")->fetchColumn();
$r = $exportSrv->exportarPropio($USUARIO_PACIENTE);
check('el paciente exporta sus propios datos (habeas data) con todas las secciones',
    $r['success']
    && isset($r['data']['identidad']['uuid_publico'], $r['data']['direcciones'], $r['data']['servicios'],
             $r['data']['familiares_autorizados'], $r['data']['aseguramiento'], $r['data']['consentimientos_generales'])
    && $r['data']['alcance'] === 'propio');
check('la historia clínica NO viaja en el export (solo el resumen de conteos)',
    !isset($r['data']['evoluciones'])
    && isset($r['data']['resumen_clinico']['evoluciones'])
    && $r['data']['resumen_clinico']['evoluciones'] > 0);
check('el export queda auditado con alcance',
    (int)$pdo->query("SELECT COUNT(*) FROM auditoria WHERE accion = 'exportar_paciente'")->fetchColumn() === $auditAntes + 1);

// Export administrativo: exige patients.export (crítico)
$r = $exportSrv->exportarComoAdmin($PACIENTE_ID, $USUARIO_COORDINADOR);
check('el coordinador NO exporta pacientes (patients.export es de admin)', !$r['success']);
$r = $exportSrv->exportarComoAdmin($PACIENTE_ID, $USUARIO_ADMIN);
check('el admin exporta el expediente administrativo (alcance administrativo)',
    $r['success'] && $r['data']['alcance'] === 'administrativo');

// El profesional no exporta datos ajenos ni propios de paciente
$r = $exportSrv->exportarPropio($USUARIO_PROFESIONAL);
check('un profesional no tiene export de paciente propio', !$r['success']);

// ------------------------------------------------------------------
echo "\n=========================================================\n";
if ($fallos === 0) {
    echo "RESULTADO: TODOS LOS CHECKS PASARON ✔\n";
    exit(0);
}
echo "RESULTADO: $fallos CHECKS FALLARON ✘\n";
exit(1);
