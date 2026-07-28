<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;
use Exception;
use DateTime;
use DateTimeZone;
use App\Helpers\BusinessConstants;

/**
 * VitaHome MVP 1.0 — Servicio de Gestión de Solicitudes para SuperAdministrador
 *
 * Encapsula la lógica de negocio del Slice 6.3 (Épica 06).
 * Responsable de:
 *  - Paginación server-side con filtros (DA-13)
 *  - Snapshot operativo por solicitud (DA-11)
 *  - Contrato estable de estados (DA-12)
 *  - Mapeo columnas → entidades (DA-14)
 *  - Null Safety (DA-16)
 *  - Zero Business Logic en View (DA-17)
 *
 * @package App\Services
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class SolicitudAdminService
{
    private PDO $db;

    /**
     * Mapeo estático de estado_id → badge semántico (DA-12).
     * Nunca exponer colores ni CSS al frontend desde el Service (DA-10/DA-14).
     *
     * @var array<int, string>
     */
    private const STATUS_BADGE_MAP = [
        BusinessConstants::SOLICITUD_PENDIENTE       => 'info',
        BusinessConstants::SOLICITUD_ACEPTADA        => 'success',
        BusinessConstants::SOLICITUD_RECHAZADA       => 'danger',
        BusinessConstants::SOLICITUD_PAGO_PENDIENTE  => 'warning',
        BusinessConstants::SOLICITUD_PAGO_VERIFICADO => 'success',
        BusinessConstants::SOLICITUD_PAGO_RECHAZADO  => 'danger',
        BusinessConstants::SOLICITUD_EN_CURSO        => 'primary',
        BusinessConstants::SOLICITUD_COMPLETADA      => 'success',
        BusinessConstants::SOLICITUD_CANCELADA       => 'muted',
    ];

    /**
     * Mapeo estático de estado_id → código legible (DA-12).
     *
     * @var array<int, string>
     */
    private const STATUS_CODE_MAP = [
        BusinessConstants::SOLICITUD_PENDIENTE       => 'pendiente',
        BusinessConstants::SOLICITUD_ACEPTADA        => 'aceptada',
        BusinessConstants::SOLICITUD_RECHAZADA       => 'rechazada',
        BusinessConstants::SOLICITUD_PAGO_PENDIENTE  => 'pago_pendiente',
        BusinessConstants::SOLICITUD_PAGO_VERIFICADO => 'pago_verificado',
        BusinessConstants::SOLICITUD_PAGO_RECHAZADO  => 'pago_rechazado',
        BusinessConstants::SOLICITUD_EN_CURSO        => 'en_curso',
        BusinessConstants::SOLICITUD_COMPLETADA      => 'completada',
        BusinessConstants::SOLICITUD_CANCELADA       => 'cancelada',
    ];

    /**
     * Filtros válidos para whitelist (seguridad).
     *
     * @var array<int, string>
     */
    private const ALLOWED_FILTERS = ['estado', 'fecha_desde', 'fecha_hasta', 'search'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ================================================================
    // Listado Paginado (DA-13)
    // ================================================================

    /**
     * Obtiene solicitudes paginadas con filtros opcionales.
     *
     * @param array<string, mixed> $filtros Filtros sanitizados
     * @param int $page Página actual (1-indexed)
     * @param int $perPage Registros por página
     * @return array<string, mixed> Estructura DA-13 con data + pagination
     */
    public function getSolicitudesPaginadas(array $filtros, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        // Construir WHERE dinámico con bindings seguros
        $where = [];
        $params = [];
        $this->buildFilters($filtros, $where, $params);

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // FROM y JOIN compartidos para COUNT y SELECT (optimización y consistencia)
        $fromAndJoins = "FROM solicitudes s
                         INNER JOIN tabla_estados te ON s.estado_id = te.id
                         INNER JOIN pacientes pac ON s.paciente_id = pac.id
                         INNER JOIN usuarios up ON pac.usuario_id = up.id
                         LEFT JOIN profesionales prof ON s.profesional_id = prof.id
                         LEFT JOIN usuarios upr ON prof.usuario_id = upr.id
                         INNER JOIN especialidades esp ON s.especialidad_id = esp.id
                         INNER JOIN modalidades mo ON s.modalidad_id = mo.id";

        // COUNT independiente (optimización)
        $countSql = "SELECT COUNT(*) {$fromAndJoins} {$whereClause}";
        $stmtCount = $this->db->prepare($countSql);
        foreach ($params as $key => $val) {
            $stmtCount->bindValue($key, $val['value'], $val['type']);
        }
        $stmtCount->execute();
        $total = (int) $stmtCount->fetchColumn();

        // SELECT principal con JOINs estratégicos (evitar N+1)
        $dataSql = "SELECT 
                        s.id,
                        s.codigo,
                        s.fecha_solicitud,
                        s.hora_inicio,
                        s.hora_fin,
                        s.tarifa,
                        s.estado_id,
                        s.fecha_creacion,
                        s.fecha_actualizacion,
                        te.nombre AS estado_nombre,
                        up.nombre AS paciente_nombre,
                        up.apellido AS paciente_apellido,
                        upr.nombre AS profesional_nombre,
                        upr.apellido AS profesional_apellido,
                        esp.nombre AS especialidad_nombre,
                        mo.nombre AS modalidad_nombre
                    {$fromAndJoins}
                    {$whereClause}
                    ORDER BY s.id DESC
                    LIMIT :_limit OFFSET :_offset";

        $stmtData = $this->db->prepare($dataSql);
        foreach ($params as $key => $val) {
            $stmtData->bindValue($key, $val['value'], $val['type']);
        }
        $stmtData->bindValue(':_limit', $perPage, PDO::PARAM_INT);
        $stmtData->bindValue(':_offset', $offset, PDO::PARAM_INT);
        $stmtData->execute();
        $rows = $stmtData->fetchAll(PDO::FETCH_ASSOC);

        // Transformar cada fila aplicando DA-11, DA-12, DA-14, DA-16
        $solicitudes = array_map([$this, 'transformRow'], $rows);

        return [
            'data'       => $solicitudes,
            'pagination' => [
                'page'     => $page,
                'per_page' => $perPage,
                'total'    => $total,
                'pages'    => (int) ceil($total / $perPage),
            ],
            'filters'    => $this->sanitizeFiltersForView($filtros),
        ];
    }

    // ================================================================
    // Detalle Individual
    // ================================================================

    /**
     * Obtiene el detalle completo de una solicitud para vista read-only.
     *
     * @param int $id
     * @return array<string, mixed>
     * @throws \RuntimeException Si la solicitud no existe
     */
    public function getSolicitudDetalle(int $id): array
    {
        $sql = "SELECT 
                    s.id,
                    s.codigo,
                    s.fecha_solicitud,
                    s.hora_inicio,
                    s.hora_fin,
                    s.motivo_consulta,
                    s.tarifa,
                    s.notas_paciente,
                    s.estado_id,
                    s.fecha_creacion,
                    s.fecha_actualizacion,
                    te.nombre AS estado_nombre,
                    up.nombre AS paciente_nombre,
                    up.apellido AS paciente_apellido,
                    up.email AS paciente_email,
                    up.telefono AS paciente_telefono,
                    up.documento_numero AS paciente_documento,
                    upr.nombre AS profesional_nombre,
                    upr.apellido AS profesional_apellido,
                    upr.email AS profesional_email,
                    esp.nombre AS especialidad_nombre,
                    mo.nombre AS modalidad_nombre
                FROM solicitudes s
                INNER JOIN tabla_estados te ON s.estado_id = te.id
                INNER JOIN pacientes pac ON s.paciente_id = pac.id
                INNER JOIN usuarios up ON pac.usuario_id = up.id
                LEFT JOIN profesionales prof ON s.profesional_id = prof.id
                LEFT JOIN usuarios upr ON prof.usuario_id = upr.id
                INNER JOIN especialidades esp ON s.especialidad_id = esp.id
                INNER JOIN modalidades mo ON s.modalidad_id = mo.id
                WHERE s.id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new \RuntimeException("Solicitud no encontrada.", 404);
        }

        // Obtener historial de estados
        $historial = $this->getHistorialEstados($id);

        $solicitud = $this->transformRow($row);
        $solicitud['patient']['email']    = $row['paciente_email'] ?? '';
        $solicitud['patient']['phone']    = $row['paciente_telefono'] ?? '';
        $solicitud['patient']['document'] = $row['paciente_documento'] ?? '';
        $solicitud['notes']     = $row['motivo_consulta'] ?? '';
        $solicitud['patient_notes'] = $row['notas_paciente'] ?? '';
        $solicitud['history']   = $historial;

        return $solicitud;
    }

    // ================================================================
    // Historial de Estados
    // ================================================================

    /**
     * Obtiene el historial de transiciones de estado de una solicitud.
     *
     * @param int $solicitudId
     * @return array<int, array<string, mixed>>
     */
    private function getHistorialEstados(int $solicitudId): array
    {
        $sql = "SELECT 
                    se.fecha_creacion,
                    se.motivo,
                    te_nuevo.nombre AS estado_nuevo,
                    te_anterior.nombre AS estado_anterior,
                    CONCAT(COALESCE(u.nombre, 'Sistema'), ' ', COALESCE(u.apellido, '')) AS ejecutado_por
                FROM solicitud_estados se
                INNER JOIN tabla_estados te_nuevo ON se.estado_nuevo_id = te_nuevo.id
                LEFT JOIN tabla_estados te_anterior ON se.estado_anterior_id = te_anterior.id
                LEFT JOIN usuarios u ON se.cambiado_por = u.id
                WHERE se.solicitud_id = :solicitud_id
                ORDER BY se.fecha_creacion ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':solicitud_id', $solicitudId, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(function (array $row): array {
            return [
                'from'        => $row['estado_anterior'] ?? '—',
                'to'          => $row['estado_nuevo'],
                'changed_by'  => trim($row['ejecutado_por']),
                'reason'      => $row['motivo'] ?? '',
                'date'        => $row['fecha_creacion'],
            ];
        }, $rows);
    }

    // ================================================================
    // Transformación de Fila (DA-11, DA-12, DA-14, DA-16)
    // ================================================================

    /**
     * Transforma una fila cruda de BD en la estructura de entidades
     * normalizada para la Vista (DA-14, DA-15).
     *
     * @param array<string, mixed> $row Fila de la consulta SQL
     * @return array<string, mixed> Estructura organizada por entidades
     */
    private function transformRow(array $row): array
    {
        $estadoId = (int) $row['estado_id'];
        $timezone = new DateTimeZone('America/Bogota');

        return [
            'id'     => (int) $row['id'],
            'code'   => $row['codigo'],
            'amount' => (float) $row['tarifa'],

            // DA-15: Entidad Patient
            'patient' => [
                'name' => trim(($row['paciente_nombre'] ?? '') . ' ' . ($row['paciente_apellido'] ?? '')),
            ],

            // DA-15: Entidad Professional (Null Safety DA-16)
            'professional' => [
                'name' => $row['profesional_nombre']
                    ? trim($row['profesional_nombre'] . ' ' . ($row['profesional_apellido'] ?? ''))
                    : 'Sin asignar',
            ],

            // DA-15: Entidad especialidad y modalidad
            'specialty' => $row['especialidad_nombre'] ?? '',
            'modality'  => $row['modalidad_nombre'] ?? '',

            // DA-12: Contrato estable de status
            'status' => [
                'id'    => self::STATUS_CODE_MAP[$estadoId] ?? 'desconocido',
                'name'  => $row['estado_nombre'] ?? 'Desconocido',
                'badge' => self::STATUS_BADGE_MAP[$estadoId] ?? 'muted',
            ],

            // DA-11: Snapshot operativo
            'snapshot' => $this->buildSnapshot($row, $timezone),
        ];
    }

    /**
     * Construye el snapshot operativo de una solicitud (DA-11).
     *
     * @param array<string, mixed> $row
     * @param DateTimeZone $timezone
     * @return array<string, mixed>
     */
    private function buildSnapshot(array $row, DateTimeZone $timezone): array
    {
        $now = new DateTime('now', $timezone);
        $scheduledDate = $row['fecha_solicitud'] ?? '';
        $scheduledTime = $row['hora_inicio'] ?? '';
        $updatedAt     = $row['fecha_actualizacion'] ?? $row['fecha_creacion'] ?? null;
        $createdAt     = $row['fecha_creacion'] ?? null;

        // Tiempo en estado actual
        $timeInStatus = '';
        if ($updatedAt) {
            try {
                $updated = new DateTime($updatedAt, $timezone);
                $diff = $now->diff($updated);
                if ($diff->days > 0) {
                    $timeInStatus = $diff->days . 'd ' . $diff->h . 'h';
                } else {
                    $timeInStatus = $diff->h . 'h ' . $diff->i . 'm';
                }
            } catch (Exception $e) {
                $timeInStatus = '—';
            }
        }

        return [
            'scheduled_date' => $scheduledDate,
            'scheduled_time' => $scheduledTime,
            'created_at'     => $createdAt ?? '',
            'updated_at'     => $updatedAt ?? '',
            'time_in_status' => $timeInStatus,
        ];
    }

    // ================================================================
    // Filtros (Seguridad)
    // ================================================================

    /**
     * Construye las cláusulas WHERE y parámetros PDO a partir de filtros.
     *
     * @param array<string, mixed> $filtros
     * @param array<int, string> &$where
     * @param array<string, array{value: mixed, type: int}> &$params
     */
    private function buildFilters(array $filtros, array &$where, array &$params): void
    {
        // Filtro por estado (whitelist contra BusinessConstants)
        if (!empty($filtros['estado']) && is_numeric($filtros['estado'])) {
            $estadoId = (int) $filtros['estado'];
            if (isset(self::STATUS_CODE_MAP[$estadoId])) {
                $where[] = 's.estado_id = :filtro_estado';
                $params[':filtro_estado'] = ['value' => $estadoId, 'type' => PDO::PARAM_INT];
            }
        }

        // Filtro por rango de fechas
        if (!empty($filtros['fecha_desde'])) {
            $where[] = 's.fecha_solicitud >= :filtro_fecha_desde';
            $params[':filtro_fecha_desde'] = ['value' => $filtros['fecha_desde'], 'type' => PDO::PARAM_STR];
        }
        if (!empty($filtros['fecha_hasta'])) {
            $where[] = 's.fecha_solicitud <= :filtro_fecha_hasta';
            $params[':filtro_fecha_hasta'] = ['value' => $filtros['fecha_hasta'], 'type' => PDO::PARAM_STR];
        }

        // Búsqueda por código o nombre de paciente
        if (!empty($filtros['search'])) {
            $searchTerm = '%' . $filtros['search'] . '%';
            $where[] = '(s.codigo LIKE :filtro_search OR up.nombre LIKE :filtro_search2 OR up.apellido LIKE :filtro_search3)';
            $params[':filtro_search']  = ['value' => $searchTerm, 'type' => PDO::PARAM_STR];
            $params[':filtro_search2'] = ['value' => $searchTerm, 'type' => PDO::PARAM_STR];
            $params[':filtro_search3'] = ['value' => $searchTerm, 'type' => PDO::PARAM_STR];
        }
    }

    /**
     * Devuelve filtros sanitizados para reinyectar en la Vista.
     *
     * @param array<string, mixed> $filtros
     * @return array<string, string>
     */
    private function sanitizeFiltersForView(array $filtros): array
    {
        $clean = [];
        foreach (self::ALLOWED_FILTERS as $key) {
            $clean[$key] = isset($filtros[$key]) ? (string) $filtros[$key] : '';
        }
        return $clean;
    }

    /**
     * Retorna la lista de estados disponibles para el filtro de la vista.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEstadosDisponibles(): array
    {
        $estados = [];
        foreach (self::STATUS_CODE_MAP as $id => $code) {
            $sql = "SELECT nombre FROM tabla_estados WHERE id = :id LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            $estados[] = [
                'id'   => $id,
                'code' => $code,
                'name' => $row['nombre'] ?? ucfirst(str_replace('_', ' ', $code)),
            ];
        }
        return $estados;
    }
}
