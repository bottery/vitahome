<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Authorization Service (RBAC)
 * ============================================================
 * Dominio 01 (docs/dominios/01-identidad.md §6), Fase I-1.
 * Futuro `authorization-service`.
 *
 * Responde UNA pregunta: ¿puede el usuario X ejecutar el permiso Y?
 *
 * Resolución (orden estricto, §6.1):
 *   1. usuario_permisos con efecto 'denegar' vigente  → DENEGADO (siempre gana)
 *   2. usuario_permisos con efecto 'conceder' vigente → PERMITIDO
 *   3. Algún rol del usuario incluye el permiso       → PERMITIDO
 *   4. En cualquier otro caso                         → DENEGADO (default-deny)
 *
 * Los permisos se cargan UNA vez por petición (caché estático por
 * request) — nunca se guardan en la sesión, para que una revocación
 * aplique de inmediato (decisión registrada en 01 §14).
 */
class AuthorizationService
{
    /**
     * Caché por request: usuario_id => ['roles' => set, 'conceder' => set, 'denegar' => set]
     * @var array<int, array{roles: array<string,bool>, conceder: array<string,bool>, denegar: array<string,bool>}>
     */
    private static array $cache = [];

    /**
     * ¿Puede el usuario ejecutar este permiso?
     */
    public function can(int $usuarioId, string $permiso): bool
    {
        if ($usuarioId <= 0 || $permiso === '') {
            return false;
        }

        $p = $this->cargarPermisos($usuarioId);

        if (isset($p['denegar'][$permiso])) {
            return false;
        }
        if (isset($p['conceder'][$permiso])) {
            return true;
        }
        return isset($p['roles'][$permiso]);
    }

    /**
     * Exige el permiso; lanza excepción si no lo tiene.
     * Útil como segunda barrera dentro de servicios sensibles.
     *
     * @throws \RuntimeException con código 403
     */
    public function authorize(int $usuarioId, string $permiso): void
    {
        if (!$this->can($usuarioId, $permiso)) {
            throw new \RuntimeException("No tiene el permiso requerido ({$permiso}).", 403);
        }
    }

    /**
     * Lista de permisos efectivos del usuario (para UI: mostrar/ocultar acciones).
     *
     * @return array<int, string>
     */
    public function permisosDe(int $usuarioId): array
    {
        $p = $this->cargarPermisos($usuarioId);
        $efectivos = $p['roles'] + $p['conceder'];
        foreach (array_keys($p['denegar']) as $codigo) {
            unset($efectivos[$codigo]);
        }
        $lista = array_keys($efectivos);
        sort($lista);
        return $lista;
    }

    /**
     * Invalida el caché del request (llamar tras reasignar roles/permisos
     * dentro de la misma petición).
     */
    public static function flushCache(?int $usuarioId = null): void
    {
        if ($usuarioId === null) {
            self::$cache = [];
        } else {
            unset(self::$cache[$usuarioId]);
        }
    }

    // ================================================================
    // Interno
    // ================================================================

    /**
     * @return array{roles: array<string,bool>, conceder: array<string,bool>, denegar: array<string,bool>}
     */
    private function cargarPermisos(int $usuarioId): array
    {
        if (isset(self::$cache[$usuarioId])) {
            return self::$cache[$usuarioId];
        }

        $db = Database::getInstance();

        // Permisos por rol (usuario_roles es la fuente; incluye el rol
        // principal legado porque la migración 008 lo sincronizó)
        $stmt = $db->prepare(
            "SELECT DISTINCT p.codigo
             FROM usuario_roles ur
             INNER JOIN roles r      ON ur.rol_id = r.id AND r.activo = 1
             INNER JOIN rol_permisos rp ON rp.rol_id = r.id
             INNER JOIN permisos p   ON p.id = rp.permiso_id
             WHERE ur.usuario_id = :uid"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $roles = array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);

        // Excepciones individuales vigentes
        $stmt = $db->prepare(
            "SELECT p.codigo, up.efecto
             FROM usuario_permisos up
             INNER JOIN permisos p ON p.id = up.permiso_id
             WHERE up.usuario_id = :uid
               AND (up.expira_en IS NULL OR up.expira_en > NOW())"
        );
        $stmt->execute([':uid' => $usuarioId]);

        $conceder = [];
        $denegar  = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['efecto'] === 'denegar') {
                $denegar[$row['codigo']] = true;
            } else {
                $conceder[$row['codigo']] = true;
            }
        }

        return self::$cache[$usuarioId] = [
            'roles'    => $roles,
            'conceder' => $conceder,
            'denegar'  => $denegar,
        ];
    }
}
