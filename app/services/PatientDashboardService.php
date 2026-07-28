<?php

namespace App\Services;

use Core\Database;
use PDO;

class PatientDashboardService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Retorna el snapshot completo para el Dashboard respetando el contrato oficial PS-001.
     * @param int $usuarioId ID del usuario autenticado (titular de la cuenta paciente)
     * @return array
     */
    public function getDashboardSnapshot(int $usuarioId): array
    {
        // Obtener el ID interno del paciente asociado al usuario
        $pacienteId = $this->getInternalPacienteId($usuarioId);

        if (!$pacienteId) {
            // Manejo defensivo en caso de que un usuario sin perfil de paciente intente acceder
            return $this->getEmptyContract();
        }

        return [
            'paciente'             => $this->getPacienteInfo($usuarioId),
            'alertas_globales'     => $this->getAlertasGlobales($pacienteId),
            'atencion_activa'      => $this->getAtencionActiva($pacienteId),
            'acciones_rapidas'     => $this->getAccionesRapidas($pacienteId),
            'historial_reciente'   => $this->getHistorialReciente($pacienteId),
            'notificaciones_badge' => $this->getNotificacionesBadge($usuarioId)
        ];
    }

    /**
     * Retorna el ID interno del paciente
     */
    private function getInternalPacienteId(int $usuarioId): ?int
    {
        $sql = "SELECT id FROM pacientes WHERE usuario_id = :uid LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $usuarioId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? (int)$res['id'] : null;
    }

    /**
     * Información base del paciente
     */
    private function getPacienteInfo(int $usuarioId): array
    {
        $sql = "SELECT nombre FROM usuarios WHERE id = :uid LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $usuarioId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        $nombre = $res['nombre'] ?? 'Paciente';
        // Simular un hash_id por seguridad o anonimización requerida en contrato
        $idHash = substr(md5((string)$usuarioId . 'salt'), 0, 8); 

        return [
            'nombre_corto' => $nombre,
            'id_hash'      => $idHash
        ];
    }

    /**
     * Alertas globales del paciente (pagos pendientes, bloqueos, etc.)
     */
    private function getAlertasGlobales(int $pacienteId): array
    {
        $alertas = [];

        // 1. Verificar pagos pendientes (solo de solicitudes aún en Pago Pendiente)
        $sql = "SELECT p.id, p.monto, p.comprobante, s.codigo
                FROM pagos p
                INNER JOIN solicitudes s ON p.solicitud_id = s.id
                WHERE s.paciente_id = :pid
                  AND p.estado_id = 10   -- pago pendiente
                  AND s.estado_id = 4    -- solicitud en Pago Pendiente
                ORDER BY p.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':pid' => $pacienteId]);
        $todosPagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Con comprobante subido el pago está "en verificación": no exige acción,
        // solo se informa. Sin comprobante sí requiere acción del paciente.
        $enVerificacion = array_values(array_filter($todosPagos, fn($p) => !empty($p['comprobante'])));
        $pagos          = array_values(array_filter($todosPagos, fn($p) => empty($p['comprobante'])));

        foreach ($enVerificacion as $pago) {
            $alertas[] = [
                'prioridad' => 'info',
                'tipo'      => 'pago_en_verificacion',
                'mensaje'   => sprintf(
                    'Recibimos tu comprobante de $%s (solicitud %s). Un coordinador lo está verificando.',
                    number_format((float)$pago['monto'], 0, ',', '.'),
                    $pago['codigo']
                ),
                'accion'    => null
            ];
        }

        if (count($pagos) === 1) {
            $pago = $pagos[0];
            $alertas[] = [
                'prioridad' => 'high',
                'tipo'      => 'pago_requerido',
                'mensaje'   => sprintf(
                    'Tienes un pago pendiente de $%s (solicitud %s)',
                    number_format((float)$pago['monto'], 0, ',', '.'),
                    $pago['codigo']
                ),
                'accion'    => 'pagos/checkout?id=' . $pago['id']
            ];
        } elseif (count($pagos) > 1) {
            // Agrupar: un solo banner con el total en lugar de apilar duplicados
            $total = array_sum(array_map(fn($p) => (float)$p['monto'], $pagos));
            $alertas[] = [
                'prioridad' => 'high',
                'tipo'      => 'pago_requerido',
                'mensaje'   => sprintf(
                    'Tienes %d pagos pendientes por un total de $%s',
                    count($pagos),
                    number_format($total, 0, ',', '.')
                ),
                'accion'    => 'paciente/solicitudes'
            ];
        }

        // Preparado para inyectar más alertas de Enterprise Module (Ej. Pólizas) en el futuro
        return $alertas;
    }

    /**
     * Obtiene la atención clínica activa con más prioridad.
     * Consolidado con JOIN para evitar N+1
     */
    private function getAtencionActiva(int $pacienteId): array
    {
        // Estados no finalizados: 1=Pendiente, 2=Aceptada, 7=En Curso.
        // Se omiten los estados de pago porque operativamente el paciente solo ve el progreso clínico aqu.
        $sql = "SELECT 
                    s.id as solicitud_id,
                    s.codigo as solicitud_codigo,
                    e.nombre as servicio_nombre,
                    te.id as estado_id,
                    te.nombre as estado_nombre,
                    te.codigo as estado_codigo,
                    te.color as estado_badge,
                    u_prof.nombre as prof_nombre,
                    u_prof.apellido as prof_apellido,
                    (SELECT GROUP_CONCAT(es_tmp.nombre SEPARATOR ', ') 
                     FROM profesional_especialidad pe_tmp 
                     INNER JOIN especialidades es_tmp ON pe_tmp.especialidad_id = es_tmp.id 
                     WHERE pe_tmp.profesional_id = p_prof.id) as prof_especialidad,
                    p_prof.registro_medico as prof_registro,
                    p_prof.calificacion_promedio as prof_calificacion
                FROM solicitudes s
                INNER JOIN especialidades e ON s.especialidad_id = e.id
                INNER JOIN tabla_estados te ON s.estado_id = te.id
                LEFT JOIN profesionales p_prof ON s.profesional_id = p_prof.id
                LEFT JOIN usuarios u_prof ON p_prof.usuario_id = u_prof.id
                WHERE s.paciente_id = :pid
                  AND s.estado_id IN (1, 2, 4, 7, 22, 23)
                ORDER BY s.estado_id DESC, s.id DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':pid' => $pacienteId]);
        $activa = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$activa) {
            return ['existe' => false];
        }

        // Construir Time Line basado en el estado
        $estadoId = (int)$activa['estado_id'];
        $timeline = $this->calculateTimeline($estadoId);

        // ETA solo aplica cuando hay profesional en movimiento/atención (2, 5, 7)
        $etaMinutos = in_array($estadoId, [2, 5, 7], true) ? $this->calculateEta() : null;

        // Próximo paso del paciente cuando la solicitud está en Pago Pendiente:
        // transferir + subir comprobante, o esperar la verificación del coordinador.
        $proximoPaso = null;
        $proximoPasoUrl = null;
        if ($estadoId === 4) {
            $stmtPago = $this->db->prepare(
                "SELECT id, comprobante FROM pagos WHERE solicitud_id = :sid AND estado_id = 10 ORDER BY id DESC LIMIT 1"
            );
            $stmtPago->execute([':sid' => (int)$activa['solicitud_id']]);
            $pagoRow = $stmtPago->fetch(PDO::FETCH_ASSOC);

            if ($pagoRow && !empty($pagoRow['comprobante'])) {
                $proximoPaso = 'Tu comprobante está en verificación. Te avisaremos apenas se confirme el pago.';
            } else {
                $proximoPaso = 'Transfiere el valor del servicio y sube tu comprobante para iniciar la búsqueda de tu profesional.';
                if ($pagoRow) {
                    $proximoPasoUrl = 'pagos/checkout?id=' . (int)$pagoRow['id'];
                }
            }
        }

        return [
            'existe'   => true,
            'id'       => (int)$activa['solicitud_id'],
            'codigo'   => $activa['solicitud_codigo'],
            'servicio' => $activa['servicio_nombre'],
            'estado'   => [
                'codigo' => $activa['estado_codigo'] ?: strtolower(str_replace(' ', '_', $activa['estado_nombre'])),
                'badge'  => $activa['estado_badge'],
                'nombre' => $activa['estado_nombre']
            ],
            'timeline' => [
                'paso_actual'       => $timeline['actual'],
                'total_pasos'       => $timeline['total'],
                'descripcion_corta' => $timeline['desc']
            ],
            'eta_minutos' => $etaMinutos,
            'profesional' => $activa['prof_nombre'] ? [
                'nombre'          => 'Dr. ' . $activa['prof_nombre'] . ' ' . $activa['prof_apellido'],
                'especialidad'    => $activa['prof_especialidad'],
                'registro_medico' => $activa['prof_registro'] ?: 'RM-000',
                'foto_url'        => '/storage/avatars/default.png',
                'calificacion'    => (float)($activa['prof_calificacion'] ?? 5.0)
            ] : null,
            'proximo_paso_paciente' => $proximoPaso,
            'proximo_paso_url'      => $proximoPasoUrl
        ];
    }

    /**
     * Construye las acciones rápidas disponibles
     */
    private function getAccionesRapidas(int $pacienteId): array
    {
        return [
            [
                'icono' => 'plus-circle',
                'label' => 'Nueva Cita',
                'url'   => '/paciente/solicitar'
            ]
        ];
    }

    /**
     * Obtiene el historial reciente del paciente
     */
    private function getHistorialReciente(int $pacienteId): array
    {
        $sql = "SELECT s.id, s.fecha_solicitud as fecha, e.nombre as servicio, te.nombre as estado
                FROM solicitudes s
                INNER JOIN especialidades e ON s.especialidad_id = e.id
                INNER JOIN tabla_estados te ON s.estado_id = te.id
                WHERE s.paciente_id = :pid
                  AND s.estado_id IN (3, 8, 9) -- Rechazada, Completada, Cancelada
                ORDER BY s.fecha_solicitud DESC, s.id DESC
                LIMIT 5";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':pid' => $pacienteId]);
        $historial = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($historial as $h) {
            $result[] = [
                'id'       => (int)$h['id'],
                'fecha'    => $h['fecha'],
                'servicio' => $h['servicio'],
                'estado'   => $h['estado']
            ];
        }

        return $result;
    }

    /**
     * Calcula los badges de notificaciones pendientes (encuestas, docs)
     */
    private function getNotificacionesBadge(int $usuarioId): array
    {
        $encuestasPendientes = 0;
        if ($usuarioId) {
            $sqlE = "SELECT COUNT(*) FROM encuestas WHERE evaluador_usuario_id = :uid AND estado = 'pendiente'";
            $stmtE = $this->db->prepare($sqlE);
            $stmtE->execute([':uid' => $usuarioId]);
            $encuestasPendientes = (int)$stmtE->fetchColumn();
        }

        // Documentos nuevos (Placeholder para Slice 5.4/Documentos)
        $documentosNuevos = 0;

        return [
            'encuestas_pendientes' => $encuestasPendientes,
            'documentos_nuevos'    => $documentosNuevos
        ];
    }

    /**
     * Abstracción temporal para calcular timeline
     */
    private function calculateTimeline(int $estadoId): array
    {
        // Máquina reconciliada (O-1, 05 §2):
        // 4=Pago Pendiente (1/6), 1=Pendiente asignación (1/6),
        // 2=Asignada (2/6), 22=En Camino (3/6), 23=Profesional en Sitio (4/6),
        // 7=En Curso (5/6), 8=Completada (6/6)
        // (Saneado: el antiguo mapeo usaba el estado 5 —Pago Verificado—
        //  como "en camino" por error.)
        $actual = 1;
        $desc = "Buscando profesional";
        if ($estadoId == 4)  { $desc = "Esperando pago del paciente"; }
        if ($estadoId == 2)  { $actual = 2; $desc = "Profesional asignado"; }
        if ($estadoId == 22) { $actual = 3; $desc = "El profesional va en camino"; }
        if ($estadoId == 23) { $actual = 4; $desc = "El profesional llegó"; }
        if ($estadoId == 7)  { $actual = 5; $desc = "Atención en curso"; }
        if ($estadoId == 8)  { $actual = 6; $desc = "Atención finalizada"; }

        return ['actual' => $actual, 'total' => 6, 'desc' => $desc];
    }

    /**
     * Abstracción de manejo de tiempos (Preparado para Time Provider)
     */
    private function calculateEta(): int
    {
        // Placeholder de cálculo de ETA dinámico
        return 15;
    }

    /**
     * Endpoint liviano para polling de estados.
     */
    public function getPollingSnapshot(int $usuarioId): array
    {
        $pacienteId = $this->getInternalPacienteId($usuarioId);
        
        if (!$pacienteId) {
            return [];
        }

        // Consulta ultra liviana para la atención activa
        $sql = "SELECT s.id, te.codigo, te.nombre 
                FROM solicitudes s 
                INNER JOIN tabla_estados te ON s.estado_id = te.id 
                WHERE s.paciente_id = :pid AND s.estado_id IN (1, 2, 4, 7, 22, 23) 
                ORDER BY s.estado_id DESC, s.id DESC LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':pid' => $pacienteId]);
        $activa = $stmt->fetch(PDO::FETCH_ASSOC);

        // Consulta de alertas liviana
        $sqlAlertas = "SELECT COUNT(*) FROM pagos p 
                       INNER JOIN solicitudes s ON p.solicitud_id = s.id 
                       WHERE s.paciente_id = :pid AND p.estado_id = 10";
        $stmtA = $this->db->prepare($sqlAlertas);
        $stmtA->execute([':pid' => $pacienteId]);
        $alertasCount = (int)$stmtA->fetchColumn();

        $etaMinutos = $activa ? $this->calculateEta() : null;
        $estadoCodigo = null;

        if ($activa) {
            $estadoCodigo = $activa['codigo'] ?: strtolower(str_replace(' ', '_', $activa['nombre']));
        }

        return [
            'atencion_activa_id'     => $activa ? (int)$activa['id'] : null,
            'estado_actual_codigo'   => $estadoCodigo,
            'eta_minutos'            => $etaMinutos,
            'alertas_globales_count' => $alertasCount
        ];
    }

    /**
     * Contrato vacío por defecto
     */
    private function getEmptyContract(): array
    {
        return [
            'paciente'             => ['nombre_corto' => 'Invitado', 'id_hash' => '0000'],
            'alertas_globales'     => [],
            'atencion_activa'      => ['existe' => false],
            'acciones_rapidas'     => [],
            'historial_reciente'   => [],
            'notificaciones_badge' => ['encuestas_pendientes' => 0, 'documentos_nuevos' => 0]
        ];
    }
}
