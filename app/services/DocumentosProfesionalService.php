<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use App\Helpers\BusinessConstants;
use PDO;

/**
 * VitaHome — Ciclo de Documentos del Profesional (Dominio 03 §5, Fase PR-2)
 * ============================================================
 * El profesional sube sus certificaciones y documentos legales;
 * el coordinador los aprueba o rechaza con motivo. Vencido se
 * deriva de fecha_vencimiento. Esta es la base de la compuerta
 * de aptitud (PR-3).
 */
class DocumentosProfesionalService
{
    private PDO $db;
    private NotificationService $notif;

    public const TIPOS = [
        'diploma'             => 'Diploma',
        'tarjeta_profesional' => 'Tarjeta profesional',
        'rethus'              => 'RETHUS',
        'rut'                 => 'RUT',
        'certificacion'       => 'Certificación',
        'poliza_seguro'       => 'Póliza de seguro',
        'otro'                => 'Otro',
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->notif = new NotificationService();
    }

    /**
     * Sube un documento del propio profesional (queda Pendiente).
     */
    public function subir(int $usuarioId, string $tipo, ?string $fechaExpedicion, ?string $fechaVencimiento, array $archivo): array
    {
        if (!isset(self::TIPOS[$tipo])) {
            return ['success' => false, 'message' => 'Tipo de documento inválido.'];
        }

        $stmt = $this->db->prepare("SELECT id FROM profesionales WHERE usuario_id = :uid");
        $stmt->execute([':uid' => $usuarioId]);
        $profesionalId = (int)$stmt->fetchColumn();
        if ($profesionalId === 0) {
            return ['success' => false, 'message' => 'El usuario no es un profesional.'];
        }

        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Debes adjuntar el archivo del documento.'];
        }

        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $mimes  = $config['upload']['allowed_mimes'] ?? [];
        $mime   = function_exists('mime_content_type') && is_file($archivo['tmp_name'])
            ? (mime_content_type($archivo['tmp_name']) ?: (string)($archivo['type'] ?? ''))
            : (string)($archivo['type'] ?? '');

        if ((int)$archivo['size'] > ($config['upload']['max_size_bytes'] ?? 5242880)) {
            return ['success' => false, 'message' => 'El archivo supera el tamaño máximo permitido.'];
        }
        if (!in_array($mime, $mimes, true)) {
            return ['success' => false, 'message' => 'Formato no permitido (imagen o PDF).'];
        }

        $extPorMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        $dir = dirname(__DIR__, 2) . '/storage/documentos_profesional';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nombreFisico = sprintf('doc_%d_%s_%s.%s', $profesionalId, $tipo, bin2hex(random_bytes(5)), $extPorMime[$mime] ?? 'bin');
        $destino = $dir . '/' . $nombreFisico;

        $movido = (PHP_SAPI === 'cli') ? copy($archivo['tmp_name'], $destino) : move_uploaded_file($archivo['tmp_name'], $destino);
        if (!$movido) {
            return ['success' => false, 'message' => 'No fue posible guardar el archivo.'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO documentos_profesional
                (profesional_id, tipo_documento, nombre_archivo, ruta_archivo, mime_type, tamano_bytes,
                 fecha_expedicion, fecha_vencimiento, verificado, estado)
             VALUES (:pid, :tipo, :nombre, :ruta, :mime, :bytes, :exp, :ven, 0, 'pendiente')"
        );
        $stmt->execute([
            ':pid' => $profesionalId,
            ':tipo' => $tipo,
            ':nombre' => (string)($archivo['name'] ?? $nombreFisico),
            ':ruta' => 'storage/documentos_profesional/' . $nombreFisico,
            ':mime' => $mime,
            ':bytes' => (int)$archivo['size'],
            ':exp' => $fechaExpedicion ?: null,
            ':ven' => $fechaVencimiento ?: null,
        ]);
        $docId = (int)$this->db->lastInsertId();

        try {
            $this->notif->notificarRol(
                BusinessConstants::ROL_COORDINADOR,
                'documento_subido',
                'Documento por verificar 📄',
                'Un profesional subió ' . self::TIPOS[$tipo] . '. Revísalo en la cola de verificación.',
                'coordinador/documentos'
            );
        } catch (\Throwable $e) {
            error_log('Doc notif: ' . $e->getMessage());
        }

        return ['success' => true, 'message' => 'Documento enviado a verificación.', 'data' => ['documento_id' => $docId]];
    }

