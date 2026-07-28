<?php

namespace App\Models;

class Solicitud extends BaseModel
{

    /**
     * Genera un código único para la solicitud (Ej. VH-20260623-1025)
     */
    public function generateCodigo(): string
    {
        $prefix = 'VH-' . date('Ymd') . '-';
        
        $sql = "SELECT `codigo` FROM `solicitudes` 
                WHERE `codigo` LIKE :prefix 
                ORDER BY `id` DESC LIMIT 1";
                
        $last = $this->queryOne($sql, [':prefix' => $prefix . '%']);
        
        if ($last) {
            $parts = explode('-', $last['codigo']);
            $correlative = (int)end($parts);
            $newCorrelative = $correlative + 1;
        } else {
            $newCorrelative = 1000;
        }
        
        return $prefix . str_pad((string)$newCorrelative, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Crea una nueva solicitud en BD
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO `solicitudes` (
                    `codigo`, `paciente_id`, `beneficiario_id`, `profesional_id`,
                    `especialidad_id`, `direccion_id`, `modalidad_id`, `fecha_solicitud`,
                    `hora_inicio`, `hora_fin`, `motivo_consulta`, `estado_id`,
                    `tarifa`, `honorario_profesional`, `margen_vitahome`, `notas_paciente`
                ) VALUES (
                    :codigo, :paciente_id, :beneficiario_id, :profesional_id,
                    :especialidad_id, :direccion_id, :modalidad_id, :fecha_solicitud,
                    :hora_inicio, :hora_fin, :motivo_consulta, :estado_id,
                    :tarifa, :honorario_profesional, :margen_vitahome, :notas_paciente
                )';

        $this->execute($sql, [
            ':codigo'          => $data['codigo'],
            ':paciente_id'     => $data['paciente_id'],
            ':beneficiario_id' => $data['beneficiario_id'] ?? null,
            ':profesional_id'  => $data['profesional_id'],
            ':especialidad_id' => $data['especialidad_id'],
            ':direccion_id'    => $data['direccion_id'] ?? null,
            ':modalidad_id'    => $data['modalidad_id'],
            ':fecha_solicitud' => $data['fecha_solicitud'],
            ':hora_inicio'     => $data['hora_inicio'],
            ':hora_fin'        => $data['hora_fin'],
            ':motivo_consulta' => $data['motivo_consulta'] ?? null,
            ':estado_id'       => $data['estado_id'],
            ':tarifa'          => $data['tarifa'],
            ':honorario_profesional' => $data['honorario_profesional'] ?? 0,
            ':margen_vitahome'       => $data['margen_vitahome'] ?? 0,
            ':notas_paciente'  => $data['notas_paciente'] ?? null
        ]);

        return $this->lastInsertId();
    }

    /**
     * Inserta un registro en el historial de estados de la solicitud
     */
    public function logEstado(array $data): int
    {
        $sql = 'INSERT INTO `solicitud_estados` (
                    `solicitud_id`, `estado_anterior_id`, `estado_nuevo_id`,
                    `cambiado_por`, `motivo`, `comentario_interno`, `ip`
                ) VALUES (
                    :solicitud_id, :estado_anterior_id, :estado_nuevo_id,
                    :cambiado_por, :motivo, :comentario_interno, :ip
                )';

        $this->execute($sql, [
            ':solicitud_id'       => $data['solicitud_id'],
            ':estado_anterior_id' => $data['estado_anterior_id'] ?? null,
            ':estado_nuevo_id'    => $data['estado_nuevo_id'],
            // 0 = Sistema: la FK exige un usuario existente o NULL
            ':cambiado_por'       => (empty($data['cambiado_por']) || (int)$data['cambiado_por'] <= 0) ? null : (int)$data['cambiado_por'],
            ':motivo'             => $data['motivo'] ?? null,
            ':comentario_interno' => $data['comentario_interno'] ?? null,
            ':ip'                 => $data['ip'] ?? null
        ]);

        return $this->lastInsertId();
    }

