<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — P-3: Consentimientos generales versionados (02 §3/§9.8)
 * ============================================================
 * Términos, tratamiento de datos y comunicaciones — distintos de
 * los consentimientos CLÍNICOS por procedimiento (C-5). Reglas:
 *
 *   - Inmutables: aceptar es un INSERT; nueva versión = nuevo
 *     registro, jamás se actualiza el anterior.
 *   - Un cambio de versión (consents.manage_versions, crítico)
 *     exige re-aceptación de los OBLIGATORIOS en el siguiente
 *     ingreso (compuerta al iniciar sesión).
 *   - Comunicaciones es opcional y retirable; lo operativo y de
 *     seguridad no depende de él.
 */
class ConsentimientoGeneralService
{
    public const TIPOS = [
        'terminos'         => 'Términos y condiciones',
        'datos_personales' => 'Tratamiento de datos personales',
        'comunicaciones'   => 'Comunicaciones comerciales',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Plantillas vigentes (una por tipo). */
    public function vigentes(): array
    {
        return $this->db->query(
            "SELECT * FROM plantillas_consentimiento_general WHERE vigente = 1 ORDER BY FIELD(tipo,'terminos','datos_personales','comunicaciones')"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Consentimientos OBLIGATORIOS vigentes que el usuario aún no
     * acepta (la compuerta del ingreso — 02 §9.8).
     */
    public function pendientesDe(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.* FROM plantillas_consentimiento_general p
             WHERE p.vigente = 1 AND p.obligatorio = 1
               AND NOT EXISTS (SELECT 1 FROM consentimientos_generales c
                               WHERE c.usuario_id = :uid AND c.tipo = p.tipo AND c.version = p.version)
             ORDER BY FIELD(p.tipo,'terminos','datos_personales')"
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Acepta la versión VIGENTE de un tipo. Inmutable (INSERT).
     */
    public function aceptar(int $usuarioId, string $tipo, string $ip, string $canal = 'ingreso'): array
    {
        if (!isset(self::TIPOS[$tipo])) {
            return $this->fallo('Tipo de consentimiento inválido.');
        }
        if (!in_array($canal, ['registro', 'ingreso', 'preferencias'], true)) {
            $canal = 'ingreso';
        }

        $stmt = $this->db->prepare(
            "SELECT version FROM plantillas_consentimiento_general WHERE tipo = :tipo AND vigente = 1"
        );
        $stmt->execute([':tipo' => $tipo]);
        $version = $stmt->fetchColumn();
        if ($version === false) {
            return $this->fallo('No hay versión vigente de ese consentimiento.');
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM consentimientos_generales
             WHERE usuario_id = :uid AND tipo = :tipo AND version = :v"
        );
        $stmt->execute([':uid' => $usuarioId, ':tipo' => $tipo, ':v' => (int)$version]);
        if ($stmt->fetch()) {
            return $this->fallo('Ya aceptaste esta versión (los consentimientos son inmutables).');
        }

        $this->db->prepare(
            "INSERT INTO consentimientos_generales (usuario_id, tipo, version, ip, canal)
             VALUES (:uid, :tipo, :v, :ip, :canal)"
        )->execute([':uid' => $usuarioId, ':tipo' => $tipo, ':v' => (int)$version,
                    ':ip' => $ip ?: null, ':canal' => $canal]);

        \Core\EventBus::dispatch('ConsentSigned', [
            'usuario_id' => $usuarioId, 'tipo' => $tipo, 'version' => (int)$version, 'ambito' => 'general',
        ]);

        return $this->ok(self::TIPOS[$tipo] . ' v' . (int)$version . ' aceptado.');
    }

    /**
     * Publica una NUEVA versión de un tipo (consents.manage_versions,
     * crítico). La anterior deja de estar vigente; los obligatorios
     * exigen re-aceptación en el siguiente ingreso de cada usuario.
     */
    public function publicarVersion(string $tipo, string $titulo, string $contenido, int $actorId): array
    {
        if (!isset(self::TIPOS[$tipo])) {
            return $this->fallo('Tipo de consentimiento inválido.');
        }
        if (!(new AuthorizationService())->can($actorId, 'consents.manage_versions')) {
            return $this->fallo('Publicar versiones de consentimientos es un permiso crítico del administrador.');
        }
        $titulo = trim($titulo);
        $contenido = trim($contenido);
        if (mb_strlen($titulo) < 5 || mb_strlen($contenido) < 50) {
            return $this->fallo('La nueva versión necesita título y un contenido sustantivo (mínimo 50 caracteres).');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT COALESCE(MAX(version), 0) + 1 AS siguiente,
                        MAX(CASE WHEN vigente = 1 THEN obligatorio END) AS obligatorio
                 FROM plantillas_consentimiento_general WHERE tipo = :tipo"
            );
            $stmt->execute([':tipo' => $tipo]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);
            $nuevaVersion = (int)$info['siguiente'];

            $this->db->prepare(
                "UPDATE plantillas_consentimiento_general SET vigente = 0 WHERE tipo = :tipo"
            )->execute([':tipo' => $tipo]);

            $this->db->prepare(
                "INSERT INTO plantillas_consentimiento_general (tipo, version, titulo, contenido, obligatorio, vigente, creado_por)
                 VALUES (:tipo, :v, :titulo, :contenido, :obligatorio, 1, :actor)"
            )->execute([':tipo' => $tipo, ':v' => $nuevaVersion, ':titulo' => $titulo,
                        ':contenido' => $contenido, ':obligatorio' => (int)($info['obligatorio'] ?? 1),
                        ':actor' => $actorId]);

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('ConsentimientoGeneralService::publicarVersion: ' . $e->getMessage());
            return $this->fallo('Error interno al publicar la versión.');
        }

        (new Auditoria())->log($actorId, 'publicar_version_consentimiento', 'plantillas_consentimiento_general', null,
            null, ['tipo' => $tipo, 'version' => $nuevaVersion],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch('PolicyChanged', ['politica' => 'consentimiento_' . $tipo, 'version' => $nuevaVersion]);

        return $this->ok(self::TIPOS[$tipo] . " v{$nuevaVersion} publicada. Los usuarios re-aceptarán en su siguiente ingreso.",
            ['version' => $nuevaVersion]);
    }

    /** Resumen para el inventario de Compliance (CO-1). */
    public function resumenCompliance(): array
    {
        $porTipo = $this->db->query(
            "SELECT c.tipo, c.version, COUNT(*) AS aceptaciones
             FROM consentimientos_generales c
             GROUP BY c.tipo, c.version ORDER BY c.tipo, c.version"
        )->fetchAll(PDO::FETCH_ASSOC);

        $vigentes = [];
        foreach ($this->vigentes() as $p) {
            $vigentes[$p['tipo']] = (int)$p['version'];
        }
        return ['filas' => $porTipo, 'vigentes' => $vigentes];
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
