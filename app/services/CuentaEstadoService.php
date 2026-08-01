<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — I-2: Máquina de estados de la CUENTA (01 §7)
 * ============================================================
 * Dimensión de identidad, independiente del estado administrativo
 * del paciente (P-3). La columna legada `activo` se mantiene como
 * espejo (1 solo cuando estado='activo') para que todas las queries
 * existentes sigan funcionando.
 *
 *   activo ⇄ suspendido   (users.suspend / users.activate — roles 3,4)
 *   activo → bloqueado    (users.block — rol 4; o el SISTEMA por fallos)
 *   bloqueado → activo    (users.unlock — rol 4; siempre deja rastro)
 *   * → eliminado         (users.delete crítico — rol 4; terminal)
 *
 * Toda transición exige motivo, queda auditada y notifica al
 * afectado (salvo eliminación). Los permisos se validan EN el
 * servicio (defensa en profundidad, patrón P-3).
 */
class CuentaEstadoService
{
    private const PERMISO_POR_ESTADO = [
        'activo'     => 'users.activate',
        'suspendido' => 'users.suspend',
        'bloqueado'  => 'users.block',
        'eliminado'  => 'users.delete',
    ];

    private const EVENTO_POR_ESTADO = [
        'activo'     => 'UserActivated',
        'suspendido' => 'UserSuspended',
        'bloqueado'  => 'UserBlocked',
        'eliminado'  => 'UserDeleted',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function estadoDe(int $usuarioId): ?string
    {
        $stmt = $this->db->prepare("SELECT estado FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $usuarioId]);
        $estado = $stmt->fetchColumn();
        return $estado === false ? null : (string)$estado;
    }

    /**
     * Transición administrativa con permiso POR estado destino.
     */
    public function cambiarEstado(int $usuarioId, string $nuevoEstado, string $motivo, int $actorId): array
    {
        if (!isset(self::PERMISO_POR_ESTADO[$nuevoEstado])) {
            return $this->fallo('Estado de cuenta inválido.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('El cambio de estado exige un motivo (mínimo 5 caracteres).');
        }

        $authz = new AuthorizationService();
        if (!$authz->can($actorId, self::PERMISO_POR_ESTADO[$nuevoEstado])) {
            return $this->fallo('No tienes autorización para llevar la cuenta a ese estado.');
        }

        $actual = $this->estadoDe($usuarioId);
        if ($actual === null) {
            return $this->fallo('El usuario no existe.');
        }
        if ($actual === $nuevoEstado) {
            return $this->fallo('La cuenta ya está en ese estado.');
        }
        if ($actual === 'eliminado') {
            return $this->fallo('Una cuenta eliminada es terminal: no admite transiciones.');
        }
        // Desbloquear exige el permiso específico además de activar
        if ($actual === 'bloqueado' && $nuevoEstado === 'activo' && !$authz->can($actorId, 'users.unlock')) {
            return $this->fallo('Desbloquear una cuenta exige el permiso users.unlock.');
        }
        if ($usuarioId === $actorId && in_array($nuevoEstado, ['suspendido', 'bloqueado', 'eliminado'], true)) {
            return $this->fallo('No puedes suspender, bloquear ni eliminar tu propia cuenta.');
        }

        $this->aplicar($usuarioId, $actual, $nuevoEstado, $motivo, $actorId);

        if ($actual === 'bloqueado' && $nuevoEstado === 'activo') {
            (new AccesoService())->registrar('desbloqueo', $usuarioId, null, true);
        }
        if ($nuevoEstado !== 'eliminado') {
            $textos = [
                'activo'     => ['Tu cuenta fue reactivada', 'Ya puedes iniciar sesión con normalidad.'],
                'suspendido' => ['Tu cuenta fue suspendida', "Motivo: {$motivo}. Contacta a soporte si crees que es un error."],
                'bloqueado'  => ['Tu cuenta fue bloqueada', 'Por seguridad tu cuenta quedó bloqueada. Contacta al administrador.'],
            ];
            (new NotificationService())->notificar($usuarioId, 'seguridad_alerta',
                $textos[$nuevoEstado][0], $textos[$nuevoEstado][1]);
        }

        return $this->ok("Cuenta en estado '{$nuevoEstado}'.");
    }

    /**
     * Bloqueo AUTOMÁTICO por el sistema (reglas de anomalía §9).
     * Sin actor humano; devuelve true solo si efectivamente bloqueó.
     */
    public function bloquearPorSistema(int $usuarioId, string $motivo): bool
    {
        $actual = $this->estadoDe($usuarioId);
        if ($actual !== 'activo') {
            return false;
        }
        $this->aplicar($usuarioId, $actual, 'bloqueado', $motivo, null);
        return true;
    }

    /** Compuerta de login: mensaje específico por estado (01 §5.1). */
    public static function mensajeDeLogin(string $estado): ?string
    {
        return match ($estado) {
            'suspendido' => 'Tu cuenta está suspendida temporalmente. Contacta a soporte para más información.',
            'bloqueado'  => 'Tu cuenta está bloqueada por seguridad. Contacta al administrador para desbloquearla.',
            default      => null, // eliminado responde como credenciales inválidas (no filtra)
        };
    }

    // ================================================================

    private function aplicar(int $usuarioId, string $anterior, string $nuevo, string $motivo, ?int $actorId): void
    {
        $this->db->prepare(
            "UPDATE usuarios
             SET estado = :estado, estado_motivo = :motivo,
                 estado_cambiado_por = :actor, estado_cambiado_en = NOW(),
                 activo = :activo
             WHERE id = :id"
        )->execute([
            ':estado' => $nuevo, ':motivo' => mb_substr($motivo, 0, 255),
            ':actor' => $actorId, ':activo' => $nuevo === 'activo' ? 1 : 0, ':id' => $usuarioId,
        ]);

        // Toda salida de 'activo' tumba las sesiones vivas de inmediato
        if ($nuevo !== 'activo') {
            $this->db->prepare(
                "UPDATE sesiones_activas SET cerrada_en = NOW(), motivo_cierre = 'seguridad'
                 WHERE usuario_id = :uid AND cerrada_en IS NULL"
            )->execute([':uid' => $usuarioId]);
        }

        // Actor NULL = el sistema (reglas de anomalía) — la FK lo permite
        (new Auditoria())->log($actorId, 'cambiar_estado_cuenta', 'usuarios', $usuarioId,
            ['estado' => $anterior],
            ['estado' => $nuevo, 'motivo' => $motivo, 'origen' => $actorId === null ? 'sistema' : 'manual'],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch(self::EVENTO_POR_ESTADO[$nuevo], [
            'usuario_id' => $usuarioId, 'actor_id' => $actorId, 'motivo' => $motivo,
        ]);
    }

    private function ok(string $m): array
    {
        return ['success' => true, 'message' => $m, 'data' => null];
    }

    private function fallo(string $m): array
    {
        return ['success' => false, 'message' => $m, 'data' => null];
    }
}
