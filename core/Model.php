<?php

declare(strict_types=1);

namespace Core;

use PDO;
use PDOStatement;
use RuntimeException;

/**
 * VitaHome MVP 1.0 — Modelo Base (Capa Repository)
 *
 * Clase abstracta que proporciona operaciones CRUD genéricas
 * sobre la base de datos usando PDO con prepared statements.
 *
 * Todos los modelos de App\Models\ deben extender esta clase.
 *
 * Patrón:
 *   Controller → Service → Model (Repository) → PDO → MySQL
 *
 * Reglas:
 *   - TODAS las queries usan prepared statements (sin excepción)
 *   - Los modelos hijos definen $table, $primaryKey y $fillable
 *   - Métodos personalizados de consulta se agregan en los modelos hijos
 *   - Sin lógica de negocio — solo acceso a datos
 *
 * Uso:
 *   class UsuarioRepository extends \Core\Model {
 *       protected string $table = 'usuarios';
 *       protected array $fillable = ['email', 'nombre', 'apellido', ...];
 *   }
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
abstract class Model
{
    /**
     * Instancia PDO compartida.
     */
    protected PDO $db;

    /**
     * Nombre de la tabla en la base de datos.
     * Debe ser definido por cada modelo hijo.
     */
    protected string $table = '';

    /**
     * Nombre de la columna de clave primaria.
     */
    protected string $primaryKey = 'id';

    /**
     * Columnas permitidas para insert/update masivo.
     * Protege contra mass assignment.
     *
     * @var array<int, string>
     */
    protected array $fillable = [];

    /**
     * Constructor — obtiene la conexión PDO del Singleton.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ================================================================
    // READ — Consultas
    // ================================================================

    /**
     * Busca un registro por su clave primaria.
     *
     * @param int $id Valor de la clave primaria
     *
     * @return array<string,mixed>|null Registro encontrado o null
     */
    public function find(int $id): ?array
    {
        $sql = sprintf(
            'SELECT * FROM `%s` WHERE `%s` = :id LIMIT 1',
            $this->table,
            $this->primaryKey
        );

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch();

        return $result !== false ? $result : null;
    }

    /**
     * Busca un registro por el valor de una columna específica.
     *
     * @param string $column Nombre de la columna
     * @param mixed  $value  Valor a buscar
     *
     * @return array<string,mixed>|null Registro encontrado o null
     */
    public function findBy(string $column, mixed $value): ?array
    {
        $sql = sprintf(
            'SELECT * FROM `%s` WHERE `%s` = :value LIMIT 1',
            $this->table,
            $this->sanitizeColumn($column)
        );

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':value', $value);
        $stmt->execute();

        $result = $stmt->fetch();

        return $result !== false ? $result : null;
    }

    /**
     * Busca todos los registros que coincidan con condiciones.
     *
     * @param array<string,mixed> $conditions Condiciones WHERE ['columna' => valor]
     * @param string              $orderBy    Ordenamiento (ej: 'id DESC')
     * @param int                 $limit      Máximo de registros (0 = sin límite)
     * @param int                 $offset     Offset para paginación
     *
     * @return array<int,array<string,mixed>> Lista de registros
     */
    public function findAll(
        array $conditions = [],
        string $orderBy = '',
        int $limit = 0,
        int $offset = 0
    ): array {
        $sql    = sprintf('SELECT * FROM `%s`', $this->table);
        $params = [];

        // WHERE
        if (!empty($conditions)) {
            $whereClauses = [];
            foreach ($conditions as $column => $value) {
                $paramName = ':w_' . $this->sanitizeColumn($column);
                $whereClauses[] = sprintf('`%s` = %s', $this->sanitizeColumn($column), $paramName);
                $params[$paramName] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
        }

        // ORDER BY
        if (!empty($orderBy)) {
            $sql .= ' ORDER BY ' . $this->sanitizeOrderBy($orderBy);
        }

        // LIMIT y OFFSET
        if ($limit > 0) {
            $sql .= ' LIMIT :limit';
            if ($offset > 0) {
                $sql .= ' OFFSET :offset';
            }
        }

        $stmt = $this->db->prepare($sql);

        // Bind condiciones
        foreach ($params as $paramName => $value) {
            $stmt->bindValue($paramName, $value);
        }

        // Bind limit y offset
        if ($limit > 0) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            if ($offset > 0) {
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            }
        }

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Busca registros con condiciones WHERE múltiples.
     *
     * Todas las condiciones se unen con AND.
     *
     * @param array<string,mixed> $conditions Condiciones ['columna' => valor]
     *
     * @return array<int,array<string,mixed>> Lista de registros
     */
    public function findWhere(array $conditions): array
    {
        return $this->findAll($conditions);
    }

    // ================================================================
    // CREATE
    // ================================================================

    /**
     * Inserta un nuevo registro en la tabla.
     *
     * Solo inserta columnas listadas en $fillable (mass assignment protection).
     *
     * @param array<string,mixed> $data Datos a insertar ['columna' => valor]
     *
     * @return int ID del registro insertado (lastInsertId)
     *
     * @throws RuntimeException Si $fillable está vacío
     */
    public function create(array $data): int
    {
        $filtered = $this->filterFillable($data);

        if (empty($filtered)) {
            throw new RuntimeException(
                "No hay datos válidos para insertar en '{$this->table}'. Verificar \$fillable."
            );
        }

        $columns = array_keys($filtered);
        $placeholders = array_map(fn(string $col): string => ':' . $col, $columns);

        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $this->table,
            implode('`, `', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->db->prepare($sql);

        foreach ($filtered as $column => $value) {
            $stmt->bindValue(':' . $column, $value);
        }

        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    // ================================================================
    // UPDATE
    // ================================================================

    /**
     * Actualiza un registro por su clave primaria.
     *
     * Solo actualiza columnas listadas en $fillable.
     *
     * @param int                 $id   Valor de la clave primaria
     * @param array<string,mixed> $data Datos a actualizar ['columna' => valor]
     *
     * @return bool true si se actualizó al menos una fila
     *
     * @throws RuntimeException Si $fillable está vacío o no hay datos válidos
     */
    public function update(int $id, array $data): bool
    {
        $filtered = $this->filterFillable($data);

        if (empty($filtered)) {
            throw new RuntimeException(
                "No hay datos válidos para actualizar en '{$this->table}'. Verificar \$fillable."
            );
        }

        $setClauses = [];
        foreach (array_keys($filtered) as $column) {
            $setClauses[] = sprintf('`%s` = :%s', $column, $column);
        }

        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE `%s` = :pk_id',
            $this->table,
            implode(', ', $setClauses),
            $this->primaryKey
        );

        $stmt = $this->db->prepare($sql);

        foreach ($filtered as $column => $value) {
            $stmt->bindValue(':' . $column, $value);
        }

        $stmt->bindValue(':pk_id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // ================================================================
    // DELETE
    // ================================================================

    /**
     * Elimina un registro por su clave primaria.
     *
     * @param int $id Valor de la clave primaria
     *
     * @return bool true si se eliminó al menos una fila
     */
    public function delete(int $id): bool
    {
        $sql = sprintf(
            'DELETE FROM `%s` WHERE `%s` = :id',
            $this->table,
            $this->primaryKey
        );

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // ================================================================
    // Conteo y Existencia
    // ================================================================

    /**
     * Cuenta registros con condiciones opcionales.
     *
     * @param array<string,mixed> $conditions Condiciones WHERE
     *
     * @return int Cantidad de registros
     */
    public function count(array $conditions = []): int
    {
        $sql    = sprintf('SELECT COUNT(*) AS total FROM `%s`', $this->table);
        $params = [];

        if (!empty($conditions)) {
            $whereClauses = [];
            foreach ($conditions as $column => $value) {
                $paramName = ':c_' . $this->sanitizeColumn($column);
                $whereClauses[] = sprintf('`%s` = %s', $this->sanitizeColumn($column), $paramName);
                $params[$paramName] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
        }

        $stmt = $this->db->prepare($sql);

        foreach ($params as $paramName => $value) {
            $stmt->bindValue($paramName, $value);
        }

        $stmt->execute();

        $result = $stmt->fetch();

        return (int) ($result['total'] ?? 0);
    }

    /**
     * Verifica si existe un registro con un valor en una columna.
     *
     * Opcionalmente excluye un ID (útil para validar unicidad en updates).
     *
     * @param string   $column    Nombre de la columna
     * @param mixed    $value     Valor a buscar
     * @param int|null $excludeId ID a excluir de la búsqueda
     *
     * @return bool true si existe al menos un registro
     */
    public function exists(string $column, mixed $value, ?int $excludeId = null): bool
    {
        $sql = sprintf(
            'SELECT 1 FROM `%s` WHERE `%s` = :value',
            $this->table,
            $this->sanitizeColumn($column)
        );

        $params = [':value' => $value];

        if ($excludeId !== null) {
            $sql .= sprintf(' AND `%s` != :exclude_id', $this->primaryKey);
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);

        foreach ($params as $paramName => $paramValue) {
            if ($paramName === ':exclude_id') {
                $stmt->bindValue($paramName, $paramValue, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($paramName, $paramValue);
            }
        }

        $stmt->execute();

        return $stmt->fetch() !== false;
    }

    // ================================================================
    // Transacciones
    // ================================================================

    /**
     * Inicia una transacción de base de datos.
     *
     * @return bool
     */
    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    /**
     * Confirma la transacción actual.
     *
     * @return bool
     */
    public function commit(): bool
    {
        return $this->db->commit();
    }

    /**
     * Revierte la transacción actual.
     *
     * @return bool
     */
    public function rollBack(): bool
    {
        return $this->db->rollBack();
    }

    // ================================================================
    // Queries Personalizadas
    // ================================================================

    /**
     * Ejecuta una query SELECT personalizada con prepared statements.
     *
     * Para queries complejas que no cubren los métodos CRUD genéricos.
     * Uso exclusivo en modelos hijos.
     *
     * @param string              $sql    Query SQL con placeholders (:param)
     * @param array<string,mixed> $params Parámetros para bind
     *
     * @return array<int,array<string,mixed>> Resultados
     */
    protected function query(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Ejecuta una query SELECT que retorna un solo registro.
     *
     * @param string              $sql    Query SQL con placeholders
     * @param array<string,mixed> $params Parámetros para bind
     *
     * @return array<string,mixed>|null Registro o null
     */
    protected function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();

        $result = $stmt->fetch();

        return $result !== false ? $result : null;
    }

    /**
     * Ejecuta una query INSERT/UPDATE/DELETE personalizada.
     *
     * Retorna el número de filas afectadas.
     *
     * @param string              $sql    Query SQL con placeholders
     * @param array<string,mixed> $params Parámetros para bind
     *
     * @return int Filas afectadas
     */
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();

        return $stmt->rowCount();
    }

    /**
     * Retorna el último ID insertado.
     *
     * @return int
     */
    protected function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    // ================================================================
    // Protección y Sanitización
    // ================================================================

    /**
     * Filtra un array de datos dejando solo las columnas en $fillable.
     *
     * Previene mass assignment de columnas no autorizadas.
     *
     * @param array<string,mixed> $data Datos a filtrar
     *
     * @return array<string,mixed> Datos filtrados
     */
    protected function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }

        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * Sanitiza un nombre de columna para prevenir SQL injection en nombres dinámicos.
     *
     * Solo permite caracteres alfanuméricos y guión bajo.
     *
     * @param string $column Nombre de columna
     *
     * @return string Columna sanitizada
     *
     * @throws RuntimeException Si el nombre de columna contiene caracteres inválidos
     */
    protected function sanitizeColumn(string $column): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            throw new RuntimeException(
                "Nombre de columna inválido: '{$column}'"
            );
        }

        return $column;
    }

    /**
     * Sanitiza una cláusula ORDER BY.
     *
     * Formato permitido: 'columna ASC', 'columna DESC', 'col1 ASC, col2 DESC'
     *
     * @param string $orderBy Cláusula ORDER BY
     *
     * @return string ORDER BY sanitizado
     *
     * @throws RuntimeException Si el formato es inválido
     */
    protected function sanitizeOrderBy(string $orderBy): string
    {
        $parts = explode(',', $orderBy);
        $sanitized = [];

        foreach ($parts as $part) {
            $part = trim($part);

            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*(\s+(ASC|DESC))?$/i', $part)) {
                throw new RuntimeException(
                    "Cláusula ORDER BY inválida: '{$part}'"
                );
            }

            $sanitized[] = $part;
        }

        return implode(', ', $sanitized);
    }

    /**
     * Retorna la instancia PDO directa.
     *
     * Solo para casos excepcionales en modelos hijos que necesiten
     * acceso directo a PDO. Preferir query() y execute().
     *
     * @return PDO
     */
    protected function getDb(): PDO
    {
        return $this->db;
    }
}
