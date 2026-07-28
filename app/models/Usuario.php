<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * VitaHome MVP 1.0 — Modelo Usuario
 *
 * Acceso a datos de la tabla `usuarios`.
 * Sin lógica de negocio — solo queries y acceso a datos.
 *
 * Tabla: usuarios
 * Columnas: id, rol_id, email, password_hash, nombre, apellido,
 *           telefono, documento_tipo, documento_numero, avatar,
 *           activo, email_verificado, token_verificacion,
 *           ultimo_login, fecha_creacion, fecha_actualizacion
 *
 * FKs: rol_id → roles(id)
 * Unique: email, documento_numero
 *
 * @package App\Models
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Usuario extends BaseModel
{
    /**
     * Nombre de la tabla.
     */
    protected string $table = 'usuarios';

    /**
     * Columna de estado activo.
     */
    protected ?string $activeColumn = 'activo';

    /**
     * Columnas permitidas para insert/update.
     * Excluye: id, password_hash (se gestiona aparte), fecha_creacion, fecha_actualizacion
     *
     * @var array<int, string>
     */
    protected array $fillable = [
        'rol_id',
        'email',
        'password_hash',
        'nombre',
        'apellido',
        'telefono',
        'documento_tipo',
        'documento_numero',
        'avatar',
        'activo',
        'email_verificado',
        'token_verificacion',
        'ultimo_login',
    ];

    // ================================================================
    // Búsquedas por Email
    // ================================================================

    /**
     * Busca un usuario por email.
     *
     * @param string $email Email del usuario
     *
     * @return array<string,mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }

    /**
     * Busca un usuario activo por email.
     *
     * @param string $email Email del usuario
     *
     * @return array<string,mixed>|null
     */
    public function findActiveByEmail(string $email): ?array
    {
        $sql = 'SELECT u.*, r.nombre AS rol_nombre
                FROM `usuarios` u
                INNER JOIN `roles` r ON r.id = u.rol_id
                WHERE u.email = :email
                  AND u.activo = 1
                LIMIT 1';

        return $this->queryOne($sql, [':email' => $email]);
    }

    /**
     * Busca un usuario activo y con email verificado.
     *
     * Usado en el flujo de login.
     *
     * @param string $email Email del usuario
     *
     * @return array<string,mixed>|null
     */
    public function findVerifiedByEmail(string $email): ?array
    {
        $sql = 'SELECT u.*, r.nombre AS rol_nombre
                FROM `usuarios` u
                INNER JOIN `roles` r ON r.id = u.rol_id
                WHERE u.email = :email
                  AND u.activo = 1
                  AND u.email_verificado = 1
                LIMIT 1';

        return $this->queryOne($sql, [':email' => $email]);
    }

    // ================================================================
    // Búsquedas por Documento
    // ================================================================

    /**
     * Busca un usuario por número de documento.
     *
     * @param string $documentoNumero Número de documento
     *
     * @return array<string,mixed>|null
     */
    public function findByDocumento(string $documentoNumero): ?array
    {
        return $this->findBy('documento_numero', $documentoNumero);
    }

    // ================================================================
    // Búsquedas por Token
    // ================================================================

    /**
     * Busca un usuario por token de verificación de email.
     *
     * @param string $token Token de verificación
     *
     * @return array<string,mixed>|null
     */
    public function findByVerificationToken(string $token): ?array
    {
        $sql = 'SELECT * FROM `usuarios`
                WHERE `token_verificacion` = :token
                  AND `email_verificado` = 0
                LIMIT 1';

        return $this->queryOne($sql, [':token' => $token]);
    }

    // ================================================================
    // Búsquedas por Rol
    // ================================================================

    /**
     * Busca todos los usuarios de un rol específico.
     *
     * @param int    $rolId   ID del rol
     * @param bool   $activos Solo activos
     * @param string $orderBy Ordenamiento
     *
     * @return array<int,array<string,mixed>>
     */
    public function findByRol(int $rolId, bool $activos = true, string $orderBy = 'nombre ASC'): array
    {
        $conditions = ['rol_id' => $rolId];

        if ($activos) {
            return $this->findAllActive($conditions, $orderBy);
        }

        return $this->findAll($conditions, $orderBy);
    }

    // ================================================================
    // Actualizaciones Específicas
    // ================================================================

    /**
     * Actualiza la fecha del último login.
     *
     * @param int $id ID del usuario
     *
     * @return bool
     */
    public function updateLastLogin(int $id): bool
    {
        $sql = 'UPDATE `usuarios`
                SET `ultimo_login` = NOW()
                WHERE `id` = :id';

        return $this->execute($sql, [':id' => $id]) > 0;
    }

    /**
     * Actualiza el hash de contraseña.
     *
     * @param int    $id           ID del usuario
     * @param string $passwordHash Nuevo hash BCrypt
     *
     * @return bool
     */
    public function updatePasswordHash(int $id, string $passwordHash): bool
    {
        $sql = 'UPDATE `usuarios`
                SET `password_hash` = :hash
                WHERE `id` = :id';

        return $this->execute($sql, [
            ':hash' => $passwordHash,
            ':id'   => $id,
        ]) > 0;
    }

    /**
     * Marca el email como verificado y elimina el token.
     *
     * @param int $id ID del usuario
     *
     * @return bool
     */
    public function markEmailVerified(int $id): bool
    {
        $sql = 'UPDATE `usuarios`
                SET `email_verificado` = 1,
                    `token_verificacion` = NULL
                WHERE `id` = :id';

        return $this->execute($sql, [':id' => $id]) > 0;
    }

    /**
     * Actualiza el avatar del usuario.
     *
     * @param int    $id         ID del usuario
     * @param string $avatarPath Ruta relativa al avatar
     *
     * @return bool
     */
    public function updateAvatar(int $id, string $avatarPath): bool
    {
        $sql = 'UPDATE `usuarios`
                SET `avatar` = :avatar
                WHERE `id` = :id';

        return $this->execute($sql, [
            ':avatar' => $avatarPath,
            ':id'     => $id,
        ]) > 0;
    }

    // ================================================================
    // Validación de Unicidad
    // ================================================================

    /**
     * Verifica si un email ya está registrado.
     *
     * @param string   $email     Email a verificar
     * @param int|null $excludeId ID a excluir (para edición)
     *
     * @return bool true si el email ya existe
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        return $this->exists('email', $email, $excludeId);
    }

    /**
     * Verifica si un número de documento ya está registrado.
     *
     * @param string   $documento Número de documento
     * @param int|null $excludeId ID a excluir (para edición)
     *
     * @return bool true si el documento ya existe
     */
    public function documentoExists(string $documento, ?int $excludeId = null): bool
    {
        return $this->exists('documento_numero', $documento, $excludeId);
    }

    // ================================================================
    // Listados con Join
    // ================================================================

    /**
     * Lista usuarios paginados con nombre de rol.
     *
     * @param int                 $page       Página
     * @param int                 $perPage    Por página
     * @param array<string,mixed> $filters    Filtros opcionales (rol_id, activo, búsqueda)
     *
     * @return array{data: array, pagination: array}
     */
    public function listWithRol(int $page = 1, int $perPage = 15, array $filters = []): array
    {
        $where  = [];
        $params = [];

        // Filtro por rol
        if (!empty($filters['rol_id'])) {
            $where[]           = 'u.rol_id = :rol_id';
            $params[':rol_id'] = (int) $filters['rol_id'];
        }

        // Filtro por activo
        if (isset($filters['activo'])) {
            $where[]           = 'u.activo = :activo';
            $params[':activo'] = (int) $filters['activo'];
        }

        // Búsqueda por nombre/email
        if (!empty($filters['search'])) {
            $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $filters['search']);
            $searchTerm        = '%' . $escaped . '%';
            $where[]           = '(u.nombre LIKE :search OR u.apellido LIKE :search2 OR u.email LIKE :search3)';
            $params[':search']  = $searchTerm;
            $params[':search2'] = $searchTerm;
            $params[':search3'] = $searchTerm;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Total
        $countSql = "SELECT COUNT(*) AS total FROM `usuarios` u {$whereClause}";
        $countResult = $this->queryOne($countSql, $params);
        $total = (int) ($countResult['total'] ?? 0);

        // Paginación
        $page       = max(1, $page);
        $perPage    = max(1, min(100, $perPage));
        $totalPages = (int) ceil($total / $perPage);
        $offset     = ($page - 1) * $perPage;

        // Datos
        $sql = "SELECT u.*, r.nombre AS rol_nombre
                FROM `usuarios` u
                INNER JOIN `roles` r ON r.id = u.rol_id
                {$whereClause}
                ORDER BY u.id DESC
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
}
