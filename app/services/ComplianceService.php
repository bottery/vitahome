<?php

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Compliance CO-1: visores de auditoría (09 §4)
 * ============================================================
 * Compliance GOBIERNA, no reimplementa: los registros ya existen
 * (`auditoria` global, `accesos_clinicos` del dominio 04,
 * consentimientos clínicos de C-5). Este servicio los consolida en
 * vistas de SOLO LECTURA para Admin/Auditor — y le muestra al
 * propio paciente quién ha abierto su historia (04 §1.3).
 */
class ComplianceService
{
    public const POR_PAGINA = 40;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Visor del audit trail con filtros (usuario, entidad, acción, rango).
     */
    public function auditoria(array $filtros, int $pagina = 1): array
    {
        $where = [];
        $params = [];

        if (!empty($filtros['usuario'])) {
            $where[] = "(u.email LIKE :usuario OR CONCAT(u.nombre, ' ', u.apellido) LIKE :usuario2)";
            $params[':usuario'] = '%' . $filtros['usuario'] . '%';
            $params[':usuario2'] = '%' . $filtros['usuario'] . '%';
        }
        if (!empty($filtros['tabla'])) {
            $where[] = "a.tabla_afectada = :tabla";
            $params[':tabla'] = $filtros['tabla'];
        }
        if (!empty($filtros['accion'])) {
            $where[] = "a.accion LIKE :accion";
            $params[':accion'] = '%' . $filtros['accion'] . '%';
        }
        if (!empty($filtros['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtros['desde'])) {
            $where[] = "a.fecha_creacion >= :desde";
            $params[':desde'] = $filtros['desde'] . ' 00:00:00';
        }
        if (!empty($filtros['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtros['hasta'])) {
            $where[] = "a.fecha_creacion <= :hasta";
            $params[':hasta'] = $filtros['hasta'] . ' 23:59:59';
        }

        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $offset = max(0, ($pagina - 1) * self::POR_PAGINA);
        $limite = self::POR_PAGINA;

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM auditoria a LEFT JOIN usuarios u ON a.usuario_id = u.id {$sqlWhere}"
        );
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT a.id, a.accion, a.tabla_afectada, a.registro_id, a.ip, a.user_agent,
                    a.datos_anteriores, a.datos_nuevos, a.fecha_creacion,
                    CONCAT(u.nombre, ' ', u.apellido) AS actor, u.email AS actor_email
             FROM auditoria a
             LEFT JOIN usuarios u ON a.usuario_id = u.id
             {$sqlWhere}
             ORDER BY a.id DESC
             LIMIT {$limite} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return [
            'filas' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => (int)ceil(max(1, $total) / self::POR_PAGINA),
        ];
    }

    /**
     * Catálogos para los filtros del visor.
     */
    public function catalogosAuditoria(): array
    {
        return [
            'tablas' => $this->db->query(
                "SELECT DISTINCT tabla_afectada FROM auditoria WHERE tabla_afectada IS NOT NULL ORDER BY tabla_afectada"
            )->fetchAll(PDO::FETCH_COLUMN),
            'acciones' => $this->db->query(
                "SELECT accion, COUNT(*) AS n FROM auditoria GROUP BY accion ORDER BY n DESC LIMIT 40"
            )->fetchAll(PDO::FETCH_KEY_PAIR),
        ];
    }

    /**
     * Visor de lecturas clínicas (clinical_access_log.view).
     */
    public function accesosClinicos(int $pagina = 1): array
    {
        $offset = max(0, ($pagina - 1) * self::POR_PAGINA);
        $limite = self::POR_PAGINA;
        $total = (int)$this->db->query("SELECT COUNT(*) FROM accesos_clinicos")->fetchColumn();

        $stmt = $this->db->query(
            "SELECT ac.*, CONCAT(u.nombre, ' ', u.apellido) AS lector,
                    CONCAT(up.nombre, ' ', up.apellido) AS paciente
             FROM accesos_clinicos ac
             INNER JOIN usuarios u ON ac.usuario_id = u.id
             INNER JOIN pacientes pac ON ac.paciente_id = pac.id
             INNER JOIN usuarios up ON pac.usuario_id = up.id
             ORDER BY ac.id DESC
             LIMIT {$limite} OFFSET {$offset}"
        );

        return [
            'filas' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => (int)ceil(max(1, $total) / self::POR_PAGINA),
        ];
    }

    /**
     * "¿Quién ha visto mi historia?" — lecturas del expediente del
     * propio paciente (04 §1.3), sin IP de terceros.
     */
    public function accesosDeMiHistoria(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ac.rol_en_acceso, ac.motivo_acceso, ac.fecha,
                    CONCAT(u.nombre, ' ', u.apellido) AS lector
             FROM accesos_clinicos ac
             INNER JOIN pacientes pac ON ac.paciente_id = pac.id
             INNER JOIN usuarios u ON ac.usuario_id = u.id
             WHERE pac.usuario_id = :uid
             ORDER BY ac.id DESC
             LIMIT 200"
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Inventario consolidado de consentimientos (hoy: clínicos C-5;
     * los generales del dominio 02 se suman cuando esa fase exista).
     */
    public function inventarioConsentimientos(): array
    {
        $stmt = $this->db->query(
            "SELECT c.id, c.codigo, c.tipo, c.plantilla_version, c.estado, c.metodo_firma,
                    c.aceptado_en, c.fecha_creacion,
                    CONCAT(u.nombre, ' ', u.apellido) AS paciente,
                    s.codigo AS solicitud_codigo
             FROM consentimientos_clinicos c
             INNER JOIN pacientes pac ON c.paciente_id = pac.id
             INNER JOIN usuarios u ON pac.usuario_id = u.id
             INNER JOIN solicitudes s ON c.solicitud_id = s.id
             ORDER BY c.id DESC
             LIMIT 200"
        );
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resumen = $this->db->query(
            "SELECT estado, COUNT(*) AS n FROM consentimientos_clinicos GROUP BY estado"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        return ['filas' => $filas, 'resumen' => $resumen];
    }
}
