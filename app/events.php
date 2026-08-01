<?php
/**
 * Registro de Eventos del Sistema (MVP)
 *
 * Enlaza los eventos de dominio con sus respectivos listeners.
 */

use Core\EventBus;
use App\Services\LiquidationService;
use App\Services\CalidadService;
use App\Services\AdministrativeClosureService;
use App\Models\Atencion;
use App\Models\Solicitud;

EventBus::listen('ClinicalClosed', function (array $payload) {
    $atencionId = (int)($payload['atencion_id'] ?? 0);
    if ($atencionId <= 0) {
        return;
    }

    $atencionModel = new Atencion();
    $solicitudModel = new Solicitud();

    // 1. Obtener la atención sellada
    $atencion = $atencionModel->getDetalle($atencionId);
    if (!$atencion) {
        return;
    }

    $solicitudId = (int)$atencion['solicitud_id'];
    $profesionalId = (int)$atencion['profesional_id'];

    // 2. Obtener la solicitud inmutable con los datos financieros
    $solicitud = $solicitudModel->findDetalleParaProfesional($solicitudId, $profesionalId);
    if (!$solicitud) {
        return;
    }

    // 3. Extraer Snapshot Financiero (Regla FI-007)
    $tarifaPublica = (float)($solicitud['tarifa_publica'] ?? 0);
    $honorarioProfesional = (float)($solicitud['honorario_profesional'] ?? 0);
    $margenVitahome = (float)($solicitud['margen_vitahome'] ?? 0);

    // 4. Inyectar al BIFM (Liquidation Engine)
    // El LiquidationService implementa idempotencia internamente mediante validaciones Ledger.
    $liquidationService = new LiquidationService();
    
    try {
        $liquidationService->generarLiquidacion(
            $atencionId, 
            $profesionalId, 
            $tarifaPublica, 
            $honorarioProfesional, 
            $margenVitahome
        );
        EventBus::dispatch('LiquidationCreated', ['solicitud_id' => $solicitudId]);
    } catch (\Exception $e) {
        // En un entorno de producción, aquí se despacharía a una dead-letter queue
        // o se registraría en logs para reintentos. Al ser asíncrono/evento, no frenamos la UI.
        error_log("BIFM ClinicalClosed Event Failed: " . $e->getMessage());
    }
});

/**
 * Listener de CQTP (Calidad)
 */
EventBus::listen('ClinicalClosed', function (array $payload) {
    $atencionId = (int)($payload['atencion_id'] ?? 0);
    if ($atencionId <= 0) {
        return;
    }

    $atencionModel = new Atencion();
    $atencion = $atencionModel->getDetalle($atencionId);
    if (!$atencion) {
        return;
    }

    $solicitudId = (int)$atencion['solicitud_id'];
    $profesionalId = (int)$atencion['profesional_id'];

    $solicitudModel = new Solicitud();
    $solicitud = $solicitudModel->findDetalleParaProfesional($solicitudId, $profesionalId);
    if (!$solicitud) {
        return;
    }

    $pacienteId = (int)($solicitud['paciente_id'] ?? 0);
    if ($pacienteId <= 0) {
        return;
    }

    $calidadService = new CalidadService();
    try {
        $calidadService->generarEncuestaPendiente($atencionId, $pacienteId, $profesionalId);
        EventBus::dispatch('SurveyCreated', ['solicitud_id' => $solicitudId]);
    } catch (\Exception $e) {
        error_log("CQTP ClinicalClosed Event Failed: " . $e->getMessage());
    }
});

/**
 * Motor de Cierre Administrativo (ACE)
 * 
 * Escucha los eventos crticos de finalizacin de dominio.
 * Si todos los Gates pasan, cierra administrativamente la solicitud.
 */
$aceListener = function (array $payload) {
    $solicitudId = (int)($payload['solicitud_id'] ?? 0);
    
    // Si no viene solicitud_id en el payload (ej. ClinicalClosed solo tiene atencion_id), resolverlo:
    if ($solicitudId === 0 && !empty($payload['atencion_id'])) {
        $atencionId = (int)$payload['atencion_id'];
        $atencionModel = new Atencion();
        $atencion = $atencionModel->getDetalle($atencionId);
        if ($atencion) {
            $solicitudId = (int)$atencion['solicitud_id'];
        }
    }

    if ($solicitudId > 0) {
        $ace = new AdministrativeClosureService();
        $ace->evaluateClosure($solicitudId);
    }
};

EventBus::listen('ClinicalClosed', $aceListener);
EventBus::listen('LiquidationCreated', $aceListener);
EventBus::listen('SurveyCreated', $aceListener);

/**
 * Motor de ICV (Épica 07, Slice 7.2)
 *
 * Al responder una encuesta paciente→profesional, recalcula y sincroniza
 * la calificación promedio del profesional (alimenta al MCAI).
 */
