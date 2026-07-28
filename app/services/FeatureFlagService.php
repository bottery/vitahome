<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use Core\EventBus;
use PDO;

/**
 * VitaHome — Feature Flag Service
 * ============================================================
 * Dominio 10 §4.2. Activa capacidades sin desplegar. Reglas:
 *   - Un flag activo NUNCA salta el RBAC: gobierna disponibilidad,
 *     no permisos.
 *   - Todo cambio queda auditado (por el llamador con actor) y emite
 *     el evento FeatureFlagChanged.
 *   - `alcance` (JSON: ciudades/roles/porcentaje) queda reservado;
 *     la evaluación actual es global + ventana de vigencia.
 */
class FeatureFlagService
{
    /** @var array<string, array>|null */
    private static ?array $cache = null;

    /**
     * ¿Está activa la capacidad?
     */
    public function isEnabled(string $clave): bool
    {
        $flags = $this->cargar();
        if (!isset($flags[$clave])) {
            return false; // flag inexistente = apagado (default-deny)
        }

        $flag = $flags[$clave];
        if (!(bool) $flag['activo']) {
            return false;
        }

        $ahora = date('Y-m-d H:i:s');
        if ($flag['vigente_desde'] !== null && $ahora < $flag['vigente_desde']) {
            return false;
        }
        if ($flag['vigente_hasta'] !== null && $ahora > $flag['vigente_hasta']) {
            return false;
        }

        return true;
    }

    /**
     * Listado completo para la UI de administración.
     */
    public function todos(): array
    {
        return array_values($this->cargar());
    }

    /**
     * Enciende o apaga un flag. El llamador valida el permiso
     * (feature_flags.manage, crítico) y audita con actor.
     */
    public function setActivo(string $clave, bool $activo, int $usuarioId): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "UPDATE feature_flags SET activo = :activo, modificado_por = :uid WHERE clave = :clave"
        );
        $stmt->execute([':activo' => $activo ? 1 : 0, ':uid' => $usuarioId, ':clave' => $clave]);

        if ($stmt->rowCount() === 0 && !isset($this->cargar()[$clave])) {
            return false;
        }

        self::$cache = null;

        EventBus::dispatch('FeatureFlagChanged', [
            'clave'  => $clave,
            'activo' => $activo,
            'actor'  => $usuarioId,
        ]);

        return true;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }

    // ================================================================

    /** @return array<string, array> */
    private function cargar(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $out = [];
        try {
            $stmt = Database::getInstance()->query(
                "SELECT clave, descripcion, activo, alcance, vigente_desde, vigente_hasta, fecha_actualizacion
                 FROM feature_flags ORDER BY clave"
            );
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $out[$row['clave']] = $row;
            }
        } catch (\Throwable $e) {
            error_log('FeatureFlagService: ' . $e->getMessage());
        }

        return self::$cache = $out;
    }
}
