<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — TM-1: Telemedicina, sala gestionada (dominio 07 §4)
 * ============================================================
 * Sala POR SESIÓN con enlace único — nunca el enlace personal fijo
 * del profesional. Reglas duras:
 *
 *   1. Todo tras el flag `telemedicine.enabled` (un flag nunca
 *      salta el RBAC: además rigen los permisos telemedicine.*).
 *   2. Ninguna sesión sin cita virtual válida, asignada y pagada
 *      (estado 2 — las compuertas de 05/06 ya corrieron).
 *   3. COMPUERTA DE CONSENTIMIENTO (07 §4.5.2): sin consentimiento
 *      de telemedicina ACEPTADO (04 C-5) la sala no se crea.
 *   4. Finalizar la sesión NO cierra la cita — el cierre operativo
 *      sigue siendo la firma de la evolución (04). Una sesión
 *      fallida se resuelve por el circuito de no-show (05 §7).
 *   5. El coordinador monitorea metadatos (estados, presencia,
 *      conexiones) — jamás contenido de la consulta.
 *   6. Grabación OFF por defecto (TM-3 la habilitará con doble
 *      consentimiento).
 */
class TelemedicinaService
{
    public const ESTADOS = [
        'sala_creada'            => 'Sala creada',
        'esperando_paciente'     => 'Esperando al paciente',
        'esperando_profesional'  => 'Esperando al profesional',
        'en_curso'               => 'En curso',
        'finalizada'             => 'Finalizada',
        'fallida'                => 'Fallida',
        'cancelada'              => 'Cancelada',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Flag maestro TM-1. */
    public function habilitado(): bool
    {
        return (new FeatureFlagService())->isEnabled('telemedicine.enabled');
    }

    // ================================================================
    // Creación de sala (cron T-día o coordinador bajo demanda)
    // ================================================================

    /**
     * Crea la sala de una cita virtual. Compuertas: flag, modalidad
     * Virtual, estado 2 (asignada = pagada y con profesional) y
     * consentimiento de telemedicina aceptado. 1:1 con la solicitud.
     */
    public function crearSala(int $solicitudId, ?int $actorId = null): array
    {
        if (!$this->habilitado()) {
            return $this->fallo('La telemedicina no está habilitada.', 'FLAG_OFF');
        }

        $stmt = $this->db->prepare(
            "SELECT s.id, s.codigo, s.estado_id, s.fecha_solicitud, s.hora_inicio,
                    s.modalidad_id, m.nombre AS modalidad,
                    pac.usuario_id AS paciente_usuario_id,
                    pro.usuario_id AS profesional_usuario_id
             FROM solicitudes s
             INNER JOIN modalidades m ON s.modalidad_id = m.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             LEFT JOIN profesionales pro ON s.profesional_id = pro.id
             WHERE s.id = :id"
        );
        $stmt->execute([':id' => $solicitudId]);
        $sol = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$sol) {
            return $this->fallo('La solicitud no existe.');
        }
        if (mb_strtolower((string)$sol['modalidad']) !== 'virtual') {
            return $this->fallo('Solo las citas virtuales tienen sala de telemedicina.');
        }
        if ((int)$sol['estado_id'] !== 2 || !$sol['profesional_usuario_id']) {
            return $this->fallo('La sala solo se crea para citas asignadas y pagadas (compuertas 05/06).', 'NOT_ASSIGNED');
        }

        $existente = $this->porSolicitud($solicitudId);
        if ($existente && !in_array($existente['estado'], ['cancelada'], true)) {
            return $this->fallo("Esta cita ya tiene su sala ({$existente['codigo']}) — el enlace es único por sesión.", 'ALREADY_EXISTS');
        }

        // COMPUERTA: consentimiento de telemedicina aceptado (C-5)
        $stmt = $this->db->prepare(
            "SELECT id FROM consentimientos_clinicos
             WHERE solicitud_id = :sid AND tipo = 'telemedicina' AND estado = 'aceptado'
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([':sid' => $solicitudId]);
        $consentimientoId = $stmt->fetchColumn();
        if (!$consentimientoId) {
            return $this->fallo('Sin consentimiento de telemedicina firmado la sala no se crea. Puede firmarse hasta antes de entrar.', 'CONSENT_REQUIRED');
        }

        $token = bin2hex(random_bytes(16));
        $salaId = 'vitahome-' . strtolower(str_replace('-', '', $sol['codigo'])) . '-' . substr($token, 0, 8);

        try {
            $this->db->prepare(
                "INSERT INTO sesiones_telemedicina
                    (solicitud_id, consentimiento_id, proveedor, sala_id, enlace_token, creada_por)
                 VALUES (:sid, :cid, 'jitsi', :sala, :token, :actor)"
            )->execute([
                ':sid' => $solicitudId, ':cid' => (int)$consentimientoId,
                ':sala' => $salaId, ':token' => $token, ':actor' => $actorId,
            ]);
            $sesionId = (int)$this->db->lastInsertId();
            $codigo = 'TMS-' . str_pad((string)$sesionId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE sesiones_telemedicina SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $sesionId]);
        } catch (\Exception $e) {
            error_log('TelemedicinaService::crearSala: ' . $e->getMessage());
            return $this->fallo('Error interno al crear la sala.');
        }

        (new Auditoria())->log($actorId, 'crear_sala_telemedicina', 'sesiones_telemedicina', $sesionId,
            null, ['codigo' => $codigo, 'solicitud' => $sol['codigo'], 'sala' => $salaId],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        // Enlaces enviados a AMBAS partes (siempre a la sala gestionada, jamás enlace fijo)
        $notif = new NotificationService();
        $url = 'telemedicina/sesion?id=' . $sesionId;
        $cuando = date('d/m/Y', strtotime((string)$sol['fecha_solicitud'])) . ' ' . substr((string)$sol['hora_inicio'], 0, 5);
        $notif->notificar((int)$sol['paciente_usuario_id'], 'telemedicina_sala',
            'Tu consulta virtual está lista',
            "La sala de tu cita {$sol['codigo']} ({$cuando}) ya está creada. Entra desde aquí a la hora de la cita.", $url);
        $notif->notificar((int)$sol['profesional_usuario_id'], 'telemedicina_sala',
            'Sala de consulta virtual creada',
            "La sala de la cita {$sol['codigo']} ({$cuando}) está lista. Entra desde aquí para atender.", $url);

        \Core\EventBus::dispatch('TelemedicineSessionCreated', [
            'sesion_id' => $sesionId, 'solicitud_id' => $solicitudId,
        ]);

        return $this->ok("Sala {$codigo} creada con enlace único. Ambas partes fueron notificadas.",
            ['sesion_id' => $sesionId, 'codigo' => $codigo]);
    }

    // ================================================================
    // Consulta
    // ================================================================

    public function porSolicitud(int $solicitudId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM sesiones_telemedicina WHERE solicitud_id = :id ORDER BY id DESC LIMIT 1");
        $stmt->execute([':id' => $solicitudId]);
        $s = $stmt->fetch(PDO::FETCH_ASSOC);
        return $s ?: null;
    }

    /**
     * Sesión con contexto y validación de pertenencia: solo el
     * paciente dueño, el profesional asignado o un rol con
     * telemedicine.monitor.
     */
    public function sesionParaUsuario(int $sesionId, int $usuarioId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT st.*, s.codigo AS solicitud_codigo, s.fecha_solicitud, s.hora_inicio, s.hora_fin,
                    s.estado_id AS solicitud_estado,
                    pac.usuario_id AS paciente_usuario_id,
                    pro.usuario_id AS profesional_usuario_id,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                    e.nombre AS especialidad
             FROM sesiones_telemedicina st
             INNER JOIN solicitudes s ON st.solicitud_id = s.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             LEFT JOIN profesionales pro ON s.profesional_id = pro.id
             LEFT JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             LEFT JOIN especialidades e ON s.especialidad_id = e.id
             WHERE st.id = :id"
        );
        $stmt->execute([':id' => $sesionId]);
        $sesion = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sesion) {
            return null;
        }