    /**
     * Obtiene el listado de solicitudes de un paciente
     */
    public function findAllByPaciente(int $pacienteId): array
    {
        $sql = "SELECT 
                    s.id, s.codigo, s.fecha_solicitud as fecha, s.hora_inicio as hora, s.tarifa as valor_total,
                    e.nombre as especialidad, 
                    m.nombre as modalidad, 
                    CONCAT(u.nombre, ' ', u.apellido) as profesional,
                    te.nombre as estado,
                    te.codigo as estado_codigo,
                    s.fecha_actualizacion as ultima_actualizacion,
                    (SELECT COALESCE(SUM(p.monto), 0) FROM pagos p WHERE p.solicitud_id = s.id AND p.estado_id = 11) as valor_pagado
                FROM solicitudes s
                INNER JOIN especialidades e ON s.especialidad_id = e.id
                INNER JOIN modalidades m ON s.modalidad_id = m.id
                LEFT JOIN profesionales pr ON s.profesional_id = pr.id
                LEFT JOIN usuarios u ON pr.usuario_id = u.id
                INNER JOIN tabla_estados te ON s.estado_id = te.id
                WHERE s.paciente_id = :paciente_id
                ORDER BY s.fecha_solicitud DESC, s.hora_inicio DESC";

        return $this->query($sql, [':paciente_id' => $pacienteId]);
    }

    /**
     * Obtiene el detalle de una solicitud garantizando que pertenece al paciente
     */
    public function findDetalleByIdAndPaciente(int $id, int $pacienteId): ?array
    {
        $sql = "SELECT
                    s.*,
                    s.tarifa as valor_total,
                    e.nombre as especialidad,
                    m.nombre as modalidad,
                    CONCAT(u.nombre, ' ', u.apellido) as profesional,
                    te.nombre as estado,
                    te.codigo as estado_codigo,
                    s.fecha_actualizacion as ultima_actualizacion,
                    (SELECT COALESCE(SUM(p.monto), 0) FROM pagos p WHERE p.solicitud_id = s.id AND p.estado_id = 11) as valor_pagado
                FROM solicitudes s
                INNER JOIN especialidades e ON s.especialidad_id = e.id
                INNER JOIN modalidades m ON s.modalidad_id = m.id
                LEFT JOIN profesionales pr ON s.profesional_id = pr.id
                LEFT JOIN usuarios u ON pr.usuario_id = u.id
                INNER JOIN tabla_estados te ON s.estado_id = te.id
                WHERE s.id = :id AND s.paciente_id = :paciente_id
                LIMIT 1";

        return $this->queryOne($sql, [':id' => $id, ':paciente_id' => $pacienteId]);
    }

    /**
     * Obtiene el historial completo de estados de una solicitud
     */
    public function getHistorialEstados(int $solicitudId): array
    {
        $sql = "SELECT 
                    se.id, se.motivo, se.fecha_creacion,
                    te_nuevo.nombre as estado_nuevo, te_nuevo.color as color_nuevo,
                    te_anterior.nombre as estado_anterior,
                    CONCAT(u.nombre, ' ', u.apellido) as cambiado_por_nombre
                FROM solicitud_estados se
                INNER JOIN tabla_estados te_nuevo ON se.estado_nuevo_id = te_nuevo.id
                LEFT JOIN tabla_estados te_anterior ON se.estado_anterior_id = te_anterior.id
                LEFT JOIN usuarios u ON se.cambiado_por = u.id
                WHERE se.solicitud_id = :solicitud_id
                ORDER BY se.fecha_creacion ASC";

        return $this->query($sql, [':solicitud_id' => $solicitudId]);
    }

    /**
     * Dashboard: Cuenta las solicitudes que tienen pagos pendientes de validación
     */
    public function countPagosPendientes(): int
    {
        $sql = "SELECT COUNT(DISTINCT s.id) as total 
                FROM solicitudes s
                INNER JOIN pagos p ON s.id = p.solicitud_id
                WHERE p.estado_id = 10"; // 10 = pago pendiente
        $res = $this->queryOne($sql);
        return (int)($res['total'] ?? 0);
    }

    /**
     * Dashboard: Cuenta las solicitudes pendientes de asignación o fallidas
     */
    public function countPendientesAsignacion(): int
    {
        // 1 = pendiente, 3 = rechazada (fallo asignacion)
        $sql = "SELECT COUNT(*) as total FROM solicitudes WHERE estado_id IN (1, 3)";
        $res = $this->queryOne($sql);
        return (int)($res['total'] ?? 0);
    }

    /**
     * Dashboard: Profesionales atendiendo
     */
    public function countProfesionalesAtendiendo(): int
    {
        // 7 = en_curso
        $sql = "SELECT COUNT(DISTINCT profesional_id) as total FROM solicitudes WHERE estado_id = 7";
        $res = $this->queryOne($sql);
        return (int)($res['total'] ?? 0);
    }

