<?php

namespace App\Services;

use App\Models\Solicitud;
use App\Models\Pago;

class CoordinadorService
{
    private Solicitud $solicitudModel;
    private Pago $pagoModel;
    private McaiService $mcaiService;

    public function __construct()
    {
        $this->solicitudModel = new Solicitud();
        $this->pagoModel = new Pago();
        $this->mcaiService = new McaiService();
    }

    public function getDashboardMetrics(): array
    {
        // Claves kpi_* alineadas con views/coordinador/dashboard.php
        $icv = null;
        try {
            $icv = (new IcvService())->getResumenGlobal();
        } catch (\Exception $e) {
            error_log('Coordinador dashboard ICV: ' . $e->getMessage());
        }

        return [
            'success' => true,
            'message' => 'Métricas obtenidas correctamente.',
            'data' => [
                'kpi_pagos_pendientes'        => $this->solicitudModel->countPagosPendientes(),
                'kpi_pendientes_asignacion'   => $this->solicitudModel->countPendientesAsignacion(),
                'kpi_profesionales_atendiendo'=> $this->solicitudModel->countProfesionalesAtendiendo(),
                'kpi_servicios_hoy'           => $this->solicitudModel->countServiciosDelDia(),
                'icv'                         => $icv,
                'actividad_reciente'          => $this->getActividadReciente()
            ],
            'errors' => null
        ];
    }

    /**
     * Últimas transiciones de estado de solicitudes (feed operativo).
     */
    private function getActividadReciente(int $limit = 8): array
    {
        $db = \Core\Database::getInstance();
        $limit = max(1, min(20, $limit));

        $stmt = $db->query(
            "SELECT se.fecha_creacion, se.motivo, s.codigo,
                    te.nombre AS estado_nuevo,
                    CONCAT(u.nombre, ' ', u.apellido) AS actor
             FROM solicitud_estados se
             INNER JOIN solicitudes s ON se.solicitud_id = s.id
             INNER JOIN tabla_estados te ON se.estado_nuevo_id = te.id
             LEFT JOIN usuarios u ON se.cambiado_por = u.id
             ORDER BY se.id DESC
             LIMIT {$limit}"
        );

        $actividad = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $actividad[] = [
                'titulo'      => $row['codigo'] . ' → ' . $row['estado_nuevo'],
                'descripcion' => trim(($row['motivo'] ?: 'Cambio de estado')
                                 . ($row['actor'] ? ' — ' . $row['actor'] : ' — Sistema')),
                'hora'        => date('d/m H:i', strtotime($row['fecha_creacion']))
            ];
        }