    /**
     * Documentos del propio profesional (con vencido derivado).
     */
    public function propios(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT d.*, (d.fecha_vencimiento IS NOT NULL AND d.fecha_vencimiento < CURDATE()) AS vencido
             FROM documentos_profesional d
             INNER JOIN profesionales p ON d.profesional_id = p.id
             WHERE p.usuario_id = :uid
             ORDER BY d.fecha_creacion DESC"
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cola de verificación para el coordinador.
     */
    public function pendientes(): array
    {
        return $this->db->query(
            "SELECT d.*, CONCAT(u.nombre, ' ', u.apellido) AS profesional_nombre,
                    (d.fecha_vencimiento IS NOT NULL AND d.fecha_vencimiento < CURDATE()) AS vencido
             FROM documentos_profesional d
             INNER JOIN profesionales p ON d.profesional_id = p.id
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE d.estado = 'pendiente'
             ORDER BY d.fecha_creacion ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Aprueba o rechaza (con motivo) un documento pendiente.
     */
    public function decidir(int $documentoId, int $coordinadorId, bool $aprobar, string $motivo = ''): array
    {
        if (!$aprobar && trim($motivo) === '') {
            return ['success' => false, 'message' => 'El rechazo exige un motivo.'];
        }

        $stmt = $this->db->prepare(
            "UPDATE documentos_profesional
             SET estado = :estado, verificado = :verificado, verificado_por = :por,
                 fecha_verificacion = NOW(), rechazado_motivo = :motivo
             WHERE id = :id AND estado = 'pendiente'"
        );
        $stmt->execute([
            ':estado' => $aprobar ? 'aprobado' : 'rechazado',
            ':verificado' => $aprobar ? 1 : 0,
            ':por' => $coordinadorId,
            ':motivo' => $aprobar ? null : trim($motivo),
            ':id' => $documentoId,
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'El documento no existe o ya fue decidido.'];
        }

        // Notificar al profesional dueño (+ reactivación automática PR-3)
        try {
            $info = $this->db->prepare(
                "SELECT d.tipo_documento, d.profesional_id, u.id AS usuario_id
                 FROM documentos_profesional d
                 INNER JOIN profesionales p ON d.profesional_id = p.id
                 INNER JOIN usuarios u ON p.usuario_id = u.id
                 WHERE d.id = :id"
            );
            $info->execute([':id' => $documentoId]);
            $d = $info->fetch(PDO::FETCH_ASSOC);

            // Si estaba suspendido por documentación y ya es apto, reactivar
            if ($d && $aprobar) {
                $aptitud = new AptitudService();
                if ($aptitud->reactivarSiCorresponde((int)$d['profesional_id'])) {
                    $this->notif->notificar((int)$d['usuario_id'], 'profesional_reactivado', 'Suspensión levantada ✅',
                        'Tu documentación quedó al día y tu estado volvió a Activo. Ya eres elegible para nuevos servicios.', null);
                }
            }

            if ($d) {
                $tipoLabel = self::TIPOS[$d['tipo_documento']] ?? $d['tipo_documento'];
                if ($aprobar) {
                    $this->notif->notificar((int)$d['usuario_id'], 'documento_aprobado', 'Documento aprobado ✅',
                        "Tu {$tipoLabel} fue verificado y aprobado.", 'profesional/documentos');
                } else {
                    $this->notif->notificar((int)$d['usuario_id'], 'documento_rechazado', 'Documento rechazado',
                        "Tu {$tipoLabel} fue rechazado: {$motivo}. Corrígelo y súbelo de nuevo.", 'profesional/documentos');
                }
            }
        } catch (\Throwable $e) {
            error_log('Doc decisión notif: ' . $e->getMessage());
        }

        (new \App\Models\Auditoria())->log(
            $coordinadorId, $aprobar ? 'aprobar_documento' : 'rechazar_documento',
            'documentos_profesional', $documentoId, null,
            ['motivo' => $aprobar ? null : $motivo], $_SERVER['REMOTE_ADDR'] ?? null, null
        );

        return ['success' => true, 'message' => $aprobar ? 'Documento aprobado.' : 'Documento rechazado y notificado.'];
    }

    /**
     * Datos para servir el archivo (con control de acceso del llamador).
     */
    public function archivo(int $documentoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT d.ruta_archivo, d.mime_type, d.nombre_archivo, p.usuario_id AS dueno_usuario_id
             FROM documentos_profesional d
             INNER JOIN profesionales p ON d.profesional_id = p.id
             WHERE d.id = :id"
        );
        $stmt->execute([':id' => $documentoId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
