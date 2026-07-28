<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * VitaHome MVP 1.0 — Modelo Paciente
 *
 * Acceso a datos de la tabla `pacientes`.
 * Extensión de datos clínicos vinculada a usuarios con rol_id = 1.
 *
 * Tabla: pacientes
 * Columnas: id, usuario_id, fecha_nacimiento, genero, tipo_sangre,
 *           alergias, condiciones_preexistentes,
 *           contacto_emergencia_nombre, contacto_emergencia_telefono,
 *           fecha_creacion, fecha_actualizacion
 *
 * FKs: usuario_id → usuarios(id) ON DELETE CASCADE
 * Unique: usuario_id
 *
 * @package App\Models
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Paciente extends BaseModel
{
    /**
     * Nombre de la tabla.
     */
    protected string $table = 'pacientes';

    /**
     * No tiene columna activo propia (hereda de usuarios.activo).
     */
    protected ?string $activeColumn = null;

    /**
     * Columnas permitidas para insert/update.
     *
     * @var array<int, string>
     */
    protected array $fillable = [
        'usuario_id',
        'fecha_nacimiento',
        'genero',
        'tipo_sangre',
        'alergias',
        'condiciones_preexistentes',
        'contacto_emergencia_nombre',
        'contacto_emergencia_telefono',
    ];

    // ================================================================
    // Búsquedas por Usuario
    // ================================================================

    /**
     * Busca el perfil de paciente por usuario_id.
     *
     * @param int $usuarioId ID del usuario
     *
     * @return array<string,mixed>|null
     */
    public function findByUsuarioId(int $usuarioId): ?array
    {
        return $this->findBy('usuario_id', $usuarioId);
    }

    /**
     * Busca el perfil completo de paciente con datos del usuario.
     *
     * JOIN entre pacientes y usuarios para obtener nombre,
     * email, teléfono y datos clínicos en una sola consulta.
     *
     * @param int $usuarioId ID del usuario
     *
     * @return array<string,mixed>|null
     */
    public function findFullProfile(int $usuarioId): ?array
    {
        $sql = 'SELECT
                    p.*,
                    u.email,
                    u.nombre,
                    u.apellido,
                    u.telefono,
                    u.documento_tipo,
                    u.documento_numero,
                    u.avatar,
                    u.email_verificado,
                    u.activo,
                    u.ultimo_login
                FROM `pacientes` p
                INNER JOIN `usuarios` u ON u.id = p.usuario_id
                WHERE p.usuario_id = :usuario_id
                  AND u.activo = 1
                LIMIT 1';

        return $this->queryOne($sql, [':usuario_id' => $usuarioId]);
    }

    /**
     * Busca el perfil de paciente por su ID primario con datos de usuario.
     *
     * @param int $pacienteId ID del paciente
     *
     * @return array<string,mixed>|null
     */
    public function findWithUsuario(int $pacienteId): ?array
    {
        $sql = 'SELECT
                    p.*,
                    u.email,
                    u.nombre,
                    u.apellido,
                    u.telefono,
                    u.documento_tipo,
                    u.documento_numero,
                    u.avatar,
                    u.activo
                FROM `pacientes` p
                INNER JOIN `usuarios` u ON u.id = p.usuario_id
                WHERE p.id = :id
                LIMIT 1';

        return $this->queryOne($sql, [':id' => $pacienteId]);
    }

    // ================================================================
    // Creación con Registro
    // ================================================================

    /**
     * Crea el perfil de paciente vinculado a un usuario.
     *
     * Debe llamarse después de crear el registro en usuarios.
     *
     * @param int                 $usuarioId ID del usuario recién creado
     * @param array<string,mixed> $data      Datos clínicos opcionales
     *
     * @return int ID del paciente creado
     */
    public function createForUsuario(int $usuarioId, array $data = []): int
    {
        $data['usuario_id'] = $usuarioId;

        return $this->create($data);
    }

    // ================================================================
    // Actualización de Datos Clínicos
    // ================================================================

    /**
     * Actualiza datos clínicos por usuario_id.
     *
     * @param int                 $usuarioId ID del usuario
     * @param array<string,mixed> $data      Datos a actualizar
     *
     * @return bool true si se actualizó
     */
    public function updateByUsuarioId(int $usuarioId, array $data): bool
    {
        $paciente = $this->findByUsuarioId($usuarioId);

        if ($paciente === null) {
            return false;
        }

        return $this->update((int) $paciente['id'], $data);
    }

    /**
     * Actualiza el contacto de emergencia.
     *
     * @param int    $usuarioId ID del usuario
     * @param string $nombre    Nombre del contacto
     * @param string $telefono  Teléfono del contacto
     *
     * @return bool
     */
    public function updateContactoEmergencia(int $usuarioId, string $nombre, string $telefono): bool
    {
        $sql = 'UPDATE `pacientes`
                SET `contacto_emergencia_nombre` = :nombre,
                    `contacto_emergencia_telefono` = :telefono
                WHERE `usuario_id` = :usuario_id';

        return $this->execute($sql, [
            ':nombre'     => $nombre,
            ':telefono'   => $telefono,
            ':usuario_id' => $usuarioId,
        ]) > 0;
    }

    // ================================================================
    // Listados
    // ================================================================

    /**
     * Lista pacientes paginados con datos de usuario.
     *
     * @param int                 $page    Página
     * @param int                 $perPage Por página
     * @param array<string,mixed> $filters Filtros opcionales
     *
     * @return array{data: array, pagination: array}
     */
    public function listWithUsuario(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $where  = ['u.rol_id = 1'];
        $params = [];

        // Filtro por activo
        if (isset($filters['activo'])) {
            $where[]           = 'u.activo = :activo';
            $params[':activo'] = (int) $filters['activo'];
        } else {
            $where[] = 'u.activo = 1';
        }

        // Búsqueda
        if (!empty($filters['search'])) {
            $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $filters['search']);
            $searchTerm         = '%' . $escaped . '%';
            $where[]            = '(u.nombre LIKE :search OR u.apellido LIKE :search2 OR u.email LIKE :search3)';
            $params[':search']  = $searchTerm;
            $params[':search2'] = $searchTerm;
            $params[':search3'] = $searchTerm;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        // Total
        $countSql    = "SELECT COUNT(*) AS total
                        FROM `pacientes` p
                        INNER JOIN `usuarios` u ON u.id = p.usuario_id
                        {$whereClause}";
        $countResult = $this->queryOne($countSql, $params);
        $total       = (int) ($countResult['total'] ?? 0);

        // Paginación
        $page       = max(1, $page);
        $perPage    = max(1, min(100, $perPage));
        $totalPages = (int) ceil($total / $perPage);
        $offset     = ($page - 1) * $perPage;

        // Datos
        $sql = "SELECT
                    p.*,
                    u.email,
                    u.nombre,
                    u.apellido,
                    u.telefono,
                    u.documento_tipo,
                    u.documento_numero,
                    u.avatar,
                    u.activo,
                    u.ultimo_login
                FROM `pacientes` p
                INNER JOIN `usuarios` u ON u.id = p.usuario_id
                {$whereClause}
                ORDER BY u.nombre ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'total_pages'  => $totalPages,
                'has_previous' => $page > 1,
                'has_next'     => $page < $totalPages,
            ],
        ];
    }

    // ================================================================
    // Estadísticas
    // ================================================================

    /**
     * Cuenta el total de pacientes activos registrados.
     *
     * @return int
     */
    public function countActivos(): int
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM `pacientes` p
                INNER JOIN `usuarios` u ON u.id = p.usuario_id
                WHERE u.activo = 1
                  AND u.rol_id = 1';

        $result = $this->queryOne($sql);

        return (int) ($result['total'] ?? 0);
    }
}
