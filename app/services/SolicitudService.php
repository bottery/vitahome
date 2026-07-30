<?php

namespace App\Services;

use App\Models\Solicitud;
use App\Models\Tarifa;
use App\Models\Auditoria;
use App\Helpers\BusinessConstants;
use App\Helpers\ValidationHelper;
use Exception;

class SolicitudService
{
    private Solicitud $solicitudModel;
    private Tarifa $tarifaModel;
    private Auditoria $auditoriaModel;

    public function __construct()
    {
        $this->solicitudModel = new Solicitud();
        $this->tarifaModel    = new Tarifa();
        $this->auditoriaModel = new Auditoria();
    }

    /**
     * Crea una solicitud de atención domiciliaria
     *
     * @param int $usuarioId ID del usuario (paciente) que crea la solicitud
     * @param int $pacienteId ID interno del paciente en la tabla pacientes
     * @param array $data Datos del formulario
     * @param string $ip IP del usuario
     * @param string $userAgent User Agent del usuario
     * @return array{success: bool, message: string, data: array|null, errors: array|null}
     */
    public function createSolicitud(int $usuarioId, int $pacienteId, array $data, string $ip, string $userAgent): array
    {
        // 1. Validar los campos de entrada
        $errors = $this->validateInput($data);
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Existen errores en el formulario.',
                'data'    => null,
                'errors'  => $errors
            ];
        }

        // 1b. Estado administrativo del paciente (P-3, 02 §6): un
        // paciente suspendido no crea solicitudes nuevas
        if (!(new PacienteEstadoService())->puedeOperar($pacienteId)) {
            return [
                'success' => false,
                'message' => 'Tu perfil está suspendido administrativamente. Contacta a soporte para regularizarlo — puedes seguir consultando tu historial.',
                'data'    => null,
                'errors'  => ['code' => 'PATIENT_SUSPENDED']
            ];
        }

        // 2. Obtener tarifa activa para la especialidad y la modalidad
        $tarifa = $this->tarifaModel->getTarifaEstandar(
            (int) $data['especialidad_id'], 
            (int) $data['modalidad_id']
        );

        if (!$tarifa) {
            return [
                'success' => false,
                'message' => 'No se encontró una tarifa activa para este servicio.',
                'data'    => null,
                'errors'  => ['tarifa' => 'La especialidad no tiene configurada una tarifa para esta modalidad.']
            ];
        }

        // 3. Iniciar Transacción
        try {
            $this->solicitudModel->beginTransaction();

            $codigo = $this->solicitudModel->generateCodigo();

            // Snapshot financiero (BIFM): la tarifa se divide entre honorario del
            // profesional y margen VitaHome al momento de crear la solicitud.
            $tarifaMonto = (float)$tarifa['monto'];
            $honorario   = round($tarifaMonto * BusinessConstants::PORCENTAJE_HONORARIO_PROFESIONAL, 2);
            $margen      = round($tarifaMonto - $honorario, 2);

            // Insertar solicitud (Estado 4 = Pago Pendiente)
            $solicitudData = [
                'codigo'          => $codigo,
                'paciente_id'     => $pacienteId,
                'beneficiario_id' => !empty($data['beneficiario_id']) ? (int) $data['beneficiario_id'] : null,
                'profesional_id'  => null,
                'especialidad_id' => (int) $data['especialidad_id'],
                'direccion_id'    => !empty($data['direccion_id']) ? (int) $data['direccion_id'] : null,
                'modalidad_id'    => (int) $data['modalidad_id'],
                'fecha_solicitud' => $data['fecha_solicitud'],
                'hora_inicio'     => $data['hora_inicio'],
                'hora_fin'        => $data['hora_fin'],
                'motivo_consulta' => !empty($data['motivo_consulta']) ? $data['motivo_consulta'] : null,
                'estado_id'       => 4, // Pago Pendiente
                'tarifa'          => $tarifaMonto,
                'honorario_profesional' => $honorario,
                'margen_vitahome'       => $margen,
                'notas_paciente'  => !empty($data['notas_paciente']) ? $data['notas_paciente'] : null,
            ];

            $solicitudId = $this->solicitudModel->create($solicitudData);

            // Generar intención de pago oficial
            $pagoModel = new \App\Models\Pago();
            $pagoId = $pagoModel->create([
                'solicitud_id'   => $solicitudId,
                'monto'          => $tarifa['monto'],
                'metodo_pago_id' => 5, // Otro
                'estado_id'      => 10, // Pendiente
                'referencia_pago'=> uniqid('PAY-')
            ]);

            // Insertar histórico de estado
            $this->solicitudModel->logEstado([
                'solicitud_id'       => $solicitudId,
                'estado_anterior_id' => null,
                'estado_nuevo_id'    => 4,
                'cambiado_por'       => $usuarioId,
                'motivo'             => 'Creación inicial por el paciente. Generación de intención de pago.',
                'comentario_interno' => null,
                'ip'                 => $ip
            ]);

            // Registrar en auditoría
            $this->auditoriaModel->log(
                $usuarioId,
                'crear_solicitud',
                'solicitudes',
                $solicitudId,
                null, // Sin datos anteriores
                $solicitudData, // Datos nuevos
                $ip,
                $userAgent
            );

            // Confirmar Transacción
            $this->solicitudModel->commit();

            return [
                'success' => true,
                'message' => 'Solicitud e intención de pago creadas exitosamente.',
                'data'    => [
                    'solicitud_id' => $solicitudId,
                    'codigo'       => $codigo,
                    'pago_id'      => $pagoId
                ],
                'errors'  => null
            ];

        } catch (Exception $e) {
            $this->solicitudModel->rollBack();
            error_log("Error creando solicitud: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Ocurrió un error inesperado al procesar la solicitud.',
                'data'    => null,
                'errors'  => ['system' => 'Fallo interno del sistema. Intente nuevamente.']
            ];
        }
    }

    /**
     * Valida los datos de entrada
     */
    private function validateInput(array $data): array
    {
        $rules = [
            'especialidad_id' => 'required|integer',
            'modalidad_id'    => 'required|integer',
            'fecha_solicitud' => 'required|date',
            'hora_inicio'     => 'required',
            'hora_fin'        => 'required',
        ];

        $labels = [
            'especialidad_id' => 'especialidad',
            'modalidad_id'    => 'modalidad',
            'fecha_solicitud' => 'fecha de solicitud',
            'hora_inicio'     => 'hora de inicio',
            'hora_fin'        => 'hora de fin',
        ];

        $errors = ValidationHelper::validate($data, $rules, $labels);

        // Validación condicional: Si la modalidad es "domicilio" (id = 1), debe enviar direccion_id
        if (isset($data['modalidad_id']) && (int)$data['modalidad_id'] === 1) {
            if (empty($data['direccion_id'])) {
                if (!isset($errors['direccion_id'])) {
                    $errors['direccion_id'] = [];
                }
                $errors['direccion_id'][] = 'La dirección es obligatoria para la modalidad domicilio.';
            }
        }

        return ValidationHelper::flatten($errors);
    }

    /**
     * Obtiene la lista de solicitudes de un paciente
     */
    public function getListByPaciente(int $usuarioId): array
    {
        $pacienteModel = new \App\Models\Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId($usuarioId);
        
        if (!$pacienteData) {
            return [
                'success' => false,
                'message' => 'No se encontró el perfil de paciente.',
                'data'    => [],
                'errors'  => null
            ];
        }

        $solicitudes = $this->solicitudModel->findAllByPaciente((int)$pacienteData['id']);

        foreach ($solicitudes as &$s) {
            $s['saldo_pendiente'] = max(0, $s['valor_total'] - $s['valor_pagado']);
            
            if ($s['saldo_pendiente'] == 0) {
                $s['estado_pago'] = 'Pagado';
            } elseif ($s['valor_pagado'] > 0) {
                $s['estado_pago'] = 'Parcial';
            } else {
                $s['estado_pago'] = 'Pendiente';
            }

            // Según CTO: Validar desde el negocio.
            $s['puede_cancelar'] = in_array($s['estado_codigo'], ['pendiente', 'aceptada', 'pago_pendiente']);
        }

        return [
            'success' => true,
            'message' => 'Listado obtenido correctamente.',
            'data'    => $solicitudes,
            'errors'  => null
        ];
    }

    /**
     * Obtiene el detalle de una solicitud de un paciente
     */
    public function getDetalleByPaciente(int $solicitudId, int $usuarioId): array
    {
        $pacienteModel = new \App\Models\Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId($usuarioId);
        
        if (!$pacienteData) {
            return [
                'success' => false,
                'message' => 'No se encontró el perfil de paciente.',
                'data'    => null,
                'errors'  => null
            ];
        }

        $solicitud = $this->solicitudModel->findDetalleByIdAndPaciente($solicitudId, (int)$pacienteData['id']);

        if (!$solicitud) {
            return [
                'success' => false,
                'message' => 'Solicitud no encontrada o acceso denegado.',
                'data'    => null,
                'errors'  => null
            ];
        }

        $solicitud['saldo_pendiente'] = max(0, $solicitud['valor_total'] - $solicitud['valor_pagado']);
            
        if ($solicitud['saldo_pendiente'] == 0) {
            $solicitud['estado_pago'] = 'Pagado';
        } elseif ($solicitud['valor_pagado'] > 0) {
            $solicitud['estado_pago'] = 'Parcial';
        } else {
            $solicitud['estado_pago'] = 'Pendiente';
        }

        $solicitud['puede_cancelar'] = in_array($solicitud['estado_codigo'], ['pendiente', 'aceptada', 'pago_pendiente']);
        // Autoservicio directo mientras no haya profesional asignado (Ola 1)
        $solicitud['puede_reprogramar'] = in_array($solicitud['estado_codigo'], ['pendiente', 'pago_pendiente']);
        // Con profesional asignado se SOLICITA (O-4, 05 §6)
        $solicitud['puede_solicitar_reprogramacion'] = $solicitud['estado_codigo'] === 'aceptada';
        $solicitud['historial_estados'] = $this->solicitudModel->getHistorialEstados($solicitudId);

        return [
            'success' => true,
            'message' => 'Detalle obtenido correctamente.',
            'data'    => $solicitud,
            'errors'  => null
        ];
    }

    /**
     * Obtiene los catálogos necesarios para crear una solicitud
     */
    public function getCatalogosParaSolicitud(int $pacienteId): array
    {
        // En una arquitectura más limpia, cada entidad tendría su propio modelo (Especialidad, Profesional, etc.)
        // Para este micro sprint, centralizaremos las consultas de catálogos en el servicio, usando
        // la conexión del modelo principal que maneja el servicio (Solicitud) para evitar instanciar BaseModel directamente.
        
        $db = \Core\Database::getInstance();

        // Solo especialidades OFERTADAS: con al menos un profesional
        // operativo y apto (activo + disponible + acepta nuevas + PR-3).
        // Los horarios NO se cotejan aquí — eso lo hace el selector de
        // fecha/hora contra la agenda real de los especialistas.
        $filtroAptitud = (new \App\Services\AptitudService())->sqlFiltroAptitud('p');
        $stmtE = $db->query(
            "SELECT DISTINCT e.id, e.nombre
             FROM especialidades e
             INNER JOIN profesional_especialidad pe ON pe.especialidad_id = e.id
             INNER JOIN profesionales p ON p.id = pe.profesional_id
             INNER JOIN usuarios u ON u.id = p.usuario_id
             WHERE u.activo = 1
               AND p.disponible = 1
               AND p.acepta_nuevas_solicitudes = 1
               {$filtroAptitud}
             ORDER BY e.nombre ASC"
        );
        $especialidades = $stmtE->fetchAll(\PDO::FETCH_ASSOC);

        $stmtM = $db->query("SELECT id, nombre FROM modalidades");
        $modalidades = $stmtM->fetchAll(\PDO::FETCH_ASSOC);

        $stmtD = $db->prepare("SELECT id, etiqueta as nombre FROM direcciones WHERE paciente_id = :pid AND activo = 1");
        $stmtD->execute([':pid' => $pacienteId]);
        $direcciones = $stmtD->fetchAll(\PDO::FETCH_ASSOC);

        $stmtB = $db->prepare("SELECT id, nombre FROM beneficiarios WHERE paciente_id = :pid AND activo = 1");
        $stmtB->execute([':pid' => $pacienteId]);
        $beneficiarios = $stmtB->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'especialidades' => $especialidades,
            'modalidades'    => $modalidades,
            'direcciones'    => $direcciones,
            'beneficiarios'  => $beneficiarios,
        ];
    }

    // ================================================================
    // CANCELACIÓN Y REPROGRAMACIÓN (Appointment Platform — Ola 1)
    // ================================================================

    /**
     * Motivos de cancelación disponibles para el paciente.
     */
    public function getMotivosCancelacionPaciente(): array
    {
        $db = \Core\Database::getInstance();
        $stmt = $db->query(
            "SELECT id, nombre FROM motivos_cancelacion
             WHERE activo = 1 AND aplica_a IN ('paciente', 'todos')
             ORDER BY id"
        );
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Cancela una solicitud del paciente.
     *
     * Reglas:
     *  - Estados cancelables: Pago Pendiente (4), Pendiente (1) y Aceptada (2).
     *  - Si ya tiene profesional asignado (2), exige la antelación mínima
     *    configurada (`horas_minimas_cancelacion`, default 24h).
     *  - Si el pago ya estaba verificado, se notifica a los coordinadores
     *    para gestionar la devolución manual.
     */
    public function cancelar(int $solicitudId, int $usuarioId, int $motivoId, string $comentario, string $ip): array
    {
        $pacienteModel = new \App\Models\Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId($usuarioId);
        if (!$pacienteData) {
            return ['success' => false, 'message' => 'No se encontró el perfil de paciente.', 'data' => null, 'errors' => null];
        }

        // Validar motivo permitido para pacientes
        $motivos = array_column($this->getMotivosCancelacionPaciente(), 'nombre', 'id');
        if (!isset($motivos[$motivoId])) {
            return ['success' => false, 'message' => 'Selecciona un motivo de cancelación válido.', 'data' => null, 'errors' => ['code' => 'INVALID_REASON']];
        }
        $motivoNombre = $motivos[$motivoId];

        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $horasMinimas = (int)($config['horas_minimas_cancelacion'] ?? 24);

        $db = \Core\Database::getInstance();
        try {
            $this->solicitudModel->beginTransaction();

            $stmt = $db->prepare(
                "SELECT id, codigo, estado_id, profesional_id, fecha_solicitud, hora_inicio
                 FROM solicitudes
                 WHERE id = :id AND paciente_id = :pid
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $solicitudId, ':pid' => (int)$pacienteData['id']]);
            $solicitud = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$solicitud) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'Solicitud no encontrada o acceso denegado.', 'data' => null, 'errors' => null];
            }

            $estadoId = (int)$solicitud['estado_id'];
            if (!in_array($estadoId, [1, 2, 4], true)) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'El estado actual de la solicitud ya no permite cancelarla.', 'data' => null, 'errors' => ['code' => 'INVALID_STATE']];
            }

            // Antelación mínima cuando ya hay profesional confirmado
            if ($estadoId === 2) {
                $inicioServicio = strtotime($solicitud['fecha_solicitud'] . ' ' . $solicitud['hora_inicio']);
                if ($inicioServicio !== false && ($inicioServicio - time()) < $horasMinimas * 3600) {
                    $this->solicitudModel->rollBack();
                    return [
                        'success' => false,
                        'message' => "Las cancelaciones con profesional confirmado requieren al menos {$horasMinimas} horas de antelación. Comunícate con soporte.",
                        'data' => null,
                        'errors' => ['code' => 'TOO_LATE']
                    ];
                }
            }

            $upd = $db->prepare(
                "UPDATE solicitudes
                 SET estado_id = 9,
                     motivo_cancelacion_id = :motivo_id,
                     cancelada_por_usuario_id = :uid
                 WHERE id = :id"
            );
            $upd->execute([':motivo_id' => $motivoId, ':uid' => $usuarioId, ':id' => $solicitudId]);

            $detalleMotivo = 'Cancelada por el paciente: ' . $motivoNombre
                           . ($comentario !== '' ? ' — ' . mb_substr($comentario, 0, 200) : '');

            $this->solicitudModel->logEstado([
                'solicitud_id'       => $solicitudId,
                'estado_anterior_id' => $estadoId,
                'estado_nuevo_id'    => 9,
                'cambiado_por'       => $usuarioId,
                'motivo'             => $detalleMotivo,
                'ip'                 => $ip
            ]);

            $this->solicitudModel->logAuditoria($usuarioId, 'cancelar_solicitud', 'solicitudes', $solicitudId, [
                'motivo_id' => $motivoId,
                'motivo'    => $motivoNombre,
                'estado_anterior' => $estadoId
            ]);

            $this->solicitudModel->commit();
        } catch (Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Cancelar solicitud: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al cancelar la solicitud.', 'data' => null, 'errors' => ['code' => 'TX_ERROR']];
        }

        // Notificaciones (fuera de la transacción)
        try {
            $notif = new \App\Services\NotificationService();

            // Profesional asignado: liberar su agenda merece aviso
            if (!empty($solicitud['profesional_id'])) {
                $stmtProf = $db->prepare(
                    "SELECT u.id FROM profesionales p
                     INNER JOIN usuarios u ON p.usuario_id = u.id
                     WHERE p.id = :pid LIMIT 1"
                );
                $stmtProf->execute([':pid' => (int)$solicitud['profesional_id']]);
                $profUsuarioId = (int)$stmtProf->fetchColumn();
                if ($profUsuarioId > 0) {
                    $notif->notificar(
                        $profUsuarioId,
                        'servicio_cancelado',
                        'Servicio cancelado',
                        "La solicitud {$solicitud['codigo']} del {$solicitud['fecha_solicitud']} fue cancelada por el paciente. Tu agenda quedó libre en esa franja.",
                        'profesional/agenda'
                    );
                }
            }

            // Pago verificado: los coordinadores deben gestionar la devolución
            $stmtPago = $db->prepare(
                "SELECT estado_id, monto FROM pagos WHERE solicitud_id = :sid ORDER BY id DESC LIMIT 1"
            );
            $stmtPago->execute([':sid' => $solicitudId]);
            $pago = $stmtPago->fetch(\PDO::FETCH_ASSOC);
            if ($pago && (int)$pago['estado_id'] === 11) {
                $montoFmt = number_format((float)$pago['monto'], 0, ',', '.');
                $notif->notificarRol(
                    BusinessConstants::ROL_COORDINADOR,
                    'devolucion_requerida',
                    'Devolución por gestionar',
                    "La solicitud {$solicitud['codigo']} fue cancelada con un pago verificado de \${$montoFmt}. Solicita el reembolso al paciente.",
                    'coordinador/reembolsos'
                );
            }
        } catch (\Throwable $e) {
            error_log('Notificaciones de cancelación: ' . $e->getMessage());
        }

        return [
            'success' => true,
            'message' => 'Solicitud cancelada correctamente.',
            'data'    => ['solicitud_id' => $solicitudId],
            'errors'  => null
        ];
    }

    /**
     * Reprograma la fecha/hora de una solicitud aún sin profesional asignado
     * (estados Pago Pendiente 4 y Pendiente 1), validando contra los slots
     * reales de disponibilidad.
     */
    public function reprogramar(int $solicitudId, int $usuarioId, string $fecha, string $horaInicio, string $ip): array
    {
        $pacienteModel = new \App\Models\Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId($usuarioId);
        if (!$pacienteData) {
            return ['success' => false, 'message' => 'No se encontró el perfil de paciente.', 'data' => null, 'errors' => null];
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !preg_match('/^\d{2}:\d{2}$/', $horaInicio)) {
            return ['success' => false, 'message' => 'Selecciona una fecha y un horario válidos.', 'data' => null, 'errors' => ['code' => 'INVALID_INPUT']];
        }

        $db = \Core\Database::getInstance();
        try {
            $this->solicitudModel->beginTransaction();

            $stmt = $db->prepare(
                "SELECT id, codigo, estado_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, veces_reprogramada
                 FROM solicitudes
                 WHERE id = :id AND paciente_id = :pid
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $solicitudId, ':pid' => (int)$pacienteData['id']]);
            $solicitud = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$solicitud) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'Solicitud no encontrada o acceso denegado.', 'data' => null, 'errors' => null];
            }

            $estadoId = (int)$solicitud['estado_id'];
            if (!in_array($estadoId, [1, 4], true)) {
                $this->solicitudModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'Solo se pueden reprogramar solicitudes que aún no tienen profesional asignado. Cancela y crea una nueva, o contacta a soporte.',
                    'data' => null,
                    'errors' => ['code' => 'INVALID_STATE']
                ];
            }

            // Tope antiabuso (O-4, 05 §6)
            $tope = (new \App\Services\ConfigService())->getInt('reprogramacion_tope', 3);
            if ((int)$solicitud['veces_reprogramada'] >= $tope) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => "Alcanzaste el máximo de {$tope} reprogramaciones. Comunícate con la coordinación para gestionar el cambio.", 'data' => null, 'errors' => ['code' => 'RESCHEDULE_LIMIT']];
            }

            // Validar contra los slots reales de disponibilidad
            $availability = new \App\Services\AvailabilityService();
            $slots = $availability->getSlotsDisponibles($fecha, (int)$solicitud['especialidad_id'], (int)$solicitud['modalidad_id']);
            $slotElegido = null;
            foreach ($slots as $slot) {
                if ($slot['hora_inicio'] === $horaInicio) {
                    $slotElegido = $slot;
                    break;
                }
            }
            if (!$slotElegido) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'El horario elegido ya no está disponible. Selecciona otro.', 'data' => null, 'errors' => ['code' => 'SLOT_TAKEN']];
            }

            $anterior = $solicitud['fecha_solicitud'] . ' ' . substr((string)$solicitud['hora_inicio'], 0, 5);
            $nuevo    = $fecha . ' ' . $slotElegido['hora_inicio'];

            $upd = $db->prepare(
                "UPDATE solicitudes
                 SET fecha_solicitud = :fecha, hora_inicio = :hi, hora_fin = :hf,
                     veces_reprogramada = veces_reprogramada + 1
                 WHERE id = :id"
            );
            $upd->execute([
                ':fecha' => $fecha,
                ':hi'    => $slotElegido['hora_inicio'] . ':00',
                ':hf'    => $slotElegido['hora_fin'] . ':00',
                ':id'    => $solicitudId
            ]);

            $this->solicitudModel->logEstado([
                'solicitud_id'       => $solicitudId,
                'estado_anterior_id' => $estadoId,
                'estado_nuevo_id'    => $estadoId,
                'cambiado_por'       => $usuarioId,
                'motivo'             => "Reprogramada por el paciente: {$anterior} → {$nuevo}",
                'ip'                 => $ip
            ]);

            $this->solicitudModel->logAuditoria($usuarioId, 'reprogramar_solicitud', 'solicitudes', $solicitudId, [
                'anterior' => $anterior,
                'nuevo'    => $nuevo
            ]);

            $this->solicitudModel->commit();
        } catch (Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Reprogramar solicitud: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al reprogramar la solicitud.', 'data' => null, 'errors' => ['code' => 'TX_ERROR']];
        }

        // Si ya estaba autorizada (1), avisar a los coordinadores del cambio de franja
        if ((int)$solicitud['estado_id'] === 1) {
            try {
                (new \App\Services\NotificationService())->notificarRol(
                    BusinessConstants::ROL_COORDINADOR,
                    'solicitud_reprogramada',
                    'Solicitud reprogramada',
                    "La solicitud {$solicitud['codigo']} cambió a {$fecha} {$horaInicio}. Sigue pendiente de asignación.",
                    'coordinador/bandeja'
                );
            } catch (\Throwable $e) {
                error_log('Notificación reprogramación: ' . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'message' => "Solicitud reprogramada para el {$fecha} a las {$horaInicio}.",
            'data'    => ['solicitud_id' => $solicitudId],
            'errors'  => null
        ];
    }
}