        return $actividad;
    }

    public function getBandejaTrabajo(): array
    {
        $solicitudes = $this->solicitudModel->findBandejaCoordinador();

        // Semáforos SLA (O-3): calcular y ordenar por urgencia real
        $sla = new \App\Services\SlaService();
        foreach ($solicitudes as &$s) {
            $s['sla'] = $sla->evaluar($s);
        }
        unset($s);

        $pesoNivel = ['rojo' => 0, 'ambar' => 1, 'verde' => 2];
        $pesoPrioridad = ['urgente' => 0, 'prioritaria' => 1, 'programada' => 2];
        usort($solicitudes, function ($a, $b) use ($pesoNivel, $pesoPrioridad) {
            $na = $a['sla']['aplica'] ? ($pesoNivel[$a['sla']['nivel']] ?? 3) : 3;
            $nb = $b['sla']['aplica'] ? ($pesoNivel[$b['sla']['nivel']] ?? 3) : 3;
            if ($na !== $nb) {
                return $na <=> $nb;
            }
            $pa = $pesoPrioridad[$a['prioridad'] ?? 'programada'] ?? 2;
            $pb = $pesoPrioridad[$b['prioridad'] ?? 'programada'] ?? 2;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return ($b['sla']['consumido_pct'] ?? 0) <=> ($a['sla']['consumido_pct'] ?? 0);
        });

        return [
            'success' => true,
            'message' => 'Bandeja obtenida correctamente.',
            'data' => $solicitudes,
            'errors' => null
        ];
    }

    /**
     * Cambia la prioridad de una cita (O-3).
     */
    public function setPrioridad(int $solicitudId, string $prioridad, int $coordinadorId, string $ip): array
    {
        if (!in_array($prioridad, ['programada', 'prioritaria', 'urgente'], true)) {
            return ['success' => false, 'message' => 'Prioridad inválida.', 'data' => null, 'errors' => null];
        }

        $db = \Core\Database::getInstance();
        $stmt = $db->prepare("UPDATE solicitudes SET prioridad = :p WHERE id = :id");
        $stmt->execute([':p' => $prioridad, ':id' => $solicitudId]);

        if ($stmt->rowCount() > 0) {
            $this->solicitudModel->logAuditoria($coordinadorId, 'cambiar_prioridad', 'solicitudes', $solicitudId, [
                'prioridad' => $prioridad, 'ip' => $ip
            ]);
        }

        return ['success' => true, 'message' => "Prioridad actualizada a {$prioridad}.", 'data' => null, 'errors' => null];
    }

    public function validarPago(int $solicitudId, bool $esValido, string $motivo, int $coordinadorId, string $ip): array
    {
        try {
            $this->solicitudModel->beginTransaction();

            $pago = $this->pagoModel->findLastBySolicitud($solicitudId);
            if (!$pago) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'No hay pagos asociados a esta solicitud.', 'data' => null, 'errors' => null];
            }

            // Idempotencia: solo se decide sobre un pago Pendiente (10)
            if ((int)$pago['estado_id'] !== 10) {
                $this->solicitudModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'Este pago ya fue verificado o rechazado anteriormente.',
                    'data'    => null,
                    'errors'  => ['code' => 'ALREADY_PROCESSED']
                ];
            }

            // 11 = Verificado, 12 = Rechazado
            // F-1 (06 §3.2): junto a quién aprueba se registra desde qué dispositivo
            $nuevoEstadoPago = $esValido ? 11 : 12;
            $this->pagoModel->updateEstado($solicitudId, $nuevoEstadoPago, $motivo, $coordinadorId, $_SERVER['HTTP_USER_AGENT'] ?? 'cli');

            if ($esValido) {
                // Aprobación = autorización del servicio: la solicitud pasa a
                // Pendiente de Asignación (1) y queda lista para el MCAI/coordinador.
                $this->solicitudModel->updateEstado($solicitudId, 1);

                $this->solicitudModel->logEstado([
                    'solicitud_id' => $solicitudId,
                    'estado_anterior_id' => 4,
                    'estado_nuevo_id' => 1,
                    'cambiado_por' => $coordinadorId,
                    'motivo' => 'Transferencia verificada. Servicio autorizado y transferido a asignación.',
                    'ip' => $ip
                ]);
            } else {
                // Rechazo: la solicitud permanece en Pago Pendiente (4) para que
                // el paciente corrija y vuelva a subir su comprobante.
                $this->solicitudModel->logEstado([
                    'solicitud_id' => $solicitudId,
                    'estado_anterior_id' => 4,
                    'estado_nuevo_id' => 4,
                    'cambiado_por' => $coordinadorId,
                    'motivo' => 'Comprobante rechazado: ' . $motivo,
                    'ip' => $ip
                ]);
            }

            $this->solicitudModel->logAuditoria($coordinadorId, $esValido ? 'aprobar_pago' : 'rechazar_pago', 'pagos', (int)$pago['id'], [
                'solicitud_id' => $solicitudId,
                'monto'        => $pago['monto'],
                'motivo'       => $motivo
            ]);

            $this->solicitudModel->commit();

            // Notificar al paciente (fuera de la transacción; el fallo de correo no revierte el pago)
            $this->notificarDecisionPago($solicitudId, $esValido, $motivo, (float)$pago['monto']);

            return [
                'success' => true,
                'message' => $esValido
                    ? 'Pago aprobado y servicio autorizado. La solicitud pasó a asignación.'
                    : 'Comprobante rechazado. Se notificó al paciente.',
                'data' => null,
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Error al validar pago: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error interno al procesar el pago.',
                'data' => null,
                'errors' => ['code' => 'TX_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    /**
     * Envía la notificación de aprobación/rechazo del pago al paciente.
     */
    private function notificarDecisionPago(int $solicitudId, bool $esValido, string $motivo, float $monto): void
    {
        try {
            $db = \Core\Database::getInstance();
            $stmt = $db->prepare(
                "SELECT s.codigo, u.id AS usuario_id, u.email, u.nombre
                 FROM solicitudes s
                 INNER JOIN pacientes p ON s.paciente_id = p.id
                 INNER JOIN usuarios u ON p.usuario_id = u.id
                 WHERE s.id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $solicitudId]);
            $dest = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$dest || empty($dest['email'])) {
                return;
            }

            // Correo por plantilla (N-1), respetando preferencias del usuario (N-2)
            $montoFmt = number_format($monto, 0, ',', '.');
            if ((new NotificacionPreferenciaService())->emailPermitido((int)$dest['usuario_id'], 'pago_aprobado')) {
                (new MailService())->enviarPlantilla(
                    $esValido ? 'pago_confirmado' : 'comprobante_rechazado',
                    $dest['email'],
                    [
                        'nombre' => $dest['nombre'],
                        'codigo' => $dest['codigo'],
                        'monto'  => $montoFmt,
                        'motivo' => $motivo,
                    ],
                    (int)$dest['usuario_id']
                );
            }

            // Notificación in-app (Notification Center)
            $notif = new NotificationService();
            if ($esValido) {
                $notif->notificar(
                    (int)$dest['usuario_id'],
                    'pago_aprobado',
                    'Pago confirmado',
                    "Confirmamos tu transferencia de \${$montoFmt} ({$dest['codigo']}). Estamos asignando a tu profesional.",
                    'paciente/solicitudes/detalle?id=' . $solicitudId
                );
            } else {
                $notif->notificar(
                    (int)$dest['usuario_id'],
                    'pago_rechazado',
                    'Comprobante rechazado',
                    "No pudimos verificar tu transferencia ({$dest['codigo']}). Motivo: {$motivo}. Sube el comprobante correcto para continuar.",
                    'paciente/solicitudes/detalle?id=' . $solicitudId
                );
            }
        } catch (\Exception $e) {
            error_log('notificarDecisionPago: ' . $e->getMessage());
        }
    }

    public function asignarProfesionalManual(int $solicitudId, int $profesionalId, int $coordinadorId, string $ip): array
    {
        $db = \Core\Database::getInstance();
        try {
            $this->solicitudModel->beginTransaction();

            // 0. LOCK GLOBAL POLICY: Profesional -> Solicitud -> Atencion
            $stmtLockProf = $db->prepare("SELECT id FROM profesionales WHERE id = :id FOR UPDATE");
            $stmtLockProf->execute([':id' => $profesionalId]);

            // 1. SELECT solicitud FOR UPDATE
            $stmtSol = $db->prepare("SELECT estado_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin FROM solicitudes WHERE id = :id FOR UPDATE");
            $stmtSol->execute([':id' => $solicitudId]);
            $solicitud = $stmtSol->fetch(\PDO::FETCH_ASSOC);

            if (!$solicitud) {
                throw new \Exception("La solicitud no existe.");
            }

            // 2. Validar estado = PENDIENTE_ASIGNACION (1) y profesional_id IS NULL
            if ($solicitud['estado_id'] != 1 || $solicitud['profesional_id'] !== null) {
                throw new \Exception("La solicitud ya no está pendiente de asignación o fue tomada por otro flujo.");
            }

            // 2.5. Regla de negocio: no se asigna profesional sin pago verificado (11)
            $stmtPago = $db->prepare(
                "SELECT estado_id FROM pagos WHERE solicitud_id = :sid ORDER BY id DESC LIMIT 1"
            );
            $stmtPago->execute([':sid' => $solicitudId]);
            $estadoPago = $stmtPago->fetchColumn();
            if ((int)$estadoPago !== 11) {
                throw new \Exception("No se puede asignar profesional: la solicitud no tiene un pago verificado.");
            }

            // 3. SELECT profesional FOR UPDATE con validaciones de negocio
            // Validar: activo, disponible, cobertura (modalidad) y especialidad
            $sqlProf = "
                SELECT p.id 
                FROM profesionales p
                INNER JOIN usuarios u ON p.usuario_id = u.id
                INNER JOIN profesional_especialidad pe ON p.id = pe.profesional_id
                INNER JOIN profesional_modalidad pm ON p.id = pm.profesional_id
                WHERE p.id = :pid
                  AND u.activo = 1 
                  AND p.disponible = 1
                  AND pe.especialidad_id = :esp_id
                  AND pm.modalidad_id = :mod_id
                FOR UPDATE
            ";
            $stmtProf = $db->prepare($sqlProf);
            $stmtProf->execute([
                ':pid' => $profesionalId,
                ':esp_id' => $solicitud['especialidad_id'],
                ':mod_id' => $solicitud['modalidad_id']
            ]);
            $profValid = $stmtProf->fetch(\PDO::FETCH_ASSOC);

            if (!$profValid) {
                throw new \Exception("El profesional seleccionado no está activo, no tiene disponibilidad, o no cumple los criterios de especialidad y cobertura.");
            }

            // 3.2. Compuerta de aptitud (PR-3): sin licencia vigente aprobada
            //      no hay asignación — ni siquiera manual (validación de servidor)
            $aptitud = (new \App\Services\AptitudService())->evaluar($profesionalId);
            if (!$aptitud['apto']) {
                throw new \Exception("El profesional no es apto para asignación: " . implode(' ', $aptitud['razones']));
            }

            // 3.5. Validar conflictos de agenda mediante AvailabilityService
            $availabilityService = new \App\Services\AvailabilityService();
            $estadoDisp = $availabilityService->estaDisponible(
                $profesionalId,
                $solicitud['fecha_solicitud'],
                $solicitud['hora_inicio'],
                $solicitud['hora_fin']
            );

            if ($estadoDisp !== 'DISPONIBLE') {
                throw new \Exception("El profesional seleccionado no está disponible: " . $estadoDisp);
            }

            // 4. Actualizar solicitud
            $this->solicitudModel->updateProfesional($solicitudId, $profesionalId);
            $this->solicitudModel->updateEstado($solicitudId, 2); // 2 = Aceptada/Asignada

            // 5. Registrar estado
            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_nuevo_id' => 2,
                'cambiado_por' => $coordinadorId,
                'motivo' => 'Asignación manual por coordinador (Override MCAI)',
                'ip' => $ip
            ]);

            // 6. Registrar en auditoría
            $this->solicitudModel->logAuditoria(
                $coordinadorId, 
                'ASIGNACION_MANUAL', 
                'solicitudes', 
                $solicitudId, 
                [
                    'solicitud_id' => $solicitudId,
                    'profesional_id' => $profesionalId,
                    'coordinador_id' => $coordinadorId,
                    'estado_anterior' => $solicitud['estado_id'],
                    'estado_nuevo' => 2,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'motivo' => 'ASIGNACION_MANUAL'
                ]
            );

            $this->solicitudModel->commit();

            // Notificaciones in-app (fuera de la transacción)
            try {
                $stmtInfo = $db->prepare(
                    "SELECT s.codigo, s.fecha_solicitud, s.hora_inicio,
                            pac_u.id AS paciente_usuario_id,
                            pro_u.id AS profesional_usuario_id,
                            CONCAT(pro_u.nombre, ' ', pro_u.apellido) AS profesional_nombre
                     FROM solicitudes s
                     INNER JOIN pacientes pac ON s.paciente_id = pac.id
                     INNER JOIN usuarios pac_u ON pac.usuario_id = pac_u.id
                     INNER JOIN profesionales pro ON s.profesional_id = pro.id
                     INNER JOIN usuarios pro_u ON pro.usuario_id = pro_u.id
                     WHERE s.id = :id LIMIT 1"
                );
                $stmtInfo->execute([':id' => $solicitudId]);
                $info = $stmtInfo->fetch(\PDO::FETCH_ASSOC);

                if ($info) {
                    $notif = new NotificationService();
                    $cuando = $info['fecha_solicitud'] . ' a las ' . substr((string)$info['hora_inicio'], 0, 5);
                    $notif->notificar(
                        (int)$info['paciente_usuario_id'],
                        'profesional_asignado',
                        'Profesional confirmado',
                        "{$info['profesional_nombre']} atenderá tu solicitud {$info['codigo']} el {$cuando}.",
                        'paciente/solicitudes/detalle?id=' . $solicitudId
                    );
                    $notif->notificar(
                        (int)$info['profesional_usuario_id'],
                        'servicio_asignado',
                        'Nuevo servicio asignado',
                        "Se te asignó la solicitud {$info['codigo']} para el {$cuando}. Revisa tu agenda.",
                        'profesional/cita/detalle?id=' . $solicitudId
                    );
                }
            } catch (\Throwable $e) {
                error_log('Notificaciones de asignación: ' . $e->getMessage());
            }

            return [
                'success' => true,
                'message' => 'Profesional asignado manualmente.',
                'data' => null,
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Error al asignar profesional: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => null,
                'errors' => ['code' => 'TX_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    public function reasignar(int $solicitudId, int $coordinadorId, string $ip): array
    {
        try {
            $this->solicitudModel->beginTransaction();

            // Liberar profesional
            $this->solicitudModel->updateProfesional($solicitudId, null);
            
            // Volver a pendiente (1)
            $this->solicitudModel->updateEstado($solicitudId, 1);

            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_nuevo_id' => 1,
                'cambiado_por' => $coordinadorId,
                'motivo' => 'Reasignación solicitada por Coordinador',
                'ip' => $ip
            ]);

            $this->solicitudModel->commit();

            return [
                'success' => true,
                'message' => 'Solicitud enviada a reasignación.',
                'data' => null,
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Error al reasignar solicitud: ' . $e->getMessage());
            return [
                'success' => false, 
                'message' => 'Error interno al reasignar la solicitud.', 
                'data' => null, 
                'errors' => ['code' => 'TX_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    public function getCentroAlertas(): array
    {
        $db = \Core\Database::getInstance();
        $alertas = [];

        // 1. Pagos reportados esperando verificación manual (los más antiguos primero)
        $stmt = $db->query(
            "SELECT s.id, s.codigo, s.fecha_solicitud, p.monto,
                    CONCAT(u.nombre, ' ', u.apellido) AS paciente
             FROM solicitudes s
             INNER JOIN pagos p ON p.solicitud_id = s.id AND p.estado_id = 10
             INNER JOIN pacientes pa ON s.paciente_id = pa.id
             INNER JOIN usuarios u ON pa.usuario_id = u.id
             WHERE s.estado_id = 4
             ORDER BY s.id ASC
             LIMIT 10"
        );
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $alertas[] = [
                'tipo'             => 'Pago por verificar',
                'prioridad'        => 'Alta',
                'descripcion'      => sprintf(
                    'El pago de $%s de %s (solicitud %s) espera verificación manual.',
                    number_format((float)$row['monto'], 0, ',', '.'),
                    $row['paciente'],
                    $row['codigo']
                ),
                'solicitud_id'     => (int)$row['id'],
                'solicitud_codigo' => $row['codigo'],
                'fecha'            => $row['fecha_solicitud'],
            ];
        }

        // 2. Solicitudes con pago verificado aún sin profesional asignado
        $stmt = $db->query(
            "SELECT s.id, s.codigo, s.fecha_solicitud, s.hora_inicio,
                    e.nombre AS especialidad
             FROM solicitudes s
             INNER JOIN especialidades e ON s.especialidad_id = e.id
             WHERE s.estado_id = 1
             ORDER BY s.fecha_solicitud ASC, s.hora_inicio ASC
             LIMIT 10"
        );
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $esUrgente = $row['fecha_solicitud'] <= date('Y-m-d', strtotime('+2 days'));
            $alertas[] = [
                'tipo'             => 'Servicio sin asignar',
                'prioridad'        => $esUrgente ? 'Crítica' : 'Media',
                'descripcion'      => sprintf(
                    'La solicitud %s (%s, programada para el %s a las %s) todavía no tiene profesional asignado.',
                    $row['codigo'],
                    $row['especialidad'],
                    $row['fecha_solicitud'],
                    substr((string)$row['hora_inicio'], 0, 5)
                ),
                'solicitud_id'     => (int)$row['id'],
                'solicitud_codigo' => $row['codigo'],
                'fecha'            => $row['fecha_solicitud'],
            ];
        }

        // Críticas primero, luego altas, medias y bajas
        $peso = ['crítica' => 0, 'critica' => 0, 'alta' => 1, 'media' => 2, 'baja' => 3];
        usort($alertas, fn($a, $b) =>
            ($peso[strtolower($a['prioridad'])] ?? 3) <=> ($peso[strtolower($b['prioridad'])] ?? 3)
        );

        return [
            'success' => true,
            'message' => 'Alertas obtenidas.',
            'data' => $alertas,
            'errors' => null
        ];
    }
}
