<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — CO-3: Registro de riesgos (09 §4.2)
 * ============================================================
 * La base del gobierno de datos: cada riesgo tiene dueño,
 * probabilidad×impacto (severidad calculada en BD), controles y
 * revisión periódica. El auditor lo VE; solo compliance.manage_risks
 * lo gestiona — y toda gestión queda auditada.
 */
class RiesgoService
{
    public const ESTADOS = [
        'abierto'  => 'Abierto',
        'mitigado' => 'Mitigado',
        'aceptado' => 'Aceptado',
        'cerrado'  => 'Cerrado',
    ];

    public const DOMINIOS = [
        'identidad', 'paciente', 'profesional', 'clinico', 'operaciones',
        'financiero', 'privacidad', 'tecnologia', 'legal', 'otro',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Riesgos ordenados por severidad (vivos primero). */
    public function listar(): array
    {
        return $this->db->query(
            "SELECT r.*, CONCAT(u.nombre, ' ', u.apellido) AS dueno,
                    (r.proxima_revision IS NOT NULL AND r.proxima_revision < CURDATE()
                     AND r.estado IN ('abierto','mitigado')) AS revision_vencida
             FROM riesgos r
             INNER JOIN usuarios u ON r.dueno_usuario_id = u.id
             ORDER BY FIELD(r.estado, 'abierto', 'mitigado', 'aceptado', 'cerrado'), r.severidad DESC, r.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Resumen para la matriz: conteos por banda de severidad. */
    public function matriz(): array
    {
        $filas = $this->db->query(
            "SELECT severidad, COUNT(*) AS n FROM riesgos
             WHERE estado IN ('abierto','mitigado') GROUP BY severidad"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $bandas = ['critica' => 0, 'alta' => 0, 'media' => 0, 'baja' => 0];
        foreach ($filas as $sev => $n) {
            $banda = $sev >= 15 ? 'critica' : ($sev >= 9 ? 'alta' : ($sev >= 4 ? 'media' : 'baja'));
            $bandas[$banda] += (int)$n;
        }
        return $bandas;
    }

    /**
     * Crea un riesgo (compliance.manage_risks — validado en la ruta;
     * el dueño debe ser un usuario interno activo).
     */
    public function crear(array $datos, int $actorId): array
    {
        $titulo = trim((string)($datos['titulo'] ?? ''));
        $descripcion = trim((string)($datos['descripcion'] ?? ''));
        $dominio = (string)($datos['dominio'] ?? '');
        $prob = (int)($datos['probabilidad'] ?? 0);
        $impacto = (int)($datos['impacto'] ?? 0);
        $controles = trim((string)($datos['controles'] ?? ''));
        $duenoId = (int)($datos['dueno_usuario_id'] ?? 0);
        $revision = (string)($datos['proxima_revision'] ?? '');

        if (mb_strlen($titulo) < 5 || mb_strlen($descripcion) < 20) {
            return $this->fallo('El riesgo necesita título y una descripción sustantiva (mínimo 20 caracteres).');
        }
        if (!in_array($dominio, self::DOMINIOS, true)) {
            return $this->fallo('Selecciona el dominio del riesgo.');
        }
        if ($prob < 1 || $prob > 5 || $impacto < 1 || $impacto > 5) {
            return $this->fallo('Probabilidad e impacto van de 1 a 5.');
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM usuarios WHERE id = :id AND activo = 1 AND rol_id IN (3, 4, 5, 7)"
        );
        $stmt->execute([':id' => $duenoId]);
        if (!$stmt->fetch()) {
            return $this->fallo('El dueño del riesgo debe ser un usuario interno activo (coordinación, admin o contabilidad).');
        }

        $revision = preg_match('/^\d{4}-\d{2}-\d{2}$/', $revision) ? $revision : null;

        try {
            $this->db->prepare(
                "INSERT INTO riesgos (titulo, descripcion, dominio, probabilidad, impacto, controles,
                                      dueno_usuario_id, proxima_revision, creado_por)
                 VALUES (:titulo, :descripcion, :dominio, :prob, :impacto, :controles, :dueno, :revision, :actor)"
            )->execute([
                ':titulo' => $titulo, ':descripcion' => mb_substr($descripcion, 0, 500),
                ':dominio' => $dominio, ':prob' => $prob, ':impacto' => $impacto,
                ':controles' => $controles !== '' ? mb_substr($controles, 0, 500) : null,
                ':dueno' => $duenoId, ':revision' => $revision, ':actor' => $actorId,
            ]);
            $riesgoId = (int)$this->db->lastInsertId();
            $codigo = 'RSK-' . str_pad((string)$riesgoId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE riesgos SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $riesgoId]);
        } catch (\Exception $e) {
            error_log('RiesgoService::crear: ' . $e->getMessage());
            return $this->fallo('Error interno al registrar el riesgo.');
        }

        (new Auditoria())->log($actorId, 'crear_riesgo', 'riesgos', $riesgoId,
            null, ['codigo' => $codigo, 'titulo' => $titulo, 'severidad' => $prob * $impacto],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Riesgo {$codigo} registrado (severidad " . ($prob * $impacto) . ').',
            ['riesgo_id' => $riesgoId, 'codigo' => $codigo]);
    }

    /**
     * Cambia el estado con nota (mitigado exige controles descritos)
     * y reprograma la revisión.
     */
    public function cambiarEstado(int $riesgoId, string $estado, string $nota, int $actorId): array
    {
        if (!isset(self::ESTADOS[$estado])) {
            return $this->fallo('Estado inválido.');
        }
        $nota = trim($nota);
        if (mb_strlen($nota) < 5) {
            return $this->fallo('El cambio de estado exige una nota.');
        }

        $stmt = $this->db->prepare("SELECT * FROM riesgos WHERE id = :id");
        $stmt->execute([':id' => $riesgoId]);
        $riesgo = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$riesgo) {
            return $this->fallo('El riesgo no existe.');
        }
        if ($riesgo['estado'] === $estado) {
            return $this->fallo("El riesgo ya está {$estado}.");
        }
        if ($estado === 'mitigado' && empty($riesgo['controles'])) {
            return $this->fallo('Para marcarlo mitigado describe primero los controles que lo mitigan.');
        }

        $this->db->prepare(
            "UPDATE riesgos SET estado = :estado, estado_nota = :nota,
                    proxima_revision = DATE_ADD(CURDATE(), INTERVAL 3 MONTH)
             WHERE id = :id"
        )->execute([':estado' => $estado, ':nota' => mb_substr($nota, 0, 255), ':id' => $riesgoId]);

        (new Auditoria())->log($actorId, 'cambiar_estado_riesgo', 'riesgos', $riesgoId,
            ['estado' => $riesgo['estado']], ['estado' => $estado, 'nota' => $nota],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Riesgo {$riesgo['codigo']} → " . self::ESTADOS[$estado] . '. Próxima revisión en 3 meses.');
    }

    /** Actualiza controles y probabilidad/impacto (re-evaluación). */
    public function reevaluar(int $riesgoId, int $prob, int $impacto, string $controles, int $actorId): array
    {
        if ($prob < 1 || $prob > 5 || $impacto < 1 || $impacto > 5) {
            return $this->fallo('Probabilidad e impacto van de 1 a 5.');
        }
        $stmt = $this->db->prepare("SELECT * FROM riesgos WHERE id = :id");
        $stmt->execute([':id' => $riesgoId]);
        $riesgo = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$riesgo) {
            return $this->fallo('El riesgo no existe.');
        }

        $controles = trim($controles);
        $this->db->prepare(
            "UPDATE riesgos SET probabilidad = :p, impacto = :i, controles = :c,
                    proxima_revision = DATE_ADD(CURDATE(), INTERVAL 3 MONTH)
             WHERE id = :id"
        )->execute([':p' => $prob, ':i' => $impacto,
                    ':c' => $controles !== '' ? mb_substr($controles, 0, 500) : null, ':id' => $riesgoId]);

        (new Auditoria())->log($actorId, 'reevaluar_riesgo', 'riesgos', $riesgoId,
            ['severidad' => $riesgo['severidad']], ['severidad' => $prob * $impacto],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Riesgo {$riesgo['codigo']} re-evaluado (severidad " . ($prob * $impacto) . ').');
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