EventBus::listen('SurveyResponded', function (array $payload) {
    if (($payload['direccion'] ?? '') !== 'paciente_a_profesional') {
        return;
    }

    $evaluadoUsuarioId = (int)($payload['evaluado_usuario_id'] ?? 0);
    if ($evaluadoUsuarioId <= 0) {
        return;
    }

    try {
        $icvService = new \App\Services\IcvService();
        $icvService->actualizarCalificacionProfesional($evaluadoUsuarioId);
    } catch (\Exception $e) {
        error_log('ICV SurveyResponded Event Failed: ' . $e->getMessage());
    }
});

/**
 * Notification Center (Notification Platform)
 *
 * Listeners que traducen eventos de dominio en notificaciones in-app.
 * Nunca deben romper el flujo: todo va en try/catch con log.
 */
EventBus::listen('SurveyCreated', function (array $payload) {
    $solicitudId = (int)($payload['solicitud_id'] ?? 0);
    if ($solicitudId <= 0) {
        return;
    }

    try {
        $db = \Core\Database::getInstance();
        $stmt = $db->prepare(
            "SELECT s.codigo, u.id AS usuario_id
             FROM solicitudes s
             INNER JOIN pacientes p ON s.paciente_id = p.id
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE s.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $solicitudId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            (new \App\Services\NotificationService())->notificar(
                (int)$row['usuario_id'],
                'encuesta_disponible',
                'Cuéntanos cómo te fue ⭐',
                "Tu atención {$row['codigo']} finalizó. Califica tu experiencia (tienes 72 horas).",
                'paciente/encuestas'
            );
        }
    } catch (\Throwable $e) {
        error_log('Notificación SurveyCreated: ' . $e->getMessage());
    }
});

EventBus::listen('LiquidationCreated', function (array $payload) {
    $solicitudId = (int)($payload['solicitud_id'] ?? 0);
    if ($solicitudId <= 0) {
        return;
    }

    try {
        $db = \Core\Database::getInstance();
        $stmt = $db->prepare(
            "SELECT s.codigo, s.honorario_profesional, u.id AS usuario_id
             FROM solicitudes s
             INNER JOIN profesionales p ON s.profesional_id = p.id
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE s.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $solicitudId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            $monto = number_format((float)$row['honorario_profesional'], 0, ',', '.');
            (new \App\Services\NotificationService())->notificar(
                (int)$row['usuario_id'],
                'liquidacion_generada',
                'Liquidación generada',
                "Tu atención {$row['codigo']} generó honorarios por \${$monto}. Quedan pendientes de dispersión.",
                null
            );
        }
    } catch (\Throwable $e) {
        error_log('Notificación LiquidationCreated: ' . $e->getMessage());
    }
});

/** Payment Domain Events **/
EventBus::listen('PaymentCompleted', function (array $payload) {
    // El avance de estados y la auditoría del pago ocurren dentro de la
    // transacción del checkout. Aquí solo se deja traza operativa.
    error_log(sprintf(
        'PaymentCompleted: pago_id=%d solicitud_id=%d monto=%.2f',
        (int)($payload['pago_id'] ?? 0),
        (int)($payload['solicitud_id'] ?? 0),
        (float)($payload['monto'] ?? 0)
    ));
});

EventBus::listen('PaymentFailed', function (array $payload) {
    error_log('PaymentFailed: ' . json_encode($payload));
});

EventBus::listen('PaymentRefunded', function (array $payload) {
    error_log('PaymentRefunded: ' . json_encode($payload));
});

/** ============================================================
 *  A-1 — Pipeline analítico (09 §2.2)
 *  ============================================================
 *  El listener COMODÍN registra TODO evento de dominio como hecho
 *  crudo en eventos_analiticos. Append-only, nunca lanza, jamás
 *  contenido clínico (el servicio filtra las dimensiones).
 */
EventBus::listen('*', function (string $evento, array $payload) {
    (new \App\Services\AnalyticsService())->registrar($evento, $payload);
});

/** ============================================================
 *  OP-2 — Incidentes automáticos (09 §3.3)
 *  ============================================================ */
EventBus::listen('SlaBreached', function (array $payload) {
    try {
        (new \App\Services\IncidenteService())->abrirAutomatico(
            'sla_incumplido',
            "SLA incumplido en {$payload['codigo']} (métrica {$payload['metrica']})",
            'alta',
            'solicitud',
            (int)($payload['solicitud_id'] ?? 0) ?: null
        );
    } catch (\Throwable $e) {
        error_log('Incidente SlaBreached: ' . $e->getMessage());
    }
});

EventBus::listen('ComplianceAlertCreated', function (array $payload) {
    try {
        (new \App\Services\IncidenteService())->abrirAutomatico(
            'integridad_clinica',
            'Alerta del verificador de integridad: revisar Auditoría → Integridad',
            'critica',
            'compliance_corrida',
            (int)($payload['corrida_id'] ?? 0) ?: null
        );
    } catch (\Throwable $e) {
        error_log('Incidente ComplianceAlertCreated: ' . $e->getMessage());
    }
});
