<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Configuration Service
 * ============================================================
 * Dominio 10 §4.3. Lectura unificada de parámetros con precedencia:
 *
 *   1. Tabla `configuracion` (BD, tipada)   — editable en caliente
 *   2. Archivo `config/app.php`             — defaults del despliegue
 *   3. Default pasado por el llamador
 *
 * Caché por request. Los cambios (set) siempre quedan auditados por
 * el llamador (este servicio no conoce al actor).
 */
class ConfigService
{
    /** @var array<string, mixed>|null */
    private static ?array $bd = null;

    /** @var array<string, mixed>|null */
    private static ?array $archivo = null;

    /**
     * Obtiene un parámetro con la precedencia BD > archivo > default.
     */
    public function get(string $clave, $default = null)
    {
        $bd = $this->cargarBd();
        if (array_key_exists($clave, $bd)) {
            return $bd[$clave];
        }

        $archivo = $this->cargarArchivo();
        if (array_key_exists($clave, $archivo)) {
            return $archivo[$clave];
        }

        return $default;
    }

    public function getInt(string $clave, int $default = 0): int
    {
        return (int) $this->get($clave, $default);
    }

    public function getBool(string $clave, bool $default = false): bool
    {
        $v = $this->get($clave, $default);
        return is_bool($v) ? $v : in_array(strtolower((string)$v), ['1', 'true', 'si', 'sí'], true);
    }

    /**
     * Escribe un parámetro en BD (crea o actualiza).
     * El llamador es responsable de auditar el cambio con actor.
     */
    public function set(string $clave, string $valor, string $tipo = 'string', ?string $descripcion = null, ?string $categoria = null): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO configuracion (clave, valor, tipo, descripcion, categoria)
             VALUES (:clave, :valor, :tipo, :descripcion, :categoria)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)"
        );
        $stmt->execute([
            ':clave' => $clave,
            ':valor' => $valor,
            ':tipo' => $tipo,
            ':descripcion' => $descripcion,
            ':categoria' => $categoria,
        ]);
        self::$bd = null; // invalidar caché
    }

    public static function flushCache(): void
    {
        self::$bd = null;
        self::$archivo = null;
    }

    // ================================================================
    // Interno
    // ================================================================

    /** @return array<string, mixed> */
    private function cargarBd(): array
    {
        if (self::$bd !== null) {
            return self::$bd;
        }

        $out = [];
        try {
            $stmt = Database::getInstance()->query("SELECT clave, valor, tipo FROM configuracion");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $out[$row['clave']] = $this->castear($row['valor'], $row['tipo']);
            }
        } catch (\Throwable $e) {
            error_log('ConfigService BD: ' . $e->getMessage());
        }

        return self::$bd = $out;
    }

    /** @return array<string, mixed> */
    private function cargarArchivo(): array
    {
        if (self::$archivo !== null) {
            return self::$archivo;
        }

        $config = require dirname(__DIR__, 2) . '/config/app.php';

        // Aplanar un nivel: 'upload.max_size_mb' etc.
        $plano = [];
        foreach ($config as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $k2 => $v2) {
                    if (!is_array($v2)) {
                        $plano[$k . '.' . $k2] = $v2;
                    }
                }
            } else {
                $plano[$k] = $v;
            }
        }

        return self::$archivo = $plano;
    }

    private function castear(?string $valor, string $tipo)
    {
        if ($valor === null) {
            return null;
        }
        switch ($tipo) {
            case 'integer': return (int) $valor;
            case 'boolean': return in_array(strtolower($valor), ['1', 'true', 'si', 'sí'], true);
            case 'json':    return json_decode($valor, true);
            default:        return $valor;
        }
    }
}