        $esPaciente = (int)$sesion['paciente_usuario_id'] === $usuarioId;
        $esProfesional = (int)$sesion['profesional_usuario_id'] === $usuarioId;
        if (!$esPaciente && !$esProfesional
            && !(new AuthorizationService())->can($usuarioId, 'telemedicine.monitor')) {
            return null;
        }

        $sesion['rol_en_sesion'] = $esPaciente ? 'paciente' : ($esProfesional ? 'profesional' : 'monitor');
        $sesion['enlace_sala'] = $this->enlaceSala($sesion);
        return $sesion;
    }

    /** Enlace externo de la sala gestionada (TM-1: proveedor simple). */
    private function enlaceSala(array $sesion): string
    {
        return 'https://meet.jit.si/' . $sesion['sala_id'];
    }

    /** Tablero del coordinador: metadatos del día, jamás contenido. */
    public function tablero(?string $fecha = null): array
    {
        $fecha = $fecha ?: date('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT st.id, st.codigo, st.estado, st.paciente_presente, st.profesional_presente,
                    st.iniciada_en, st.finalizada_en, st.motivo_fallo, st.calidad_puntuacion,
                    s.codigo AS solicitud_codigo, s.fecha_solicitud, s.hora_inicio, s.hora_fin,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                    (SELECT COUNT(*) FROM sesion_conexiones c WHERE c.sesion_id = st.id) AS conexiones
             FROM sesiones_telemedicina st
             INNER JOIN solicitudes s ON st.solicitud_id = s.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             LEFT JOIN profesionales pro ON s.profesional_id = pro.id
             LEFT JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             WHERE s.fecha_solicitud = :fecha
             ORDER BY s.hora_inicio, st.id"
        );
        $stmt->execute([':fecha' => $fecha]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Citas virtuales asignadas de una fecha SIN sala (para cron/tablero). */
    public function citasVirtualesSinSala(?string $fecha = null): array
    {
        $fecha = $fecha ?: date('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT s.id, s.codigo, s.hora_inicio,
                    CONCAT(u.nombre, ' ', u.apellido) AS paciente,
                    (SELECT COUNT(*) FROM consentimientos_clinicos cc
                     WHERE cc.solicitud_id = s.id AND cc.tipo = 'telemedicina' AND cc.estado = 'aceptado') AS con_consentimiento
             FROM solicitudes s
             INNER JOIN modalidades m ON s.modalidad_id = m.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u ON pac.usuario_id = u.id
             WHERE m.nombre = 'Virtual' AND s.estado_id = 2 AND s.fecha_solicitud = :fecha
               AND NOT EXISTS (SELECT 1 FROM sesiones_telemedicina st
                               WHERE st.solicitud_id = s.id AND st.estado <> 'cancelada')
             ORDER BY s.hora_inicio"
        );
        $stmt->execute([':fecha' => $fecha]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // Entrada / salida / cierre
    // ================================================================

    /**
     * Registra la entrada de una parte y avanza el estado. Al estar
     * AMBAS presentes la sesión pasa a en_curso y se sincroniza con
     * la máquina operativa (inicia la atención si corresponde).
     */
    public function registrarEntrada(int $sesionId, int $usuarioId, string $ip, ?string $userAgent): array
    {
        $sesion = $this->sesionParaUsuario($sesionId, $usuarioId);
        if (!$sesion || $sesion['rol_en_sesion'] === 'monitor') {
            return $this->fallo('Solo el paciente o el profesional de la cita entran a la sala.');
        }
        if (in_array($sesion['estado'], ['finalizada', 'fallida', 'cancelada'], true)) {
            return $this->fallo('Esta sesión ya terminó (' . self::ESTADOS[$sesion['estado']] . ').');
        }

        $rol = $sesion['rol_en_sesion'];
        $this->db->prepare(
            "INSERT INTO sesion_conexiones (sesion_id, usuario_id, rol_en_sesion, evento, ip, user_agent)
             VALUES (:sid, :uid, :rol, 'entra', :ip, :ua)"
        )->execute([':sid' => $sesionId, ':uid' => $usuarioId, ':rol' => $rol,
                    ':ip' => $ip, ':ua' => $userAgent ? mb_substr($userAgent, 0, 300) : null]);

        $campo = $rol === 'paciente' ? 'paciente_presente' : 'profesional_presente';
        $this->db->prepare("UPDATE sesiones_telemedicina SET {$campo} = 1 WHERE id = :id")
            ->execute([':id' => $sesionId]);

        $fila = $this->db->query("SELECT paciente_presente, profesional_presente, estado FROM sesiones_telemedicina WHERE id = {$sesionId}")
            ->fetch(PDO::FETCH_ASSOC);
        $ambos = (int)$fila['paciente_presente'] === 1 && (int)$fila['profesional_presente'] === 1;

        if ($ambos && $fila['estado'] !== 'en_curso') {
            $this->db->prepare(
                "UPDATE sesiones_telemedicina SET estado = 'en_curso', iniciada_en = COALESCE(iniciada_en, NOW()) WHERE id = :id"
            )->execute([':id' => $sesionId]);
            \Core\EventBus::dispatch('SessionStarted', ['sesion_id' => $sesionId]);

            // Sincronía con 05/04: la sesión efectiva abre la atención
            // (si la fecha lo permite; si no, el profesional la abre luego)
            if ((int)$sesion['solicitud_estado'] === 2) {
                try {
                    $r = (new ProfesionalService())->iniciarAtencion((int)$sesion['solicitud_id'], (int)$sesion['profesional_usuario_id']);
                    if (!empty($r['success'])) {
                        $atencionId = (int)$this->db->query(
                            "SELECT id FROM atenciones WHERE solicitud_id = " . (int)$sesion['solicitud_id'] . " ORDER BY id DESC LIMIT 1"
                        )->fetchColumn();
                        if ($atencionId) {
                            $this->db->prepare("UPDATE sesiones_telemedicina SET atencion_id = :a WHERE id = :id")
                                ->execute([':a' => $atencionId, ':id' => $sesionId]);
                        }
                    }
                } catch (\Exception $e) {
                    error_log('TelemedicinaService: iniciarAtencion en sincronía: ' . $e->getMessage());
                }
            }
        } elseif (!$ambos && $fila['estado'] === 'sala_creada') {
            $nuevo = $rol === 'paciente' ? 'esperando_profesional' : 'esperando_paciente';
            $this->db->prepare("UPDATE sesiones_telemedicina SET estado = :e WHERE id = :id AND estado = 'sala_creada'")
                ->execute([':e' => $nuevo, ':id' => $sesionId]);
        }

        \Core\EventBus::dispatch($rol === 'paciente' ? 'PatientJoined' : 'ProfessionalJoined', ['sesion_id' => $sesionId]);

        return $this->ok('Entrada registrada. Abre la sala con el enlace de la sesión.', ['rol' => $rol]);
    }

    /** Registra la salida de una parte (presencia off). */
    public function registrarSalida(int $sesionId, int $usuarioId, string $ip): array
    {
        $sesion = $this->sesionParaUsuario($sesionId, $usuarioId);
        if (!$sesion || $sesion['rol_en_sesion'] === 'monitor') {
            return $this->fallo('Solo las partes de la cita salen de la sala.');
        }

        $rol = $sesion['rol_en_sesion'];
        $this->db->prepare(
            "INSERT INTO sesion_conexiones (sesion_id, usuario_id, rol_en_sesion, evento, ip)
             VALUES (:sid, :uid, :rol, 'sale', :ip)"
        )->execute([':sid' => $sesionId, ':uid' => $usuarioId, ':rol' => $rol, ':ip' => $ip]);

        $campo = $rol === 'paciente' ? 'paciente_presente' : 'profesional_presente';
        $this->db->prepare("UPDATE sesiones_telemedicina SET {$campo} = 0 WHERE id = :id")
            ->execute([':id' => $sesionId]);

        return $this->ok('Salida registrada.');
    }

    /**
     * El profesional finaliza la sesión (telemedicine.host). NO cierra
     * la cita: el cierre operativo sigue siendo la firma (04).
     */
    public function finalizar(int $sesionId, int $usuarioId, ?int $calidad = null): array
    {
        $sesion = $this->sesionParaUsuario($sesionId, $usuarioId);
        if (!$sesion || $sesion['rol_en_sesion'] !== 'profesional') {
            return $this->fallo('Solo el profesional de la cita finaliza la sesión.');
        }
        if (!in_array($sesion['estado'], ['en_curso', 'esperando_paciente', 'esperando_profesional'], true)) {
            return $this->fallo('La sesión no está activa.');
        }

        $calidad = ($calidad !== null && $calidad >= 1 && $calidad <= 5) ? $calidad : null;
        $this->db->prepare(
            "UPDATE sesiones_telemedicina
             SET estado = 'finalizada', finalizada_en = NOW(),
                 paciente_presente = 0, profesional_presente = 0, calidad_puntuacion = :cal
             WHERE id = :id"
        )->execute([':cal' => $calidad, ':id' => $sesionId]);

        \Core\EventBus::dispatch('SessionEnded', ['sesion_id' => $sesionId]);

        return $this->ok('Sesión finalizada. Recuerda: la cita se cierra con la firma de la evolución clínica.');
    }

    /**
     * Coordinador marca la sesión como fallida (nadie conectó / caída
     * técnica). Se resuelve por el circuito de no-show (05 §7).
     */
    public function marcarFallida(int $sesionId, int $actorId, string $motivo): array
    {
        if (!(new AuthorizationService())->can($actorId, 'telemedicine.resolve_incidents')) {
            return $this->fallo('No tienes permiso para resolver incidencias de telemedicina.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            return $this->fallo('Describe el fallo (mínimo 10 caracteres).');
        }

        $stmt = $this->db->prepare("SELECT id, codigo, estado FROM sesiones_telemedicina WHERE id = :id");
        $stmt->execute([':id' => $sesionId]);
        $sesion = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sesion) {
            return $this->fallo('La sesión no existe.');
        }
        if (in_array($sesion['estado'], ['finalizada', 'fallida', 'cancelada'], true)) {
            return $this->fallo('Esta sesión ya terminó.');
        }

        $this->db->prepare(
            "UPDATE sesiones_telemedicina
             SET estado = 'fallida', motivo_fallo = :motivo, finalizada_en = NOW(),
                 paciente_presente = 0, profesional_presente = 0
             WHERE id = :id"
        )->execute([':motivo' => mb_substr($motivo, 0, 255), ':id' => $sesionId]);

        (new Auditoria())->log($actorId, 'sesion_telemedicina_fallida', 'sesiones_telemedicina', $sesionId,
            ['estado' => $sesion['estado']], ['estado' => 'fallida', 'motivo' => $motivo],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch('ConnectionFailed', ['sesion_id' => $sesionId, 'motivo' => $motivo]);

        return $this->ok("Sesión {$sesion['codigo']} marcada como fallida. Resuélvela por el circuito de no-show con motivo técnico.");
    }

    /**
     * Cron: crea salas del día para citas virtuales con consentimiento
     * y cancela sesiones de citas que ya no siguen (canceladas).
     *
     * @return array{creadas:int, sin_consentimiento:int, canceladas:int}
     */
    public function sincronizarSalasDelDia(): array
    {
        $creadas = 0;
        $sinConsentimiento = 0;

        foreach ($this->citasVirtualesSinSala() as $cita) {
            if ((int)$cita['con_consentimiento'] === 0) {
                $sinConsentimiento++;
                continue;
            }
            $r = $this->crearSala((int)$cita['id'], null);
            if ($r['success']) {
                $creadas++;
            }
        }

        // Citas canceladas (9) o no-show (24) → sesión cancelada
        $canceladas = $this->db->exec(
            "UPDATE sesiones_telemedicina st
             INNER JOIN solicitudes s ON st.solicitud_id = s.id
             SET st.estado = 'cancelada', st.paciente_presente = 0, st.profesional_presente = 0
             WHERE s.estado_id IN (9, 24)
               AND st.estado IN ('sala_creada','esperando_paciente','esperando_profesional')"
        );

        return ['creadas' => $creadas, 'sin_consentimiento' => $sinConsentimiento, 'canceladas' => (int)$canceladas];
    }

    /** Conexiones de una sesión (para el tablero/detalle). */
    public function conexiones(int $sesionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.rol_en_sesion, c.evento, c.momento, CONCAT(u.nombre, ' ', u.apellido) AS quien
             FROM sesion_conexiones c
             INNER JOIN usuarios u ON c.usuario_id = u.id
             WHERE c.sesion_id = :id ORDER BY c.id"
        );
        $stmt->execute([':id' => $sesionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data];
    }

    private function fallo(string $mensaje, ?string $code = null): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null,
                'errors' => $code ? ['code' => $code] : null];
    }
}
