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
// Buscar el próximo martes SIN solicitudes activas en la franja elegida.
$fecha = new DateTime('next tuesday');
$fechaStr = $fecha->format('Y-m-d');

// Franja aleatoria dentro de la rutina para evitar conflictos con corridas previas
$horaBase = 8 + (int)(random_int(0, 9));
$horaInicio = sprintf('%02d:00:00', $horaBase);
$horaFin    = sprintf('%02d:00:00', $horaBase + 1);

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
echo "\n5. Profesional guarda historia clínica\n";
$r = $profesionalService->guardarBorradorHistoriaClinica($atencionId, $USUARIO_PROFESIONAL, [
    'anamnesis'      => 'Paciente refiere malestar general (E2E).',
    'signos_vitales' => 'TA 120/80, FC 72',
    'examen_fisico'  => 'Sin hallazgos relevantes',
    'diagnostico'    => 'Diagnóstico de prueba E2E',
    'tratamiento'    => 'Tratamiento de prueba E2E',
    'observaciones'  => 'Observaciones E2E'
]);
check('guardarBorradorHistoriaClinica success', $r['success'], $r['message'] ?? '');

// ------------------------------------------------------------------
// 6. Cierre clínico -> eventos BIFM / CQTP / ACE
// ------------------------------------------------------------------
echo "\n6. Profesional cierra la historia clínica (ClinicalClosed)\n";
$r = $profesionalService->finalizarAtencion($atencionId, $USUARIO_PROFESIONAL);
check('finalizarAtencion success', $r['success'], json_encode($r['errors'] ?? $r['message']));
if (!$r['success']) { exit(1); }

$at = $pdo->query("SELECT estado_id FROM atenciones WHERE id = $atencionId")->fetch();
check('atención -> 14 (Completada)', (int)$at['estado_id'] === 14);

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

// ------------------------------------------------------------------
echo "\n=========================================================\n";
if ($fallos === 0) {
    echo "RESULTADO: TODOS LOS CHECKS PASARON ✔\n";
    exit(0);
}
echo "RESULTADO: $fallos CHECKS FALLARON ✘\n";
exit(1);
