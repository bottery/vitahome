<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * VitaHome MVP 1.0 — Modelo Base de Aplicación
 *
 * Extiende Core\Model con funcionalidad específica de VitaHome:
 *   - Filtrado por campo `activo`
 *   - Paginación estandarizada
 *   - Soft-toggle de activación
 *   - Timestamps awareness
 *
 * Todos los modelos de App\Models\ deben extender esta clase
 * (no Core\Model directamente).
 *
 * Jerarquía:
 *   Core\Model (CRUD genérico + PDO)
 *     └── App\Models\BaseModel (lógica VitaHome)
 *           ├── App\Models\Usuario
 *           ├── App\Models\Paciente
 *           └── ...
 *
 * @package App\Models
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
abstract class BaseModel extends Model
{
    /**
     * Nombre de la columna de estado activo.
     * NULL si la tabla no tiene columna de activación.
     */
    protected ?string $activeColumn = null;

    /**
     * Nombre de la columna de fecha de creación.
     */
    protected string $createdAtColumn = 'fecha_creacion';

    /**
     * Nombre de la columna de fecha de actualización.
     */
    protected string $updatedAtColumn = 'fecha_actualizacion';

    // ================================================================
    // Consultas con filtro Activo
    // ================================================================

    /**
     * Busca un registro activo por su clave primaria.
     *
     * @param int $id Valor de la clave primaria
     *
     * @return array<string,mixed>|null Registro activo o null
     */
    public function findActive(int $id): ?array
    {
        if ($this->activeColumn === null) {
            return $this->find($id);
        }

        $sql = sprintf(
            'SELECT * FROM `%s` WHERE `%s` = :id AND `%s` = 1 LIMIT 1',
            $this->table,
            $this->primaryKey,
            $this->activeColumn
        );

        return $this->queryOne($sql, [':id' => $id]);
    }

    /**
     * Busca todos los registros activos con condiciones opcionales.
     *
     * @param array<string,mixed> $conditions Condiciones WHERE adicionales
     * @param string              $orderBy    Ordenamiento
     * @param int                 $limit      Máximo de registros
     * @param int                 $offset     Offset
     *
     * @return array<int,array<string,mixed>> Lista de registros activos
     */
    public function findAllActive(
        array $conditions = [],
        string $orderBy = '',
        int $limit = 0,
        int $offset = 0
    ): array {
        if ($this->activeColumn !== null) {
            $conditions[$this->activeColumn] = 1;
        }

        return $this->findAll($conditions, $orderBy, $limit, $offset);
    }

    /**
     * Cuenta registros activos con condiciones opcionales.
     *
     * @param array<string,mixed> $conditions Condiciones WHERE adicionales
     *
     * @return int
     */
    public function countActive(array $conditions = []): int
    {
        if ($this->activeColumn !== null) {
            $conditions[$this->activeColumn] = 1;
        }

        return $this->count($conditions);
    }

    // ================================================================
    // Activación / Desactivación
    // ================================================================

    /**
     * Activa un registro (activo = 1).
     *
     * @param int $id Clave primaria
     *
     * @return bool true si se actualizó
     */
    public function activate(int $id): bool
    {
        if ($this->activeColumn === null) {
            return false;
        }

        $sql = sprintf(
            'UPDATE `%s` SET `%s` = 1 WHERE `%s` = :id',
            $this->table,
            $this->activeColumn,
            $this->primaryKey
        );

        return $this->execute($sql, [':id' => $id]) > 0;
    }

    /**
     * Desactiva un registro (activo = 0).
     *
     * @param int $id Clave primaria
     *
     * @return bool true si se actualizó
     */
    public function deactivate(int $id): bool
    {
        if ($this->activeColumn === null) {
            return false;
        }

        $sql = sprintf(
            'UPDATE `%s` SET `%s` = 0 WHERE `%s` = :id',
            $this->table,
            $this->activeColumn,
            $this->primaryKey
        );

        return $this->execute($sql, [':id' => $id]) > 0;
    }

    /**
     * Alterna el estado activo de un registro.
     *
     * @param int $id Clave primaria
     *
     * @return bool true si se actualizó
     */
    public function toggleActive(int $id): bool
    {
        if ($this->activeColumn === null) {
            return false;
        }

        $sql = sprintf(
            'UPDATE `%s` SET `%s` = NOT `%s` WHERE `%s` = :id',
            $this->table,
            $this->activeColumn,
            $this->activeColumn,
            $this->primaryKey
        );

        return $this->execute($sql, [':id' => $id]) > 0;
    }

    // ================================================================
    // Paginación
    // ================================================================

    /**
     * Retorna registros paginados con metadatos de paginación.
     *
     * @param int                 $page       Página actual (1-indexed)
     * @param int                 $perPage    Registros por página
     * @param array<string,mixed> $conditions Condiciones WHERE
     * @param string              $orderBy    Ordenamiento
     * @param bool                $onlyActive Si true, filtra solo activos
     *
     * @return array{
     *     data: array<int,array<string,mixed>>,
     *     pagination: array{
     *         current_page: int,
     *         per_page: int,
     *         total: int,
     *         total_pages: int,
     *         has_previous: bool,
     *         has_next: bool
     *     }
     * }
     */
    public function paginate(
        int $page = 1,
        int $perPage = 15,
        array $conditions = [],
        string $orderBy = '',
        bool $onlyActive = false
    ): array {
        // Asegurar valores mínimos
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        // Filtrar por activo si se solicita
        if ($onlyActive && $this->activeColumn !== null) {
            $conditions[$this->activeColumn] = 1;
        }

        // Contar total
        $total      = $this->count($conditions);
        $totalPages = (int) ceil($total / $perPage);
        $offset     = ($page - 1) * $perPage;

        // Si no hay order, usar PK descendente
        if (empty($orderBy)) {
            $orderBy = $this->primaryKey . ' DESC';
        }

        // Obtener registros
        $data = $this->findAll($conditions, $orderBy, $perPage, $offset);

        return [
            'data' => $data,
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
    // Búsqueda por Relación
    // ================================================================

    /**
     * Busca todos los registros relacionados a una FK.
     *
     * @param string $foreignKey Nombre de la columna FK
     * @param int    $foreignId  Valor de la FK
     * @param string $orderBy    Ordenamiento
     *
     * @return array<int,array<string,mixed>>
     */
    public function findByForeignKey(string $foreignKey, int $foreignId, string $orderBy = ''): array
    {
        return $this->findAll([$foreignKey => $foreignId], $orderBy);
    }
}
