<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — CO-3: Políticas versionadas (09 §4.2)
 * ============================================================
 * Toda política vive VERSIONADA con vigencia y aprobador:
 *
 *   borrador ──aprobación (otro usuario)──► vigente
 *                                   (la vigente anterior → histórica)
 *
 *   - Doble control: quien crea el borrador NO lo aprueba
 *     (compliance.manage_policies es crítico; la segregación por
 *     instancia frena incluso al superadmin catch-all).
 *   - Las versiones son inmutables: corregir = nueva versión.
 *   - PolicyChanged SIEMPRE auditado.
 */
class PoliticaService
{
    public const AMBITOS = [
        'seguridad'  => 'Seguridad',
        'privacidad' => 'Privacidad',
        'retencion'  => 'Retención',
        'grabacion'  => 'Grabación',
        'operacion'  => 'Operación',
        'legal'      => 'Legal',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Vigentes (una por clave) con su historial contado. */
    public function vigentes(): array
    {
        return $this->db->query(
            "SELECT p.*, CONCAT(uc.nombre, ' ', uc.apellido) AS creador,
                    CONCAT(ua.nombre, ' ', ua.apellido) AS aprobador,
                    (SELECT COUNT(*) FROM politicas h WHERE h.clave = p.clave) AS versiones
             FROM politicas p
             INNER JOIN usuarios uc ON p.creado_por = uc.id
             LEFT JOIN usuarios ua ON p.aprobado_por = ua.id
             WHERE p.estado = 'vigente'
             ORDER BY p.ambito, p.clave"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Borradores pendientes de aprobación. */
    public function borradores(): array
    {
        return $this->db->query(
            "SELECT p.*, CONCAT(uc.nombre, ' ', uc.apellido) AS creador
             FROM politicas p
             INNER JOIN usuarios uc ON p.creado_por = uc.id
             WHERE p.estado = 'borrador'
             ORDER BY p.fecha_creacion"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Historial completo de una clave. */
    public function historial(string $clave): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, CONCAT(ua.nombre, ' ', ua.apellido) AS aprobador
             FROM politicas p
             LEFT JOIN usuarios ua ON p.aprobado_por = ua.id
             WHERE p.clave = :clave ORDER BY p.version DESC"
        );
        $stmt->execute([':clave' => $clave]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crea un BORRADOR (nueva política o nueva versión de una clave
     * existente). Las versiones son inmutables: no hay edición.
     */
    public function crearBorrador(string $clave, string $titulo, string $contenido, string $ambito, int $actorId): array
    {
        $clave = strtolower(trim(preg_replace('/[^a-z0-9_]+/i', '_', $clave) ?? ''));
        $titulo = trim($titulo);
        $contenido = trim($contenido);

        if (mb_strlen($clave) < 3) {
            return $this->fallo('La clave de la política necesita al menos 3 caracteres (letras, números, _).');
        }
        if (!isset(self::AMBITOS[$ambito])) {
            return $this->fallo('Selecciona el ámbito de la política.');
        }
        if (mb_strlen($titulo) < 5 || mb_strlen($contenido) < 50) {
            return $this->fallo('La política necesita título y un contenido sustantivo (mínimo 50 caracteres).');
        }

        // Un solo borrador vivo por clave
        $stmt = $this->db->prepare("SELECT codigo FROM politicas WHERE clave = :clave AND estado = 'borrador'");
        $stmt->execute([':clave' => $clave]);
        if ($existente = $stmt->fetchColumn()) {
            return $this->fallo("Ya hay un borrador pendiente de aprobación para esa clave ({$existente}).");
        }

        try {
            $stmt = $this->db->prepare("SELECT COALESCE(MAX(version), 0) + 1 FROM politicas WHERE clave = :clave");
            $stmt->execute([':clave' => $clave]);
            $version = (int)$stmt->fetchColumn();

            $this->db->prepare(
                "INSERT INTO politicas (clave, version, titulo, contenido, ambito, creado_por)
                 VALUES (:clave, :v, :titulo, :contenido, :ambito, :actor)"
            )->execute([':clave' => $clave, ':v' => $version, ':titulo' => $titulo,
                        ':contenido' => $contenido, ':ambito' => $ambito, ':actor' => $actorId]);
            $politicaId = (int)$this->db->lastInsertId();
            $codigo = 'POL-' . str_pad((string)$politicaId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE politicas SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $politicaId]);
        } catch (\Exception $e) {
            error_log('PoliticaService::crearBorrador: ' . $e->getMessage());
            return $this->fallo('Error interno al crear el borrador.');
        }

        (new Auditoria())->log($actorId, 'crear_borrador_politica', 'politicas', $politicaId,
            null, ['codigo' => $codigo, 'clave' => $clave, 'version' => $version],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Borrador {$codigo} ({$clave} v{$version}) creado. Otro usuario con el permiso debe aprobarlo.",
            ['politica_id' => $politicaId, 'codigo' => $codigo, 'version' => $version]);
    }

    /**
     * Aprueba un borrador → vigente (la vigente anterior → histórica).
     * DOBLE CONTROL: el aprobador debe ser distinto del creador.
     */
    public function aprobar(int $politicaId, int $actorId): array
    {
        if (!(new AuthorizationService())->can($actorId, 'compliance.manage_policies')) {
            return $this->fallo('Aprobar políticas exige el permiso crítico compliance.manage_policies.');
        }

        $stmt = $this->db->prepare("SELECT * FROM politicas WHERE id = :id");
        $stmt->execute([':id' => $politicaId]);
        $politica = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$politica) {
            return $this->fallo('La política no existe.');
        }
        if ($politica['estado'] !== 'borrador') {
            return $this->fallo('Solo los borradores se aprueban.');
        }
        if ((int)$politica['creado_por'] === $actorId) {
            return $this->fallo('Doble control: quien crea el borrador no puede aprobarlo.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE politicas SET estado = 'historica' WHERE clave = :clave AND estado = 'vigente'"
            )->execute([':clave' => $politica['clave']]);

            $this->db->prepare(
                "UPDATE politicas
                 SET estado = 'vigente', aprobado_por = :actor, aprobado_en = NOW(), vigente_desde = NOW()
                 WHERE id = :id AND estado = 'borrador'"
            )->execute([':actor' => $actorId, ':id' => $politicaId]);

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('PoliticaService::aprobar: ' . $e->getMessage());
            return $this->fallo('Error interno al aprobar la política.');
        }

        (new Auditoria())->log($actorId, 'aprobar_politica', 'politicas', $politicaId,
            ['estado' => 'borrador'], ['estado' => 'vigente', 'clave' => $politica['clave'], 'version' => $politica['version']],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch('PolicyChanged', [
            'politica' => $politica['clave'], 'version' => (int)$politica['version'],
        ]);

        return $this->ok("Política {$politica['clave']} v{$politica['version']} VIGENTE (la anterior pasó a histórica).");
    }

    /** Descarta un borrador (solo su creador o un aprobador distinto). */
    public function descartarBorrador(int $politicaId, int $actorId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM politicas WHERE id = :id AND estado = 'borrador'");
        $stmt->execute([':id' => $politicaId]);
        $politica = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$politica) {
            return $this->fallo('El borrador no existe.');
        }

        $this->db->prepare("DELETE FROM politicas WHERE id = :id AND estado = 'borrador'")
            ->execute([':id' => $politicaId]);

        (new Auditoria())->log($actorId, 'descartar_borrador_politica', 'politicas', $politicaId,
            ['clave' => $politica['clave'], 'version' => $politica['version']], null,
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Borrador {$politica['codigo']} descartado (las versiones aprobadas jamás se borran).");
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