    /**
     * Dashboard: Servicios agendados para hoy
     */
    public function countServiciosDelDia(): int
    {
        $sql = "SELECT COUNT(*) as total FROM solicitudes WHERE DATE(hora_inicio) = CURDATE()";
        $res = $this->queryOne($sql);
        return (int)($res['total'] ?? 0);
    }

    /**
     * Bandeja del Coordinador: Lista solicitudes que requieren atención
     */
    public function findBandejaCoordinador(): array
    {
        $sql = "SELECT
                    s.id, s.codigo, s.fecha_solicitud, s.hora_inicio, s.tarifa as valor_total,
                    s.prioridad,
                    e.nombre as especialidad,
                    m.nombre as modalidad,
                    CONCAT(u.nombre, ' ', u.apellido) as profesional,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) as paciente_nombre,
                    te.nombre as estado,
                    te.codigo as estado_codigo,
                    s.fecha_actualizacion as ultima_actualizacion,
                    (SELECT MAX(se.fecha_creacion) FROM solicitud_estados se
                     WHERE se.solicitud_id = s.id AND se.estado_nuevo_id = 1) as pendiente_desde,
                    (SELECT COALESCE(SUM(p.monto), 0) FROM pagos p WHERE p.solicitud_id = s.id AND p.estado_id = 11) as valor_pagado,
                    (SELECT p2.estado_id FROM pagos p2 WHERE p2.solicitud_id = s.id ORDER BY p2.id DESC LIMIT 1) as pago_estado_id,
                    (SELECT te2.nombre FROM pagos p2
                        INNER JOIN tabla_estados te2 ON p2.estado_id = te2.id
                        WHERE p2.solicitud_id = s.id ORDER BY p2.id DESC LIMIT 1) as estado_pago,
                    (SELECT p3.id FROM pagos p3 WHERE p3.solicitud_id = s.id ORDER BY p3.id DESC LIMIT 1) as pago_id,
                    (SELECT p3.monto FROM pagos p3 WHERE p3.solicitud_id = s.id ORDER BY p3.id DESC LIMIT 1) as pago_monto,
                    (SELECT p3.referencia_pago FROM pagos p3 WHERE p3.solicitud_id = s.id ORDER BY p3.id DESC LIMIT 1) as pago_referencia,
                    (SELECT p3.comprobante FROM pagos p3 WHERE p3.solicitud_id = s.id ORDER BY p3.id DESC LIMIT 1) as pago_comprobante,
                    (SELECT p3.mime_type_comprobante FROM pagos p3 WHERE p3.solicitud_id = s.id ORDER BY p3.id DESC LIMIT 1) as pago_comprobante_mime,
                    (SELECT p3.fecha_actualizacion FROM pagos p3 WHERE p3.solicitud_id = s.id ORDER BY p3.id DESC LIMIT 1) as pago_actualizado_en
                FROM solicitudes s
                LEFT JOIN especialidades e ON s.especialidad_id = e.id
                LEFT JOIN modalidades m ON s.modalidad_id = m.id
                LEFT JOIN profesionales pr ON s.profesional_id = pr.id
                LEFT JOIN usuarios u ON pr.usuario_id = u.id
                INNER JOIN pacientes pac ON s.paciente_id = pac.id
                INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
                INNER JOIN tabla_estados te ON s.estado_id = te.id
                WHERE s.estado_id IN (1, 3)
                   OR EXISTS (SELECT 1 FROM pagos p WHERE p.solicitud_id = s.id AND p.estado_id = 10)
                ORDER BY s.fecha_actualizacion DESC";

