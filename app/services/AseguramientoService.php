<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — P-2: Aseguramiento declarativo (dominio 02 §4)
 * ============================================================
 * El paciente DECLARA sus afiliaciones (EPS, prepagada, seguro
 * particular). Reglas:
 *
 *   - Una afiliación VIGENTE por tipo; los tres tipos conviven.
 *   - Declarar otra del mismo tipo cierra la anterior
 *     (vigente_hasta = hoy) — historial, no sobreescritura.
 *   - Registrar NO implica cobertura (02 §9.6): la validación real
 *     es del futuro Insurance Platform. El coordinador solo marca
 *     "verificada" la afiliación declarada (vio el carné/certificado).
 *   - El profesional NUNCA ve el aseguramiento completo (02 §5:
 *     vista restringida patients.view_service_info).
 */
class AseguramientoService
{
    public const TIPOS = [
        'eps'               => 'EPS',
        'prepagada'         => 'Medicina prepagada',
        'seguro_particular' => 'Seguro particular',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Resuelve el paciente titular de un usuario (o null). */
    public function pacienteIdDeUsuario(int $usuarioId): ?int
    {
        $stmt = $this->db->prepare("SELECT id FROM pacientes WHERE usuario_id = :uid LIMIT 1");
        $stmt->execute([':uid' => $usuarioId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    /** Catálogo activo agrupado por tipo (para el selector). */
    public function catalogo(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nombre, tipo FROM aseguradoras WHERE activo = 1 ORDER BY tipo, nombre"
        );
        $porTipo = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
            $porTipo[$a['tipo']][] = $a;
        }
        return $porTipo;
    }

    /**
     * Afiliaciones del paciente: vigentes primero, luego historial.
     */
    public function afiliaciones(int $pacienteId, bool $soloVigentes = false): array
    {
        $filtro = $soloVigentes ? 'AND pa.vigente_hasta IS NULL' : '';
        $stmt = $this->db->prepare(
            "SELECT pa.*, a.nombre AS aseguradora,
                    CONCAT(u.nombre, ' ', u.apellido) AS verificador
             FROM paciente_aseguramiento pa
             INNER JOIN aseguradoras a ON pa.aseguradora_id = a.id
             LEFT JOIN usuarios u ON pa.verificado_por = u.id
             WHERE pa.paciente_id = :pid {$filtro}
             ORDER BY (pa.vigente_hasta IS NULL) DESC, pa.id DESC"
        );
        $stmt->execute([':pid' => $pacienteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * El paciente declara una afiliación. Cierra la vigente del mismo
     * tipo si existe (historial); la nueva nace sin verificar.
     */
    public function declarar(int $pacienteId, int $aseguradoraId, string $numeroAfiliacion, int $actorUsuarioId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM aseguradoras WHERE id = :id AND activo = 1");
        $stmt->execute([':id' => $aseguradoraId]);
        $aseguradora = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$aseguradora) {
            return $this->fallo('La aseguradora seleccionada no existe o no está activa.');
        }

        $numeroAfiliacion = mb_substr(trim($numeroAfiliacion), 0, 50);

        // ¿Ya tiene esta misma aseguradora vigente?
        $stmt = $this->db->prepare(
            "SELECT id FROM paciente_aseguramiento
             WHERE paciente_id = :pid AND aseguradora_id = :aid AND vigente_hasta IS NULL"
        );
        $stmt->execute([':pid' => $pacienteId, ':aid' => $aseguradoraId]);
        if ($stmt->fetch()) {
            return $this->fallo("Ya tienes una afiliación vigente con {$aseguradora['nombre']}.");
        }

        try {
            $this->db->beginTransaction();

            // Cerrar la vigente del mismo TIPO (una por tipo)
            $cerrar = $this->db->prepare(
                "UPDATE paciente_aseguramiento SET vigente_hasta = CURDATE()
                 WHERE paciente_id = :pid AND tipo = :tipo AND vigente_hasta IS NULL"
            );
            $cerrar->execute([':pid' => $pacienteId, ':tipo' => $aseguradora['tipo']]);
            $reemplazo = $cerrar->rowCount() > 0;

            $this->db->prepare(
                "INSERT INTO paciente_aseguramiento
                    (paciente_id, aseguradora_id, tipo, numero_afiliacion, vigente_desde)
                 VALUES (:pid, :aid, :tipo, :numero, CURDATE())"
            )->execute([
                ':pid' => $pacienteId, ':aid' => $aseguradoraId,
                ':tipo' => $aseguradora['tipo'], ':numero' => $numeroAfiliacion ?: null,
            ]);
            $afiliacionId = (int)$this->db->lastInsertId();

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('AseguramientoService::declarar: ' . $e->getMessage());
            return $this->fallo('Error interno al registrar la afiliación.');
        }

        (new Auditoria())->log($actorUsuarioId, 'declarar_aseguramiento', 'paciente_aseguramiento', $afiliacionId,
            null, ['aseguradora' => $aseguradora['nombre'], 'tipo' => $aseguradora['tipo'], 'reemplazo' => $reemplazo],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        $etiqueta = self::TIPOS[$aseguradora['tipo']];
        return $this->ok(
            "Afiliación a {$aseguradora['nombre']} registrada." . ($reemplazo ? " La anterior {$etiqueta} pasó al historial." : ''),
            ['afiliacion_id' => $afiliacionId]
        );
    }

    /**
     * El paciente retira (cierra) una afiliación vigente propia.
     */
    public function retirar(int $pacienteId, int $afiliacionId, int $actorUsuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pa.*, a.nombre AS aseguradora FROM paciente_aseguramiento pa
             INNER JOIN aseguradoras a ON pa.aseguradora_id = a.id
             WHERE pa.id = :id AND pa.paciente_id = :pid"
        );
        $stmt->execute([':id' => $afiliacionId, ':pid' => $pacienteId]);
        $af = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$af) {
            return $this->fallo('La afiliación no existe o no es tuya.');
        }
        if ($af['vigente_hasta'] !== null) {
            return $this->fallo('Esa afiliación ya está en el historial.');
        }

        $this->db->prepare(
            "UPDATE paciente_aseguramiento SET vigente_hasta = CURDATE() WHERE id = :id"
        )->execute([':id' => $afiliacionId]);

        (new Auditoria())->log($actorUsuarioId, 'retirar_aseguramiento', 'paciente_aseguramiento', $afiliacionId,
            ['vigente' => true], ['vigente' => false, 'aseguradora' => $af['aseguradora']],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Afiliación a {$af['aseguradora']} retirada (queda en tu historial).");
    }

    /**
     * Coordinador/Admin marca la afiliación declarada como verificada
     * (vio el soporte). NO implica cobertura (02 §9.6).
     */
    public function verificar(int $afiliacionId, int $actorUsuarioId): array
    {
        if (!(new AuthorizationService())->can($actorUsuarioId, 'insurances.verify')) {
            return $this->fallo('No tienes permiso para verificar afiliaciones.');
        }

        $stmt = $this->db->prepare(
            "SELECT pa.*, a.nombre AS aseguradora FROM paciente_aseguramiento pa
             INNER JOIN aseguradoras a ON pa.aseguradora_id = a.id
             WHERE pa.id = :id"
        );
        $stmt->execute([':id' => $afiliacionId]);
        $af = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$af) {
            return $this->fallo('La afiliación no existe.');
        }
        if ($af['vigente_hasta'] !== null) {
            return $this->fallo('Solo se verifican afiliaciones vigentes.');
        }
        if ((int)$af['verificado'] === 1) {
            return $this->fallo('Esta afiliación ya fue verificada.');
        }

        $this->db->prepare(
            "UPDATE paciente_aseguramiento
             SET verificado = 1, verificado_por = :actor, verificado_en = NOW()
             WHERE id = :id AND verificado = 0"
        )->execute([':actor' => $actorUsuarioId, ':id' => $afiliacionId]);

        (new Auditoria())->log($actorUsuarioId, 'verificar_aseguramiento', 'paciente_aseguramiento', $afiliacionId,
            ['verificado' => 0], ['verificado' => 1, 'aseguradora' => $af['aseguradora']],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Afiliación a {$af['aseguradora']} marcada como verificada (no implica cobertura).");
    }

    // ================================================================

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje];
    }
}