        return $this->query($sql);
    }

    /**
     * Actualiza el estado de una solicitud
     */
    public function updateEstado(int $solicitudId, int $nuevoEstadoId): void
    {
        $sql = "UPDATE solicitudes SET estado_id = :estado_id WHERE id = :id";
        $this->execute($sql, [':estado_id' => $nuevoEstadoId, ':id' => $solicitudId]);
    }
    
    /**
     * Reasigna profesional
     */
    public function updateProfesional(int $solicitudId, ?int $profesionalId): void
    {
        $sql = "UPDATE solicitudes SET profesional_id = :profesional_id WHERE id = :id";
        $this->execute($sql, [':profesional_id' => $profesionalId, ':id' => $solicitudId]);
    }

    /**
     * Agenda del profesional: Hoy
     * Retorna solicitudes asignadas al profesional para el día actual.
     * Estados: 2 (Aceptada), 7 (En Curso), 8 (Completada/Finalizada).
     */
    public function findAgendaHoy(int $profesionalId): array
    {
        $sql = "
            SELECT 
                s.id, s.codigo, s.fecha_solicitud, s.hora_inicio, s.hora_fin,
                e.nombre AS especialidad,
                m.nombre AS modalidad,
                est.nombre AS estado,
                CONCAT(u.nombre, ' ', u.apellido) AS paciente_nombre,
                d.direccion,
                c.nombre AS ciudad, d.barrio AS comuna_barrio
            FROM solicitudes s
            INNER JOIN pacientes p ON s.paciente_id = p.id
            INNER JOIN usuarios u ON p.usuario_id = u.id
            INNER JOIN especialidades e ON s.especialidad_id = e.id
            INNER JOIN modalidades m ON s.modalidad_id = m.id
            INNER JOIN tabla_estados est ON s.estado_id = est.id
            LEFT JOIN direcciones d ON s.direccion_id = d.id
            LEFT JOIN ciudades c ON d.ciudad_id = c.id
            WHERE s.profesional_id = :profesional_id
              AND s.estado_id IN (2, 7, 8, 22, 23)
              AND s.fecha_solicitud = CURDATE()
            ORDER BY 
                s.fecha_solicitud ASC, 
                s.hora_inicio ASC,
                CASE 
                    WHEN LOWER(m.nombre) LIKE '%domicilio%' THEN 1
                    WHEN LOWER(m.nombre) LIKE '%virtual%' THEN 2
                    WHEN LOWER(m.nombre) LIKE '%consultorio%' THEN 3
                    ELSE 4
                END ASC
        ";

        return $this->query($sql, [':profesional_id' => $profesionalId]);
    }

    /**
     * Agenda del profesional: Próximos
     * Retorna solicitudes asignadas al profesional para fechas futuras.
     */
    public function findAgendaProximos(int $profesionalId): array
    {
        $sql = "
            SELECT 
                s.id, s.codigo, s.fecha_solicitud, s.hora_inicio, s.hora_fin,
                e.nombre AS especialidad,
                m.nombre AS modalidad,
                est.nombre AS estado,
                CONCAT(u.nombre, ' ', u.apellido) AS paciente_nombre,
                d.direccion,
                c.nombre AS ciudad, d.barrio AS comuna_barrio
            FROM solicitudes s
            INNER JOIN pacientes p ON s.paciente_id = p.id
            INNER JOIN usuarios u ON p.usuario_id = u.id
            INNER JOIN especialidades e ON s.especialidad_id = e.id
            INNER JOIN modalidades m ON s.modalidad_id = m.id
            INNER JOIN tabla_estados est ON s.estado_id = est.id
            LEFT JOIN direcciones d ON s.direccion_id = d.id
            LEFT JOIN ciudades c ON d.ciudad_id = c.id
            WHERE s.profesional_id = :profesional_id
              AND s.estado_id IN (2, 7, 22, 23)
              AND s.fecha_solicitud > CURDATE()
            ORDER BY 
                s.fecha_solicitud ASC, 
                s.hora_inicio ASC,
                CASE 
                    WHEN LOWER(m.nombre) LIKE '%domicilio%' THEN 1
                    WHEN LOWER(m.nombre) LIKE '%virtual%' THEN 2
                    WHEN LOWER(m.nombre) LIKE '%consultorio%' THEN 3
                    ELSE 4
                END ASC
        ";

        return $this->query($sql, [':profesional_id' => $profesionalId]);
    }

    /**
     * Detalle de cita para el profesional.
     * Garantiza estricta pertenencia.
     */
    public function findDetalleParaProfesional(int $solicitudId, int $profesionalId): ?array
    {
        $sql = "
            SELECT
                s.id, s.codigo, s.fecha_solicitud, s.hora_inicio, s.hora_fin, s.motivo_consulta, s.estado_id,
                s.paciente_id,
                s.tarifa AS tarifa_publica, s.honorario_profesional, s.margen_vitahome,
                e.nombre AS especialidad,
                m.nombre AS modalidad,
                est.nombre AS estado,
                CONCAT(u.nombre, ' ', u.apellido) AS paciente_nombre,
                u.telefono AS paciente_telefono,
                d.direccion,
                c.nombre AS ciudad, d.barrio AS comuna_barrio, d.indicaciones AS detalles_adicionales,
                (SELECT CONCAT(ce.nombre, ' — ', ce.telefono)
                 FROM contactos_emergencia ce
                 WHERE ce.paciente_id = s.paciente_id
                 ORDER BY ce.es_principal DESC, ce.id ASC LIMIT 1) AS contacto_emergencia
            FROM solicitudes s
            INNER JOIN pacientes p ON s.paciente_id = p.id
            INNER JOIN usuarios u ON p.usuario_id = u.id
            INNER JOIN especialidades e ON s.especialidad_id = e.id
            INNER JOIN modalidades m ON s.modalidad_id = m.id
            INNER JOIN tabla_estados est ON s.estado_id = est.id
            LEFT JOIN direcciones d ON s.direccion_id = d.id
            LEFT JOIN ciudades c ON d.ciudad_id = c.id
            WHERE s.id = :id
              AND s.profesional_id = :profesional_id
            LIMIT 1
        ";

        return $this->queryOne($sql, [
            ':id' => $solicitudId,
            ':profesional_id' => $profesionalId
        ]);
    }

    /**
     * Busca la solicitud para actualización, bloqueando la fila
     */
    public function findSolicitudForUpdate(int $solicitudId, int $profesionalId): ?array
    {
        $sql = "SELECT s.id, s.estado_id, s.fecha_solicitud, s.hora_inicio, s.hora_fin, p.usuario_id as paciente_usuario_id,
                       s.tarifa as tarifa_publica, s.honorario_profesional, s.margen_vitahome
                FROM solicitudes s
                INNER JOIN pacientes p ON s.paciente_id = p.id
                WHERE s.id = :id AND s.profesional_id = :profesional_id 
                FOR UPDATE";
        return $this->queryOne($sql, [
            ':id' => $solicitudId,
            ':profesional_id' => $profesionalId
        ]);
    }

    /**
     * Verifica si hay conflictos de agenda (superposición de tiempo)
     * para un profesional en una fecha dada.
     */
    public function findConflictosAgenda(int $profesionalId, string $fecha, string $horaInicio, string $horaFin, int $excluirSolicitudId = 0): bool
    {
        // estados: 2 (Programada/Aceptada), 7 (En curso)
        $sql = "SELECT 1 FROM solicitudes 
                WHERE profesional_id = :profesional_id 
                  AND fecha_solicitud = :fecha
                  AND estado_id IN (2, 7, 22, 23)
                  AND id != :excluir_id
                  AND hora_inicio < :hora_fin
                  AND hora_fin > :hora_inicio
                LIMIT 1";
        
        $res = $this->queryOne($sql, [
            ':profesional_id' => $profesionalId,
            ':fecha'          => $fecha,
            ':hora_inicio'    => $horaInicio,
            ':hora_fin'       => $horaFin,
            ':excluir_id'     => $excluirSolicitudId
        ]);

        return !empty($res);
    }

    /**
     * Inserta un registro genérico de auditoría
     */
    public function logAuditoria(?int $usuarioId, string $accion, string $tabla, int $registroId, array $datosNuevos): void
    {
        $sql = "INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, datos_nuevos, ip, fecha_creacion)
                VALUES (:usuario_id, :accion, :tabla, :registro_id, :datos_nuevos, :ip, NOW())";

        $this->execute($sql, [
            // 0 = Sistema: la FK exige un usuario existente o NULL
            ':usuario_id'   => ($usuarioId === null || $usuarioId <= 0) ? null : $usuarioId,
            ':accion'       => $accion,
            ':tabla'        => $tabla,
            ':registro_id'  => $registroId,
            ':datos_nuevos' => json_encode($datosNuevos, JSON_UNESCAPED_UNICODE),
            ':ip'           => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
    }

    /**
     * Verifica si el profesional ya tiene una atención en curso
     */
    public function hasAtencionEnCurso(int $profesionalId): bool
    {
        // 7 = En Curso
        $sql = "SELECT 1 FROM solicitudes 
                WHERE profesional_id = :profesional_id AND estado_id = 7
                LIMIT 1";
        
        $res = $this->queryOne($sql, [':profesional_id' => $profesionalId]);
        return !empty($res);
    }
}
