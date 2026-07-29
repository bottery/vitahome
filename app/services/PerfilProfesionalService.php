<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Portal del profesional "Mi Perfil" (Fase PR-1)
 * ============================================================
 * 03-profesional.md §4: autogestión. El profesional edita SOLO
 * biografía, foto, idiomas, vehículo y datos de contacto.
 * NUNCA edita registro médico, título ni especialidades: eso
 * exige verificación documental (PR-2/PR-3) y lo gestiona el
 * área administrativa.
 *
 * La foto se guarda en storage/avatares/ (fuera del webroot) y
 * se sirve autenticada por perfil/foto — igual patrón que los
 * documentos del profesional.
 */
class PerfilProfesionalService
{
    public const IDIOMAS_NIVELES = [
        'basico'     => 'Básico',
        'intermedio' => 'Intermedio',
        'avanzado'   => 'Avanzado',
        'nativo'     => 'Nativo',
    ];

    public const VEHICULO_TIPOS = [
        'moto'               => 'Moto',
        'carro'              => 'Carro',
        'bicicleta'          => 'Bicicleta',
        'transporte_publico' => 'Transporte público',
        'a_pie'              => 'A pie',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Perfil completo para la vista Mi Perfil.
     */
    public function getPerfil(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, u.nombre, u.apellido, u.email, u.telefono, u.avatar,
                    u.documento_tipo, u.documento_numero, u.fecha_creacion AS usuario_desde
             FROM profesionales p
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE p.usuario_id = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $perfil = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$perfil) {
            return null;
        }
        $profesionalId = (int)$perfil['id'];

        // Credenciales (solo lectura para el profesional)
        $esp = $this->db->prepare(
            "SELECT e.nombre FROM profesional_especialidad pe
             INNER JOIN especialidades e ON pe.especialidad_id = e.id
             WHERE pe.profesional_id = :pid ORDER BY e.nombre"
        );
        $esp->execute([':pid' => $profesionalId]);
        $perfil['especialidades'] = $esp->fetchAll(PDO::FETCH_COLUMN);

        $mod = $this->db->prepare(
            "SELECT m.nombre, t.monto
             FROM profesional_modalidad pm
             INNER JOIN modalidades m ON pm.modalidad_id = m.id
             LEFT JOIN tarifas t ON t.profesional_id = pm.profesional_id
                  AND t.modalidad_id = pm.modalidad_id AND t.activo = 1
             WHERE pm.profesional_id = :pid ORDER BY m.nombre"
        );
        $mod->execute([':pid' => $profesionalId]);
        $perfil['modalidades'] = $mod->fetchAll(PDO::FETCH_ASSOC);

        // Autogestión
        $idi = $this->db->prepare(
            "SELECT idioma, nivel FROM profesional_idiomas
             WHERE profesional_id = :pid ORDER BY idioma"
        );
        $idi->execute([':pid' => $profesionalId]);
        $perfil['idiomas'] = $idi->fetchAll(PDO::FETCH_ASSOC);

        $veh = $this->db->prepare(
            "SELECT tipo, placa, soat_vencimiento FROM profesional_vehiculo
             WHERE profesional_id = :pid LIMIT 1"
        );
        $veh->execute([':pid' => $profesionalId]);
        $perfil['vehiculo'] = $veh->fetch(PDO::FETCH_ASSOC) ?: null;

        // Indicadores (ICV/KPIs propios — professionals.view_kpis de los propios)
        $perfil['icv'] = (new IcvService())->getIcvProfesional($usuarioId);

        // Estado documental (PR-3): ¿está apto para atender?
        $perfil['aptitud'] = (new AptitudService())->evaluar($profesionalId);

        return $perfil;
    }

    /**
     * Datos de contacto + biografía (lo ÚNICO editable en texto).
     */
    public function actualizarDatos(int $usuarioId, array $data): array
    {
        $perfil = $this->requierePerfil($usuarioId);
        if (!$perfil) {
            return ['success' => false, 'message' => 'Perfil profesional no encontrado.'];
        }

        $telefono   = trim((string)($data['telefono'] ?? ''));
        $biografia  = trim((string)($data['biografia'] ?? ''));
        $direccion  = trim((string)($data['direccion_consultorio'] ?? ''));
        $enlace     = trim((string)($data['enlace_consulta_virtual'] ?? ''));

        if ($telefono !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $telefono)) {
            return ['success' => false, 'message' => 'El teléfono no tiene un formato válido.'];
        }
        if (mb_strlen($biografia) > 2000) {
            return ['success' => false, 'message' => 'La biografía no puede superar 2000 caracteres.'];
        }
        if ($enlace !== '' && !filter_var($enlace, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'El enlace de consulta virtual debe ser una URL válida.'];
        }

        $this->db->prepare("UPDATE usuarios SET telefono = :tel WHERE id = :uid")
            ->execute([':tel' => $telefono !== '' ? $telefono : null, ':uid' => $usuarioId]);

        $this->db->prepare(
            "UPDATE profesionales
             SET biografia = :bio, direccion_consultorio = :dir, enlace_consulta_virtual = :enl
             WHERE usuario_id = :uid"
        )->execute([
            ':bio' => $biografia !== '' ? $biografia : null,
            ':dir' => $direccion !== '' ? $direccion : null,
            ':enl' => $enlace !== '' ? $enlace : null,
            ':uid' => $usuarioId,
        ]);

        return ['success' => true, 'message' => 'Datos del perfil actualizados.'];
    }

    /**
     * Reemplaza el conjunto de idiomas (filas paralelas del formulario).
     *
     * @param array $idiomas  lista de ['idioma' => string, 'nivel' => string]
     */
    public function guardarIdiomas(int $usuarioId, array $idiomas): array
    {
        $perfil = $this->requierePerfil($usuarioId);
        if (!$perfil) {
            return ['success' => false, 'message' => 'Perfil profesional no encontrado.'];
        }

        $limpios = [];
        foreach ($idiomas as $fila) {
            $idioma = trim((string)($fila['idioma'] ?? ''));
            $nivel  = (string)($fila['nivel'] ?? 'intermedio');
            if ($idioma === '') {
                continue; // fila vacía del formulario
            }
            if (mb_strlen($idioma) > 50 || !isset(self::IDIOMAS_NIVELES[$nivel])) {
                return ['success' => false, 'message' => 'Idioma o nivel no válido.'];
            }
            $limpios[mb_strtolower($idioma)] = ['idioma' => $idioma, 'nivel' => $nivel];
        }
        if (count($limpios) > 10) {
            return ['success' => false, 'message' => 'Máximo 10 idiomas.'];
        }

        $pid = (int)$perfil['id'];
        $this->db->prepare("DELETE FROM profesional_idiomas WHERE profesional_id = :pid")
            ->execute([':pid' => $pid]);

        $ins = $this->db->prepare(
            "INSERT INTO profesional_idiomas (profesional_id, idioma, nivel)
             VALUES (:pid, :idioma, :nivel)"
        );
        foreach ($limpios as $fila) {
            $ins->execute([':pid' => $pid, ':idioma' => $fila['idioma'], ':nivel' => $fila['nivel']]);
        }

        return ['success' => true, 'message' => 'Idiomas actualizados.'];
    }

    /**
     * Crea o actualiza el vehículo (una fila por profesional).
     */
    public function guardarVehiculo(int $usuarioId, array $data): array
    {
        $perfil = $this->requierePerfil($usuarioId);
        if (!$perfil) {
            return ['success' => false, 'message' => 'Perfil profesional no encontrado.'];
        }

        $tipo  = (string)($data['tipo'] ?? '');
        $placa = strtoupper(trim((string)($data['placa'] ?? '')));
        $soat  = trim((string)($data['soat_vencimiento'] ?? ''));

        if (!isset(self::VEHICULO_TIPOS[$tipo])) {
            return ['success' => false, 'message' => 'Selecciona un medio de transporte válido.'];
        }
        $requierePlaca = in_array($tipo, ['moto', 'carro'], true);
        if ($requierePlaca && ($placa === '' || !preg_match('/^[A-Z0-9\-]{5,10}$/', $placa))) {
            return ['success' => false, 'message' => 'La placa es obligatoria para moto o carro.'];
        }
        if ($soat !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $soat)) {
            return ['success' => false, 'message' => 'La fecha de vencimiento del SOAT no es válida.'];
        }

        $this->db->prepare(
            "INSERT INTO profesional_vehiculo (profesional_id, tipo, placa, soat_vencimiento)
             VALUES (:pid, :tipo, :placa, :soat)
             ON DUPLICATE KEY UPDATE tipo = VALUES(tipo), placa = VALUES(placa),
                                     soat_vencimiento = VALUES(soat_vencimiento)"
        )->execute([
            ':pid'   => (int)$perfil['id'],
            ':tipo'  => $tipo,
            ':placa' => $requierePlaca ? $placa : null,
            ':soat'  => $requierePlaca && $soat !== '' ? $soat : null,
        ]);

        return ['success' => true, 'message' => 'Medio de transporte actualizado.'];
    }

    /**
     * Sube la foto de perfil (JPG/PNG ≤ 2 MB) a storage/avatares/.
     * usuarios.avatar guarda el nombre del archivo; perfil/foto lo sirve.
     */
    public function subirFoto(int $usuarioId, array $archivo): array
    {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Selecciona una imagen JPG o PNG.'];
        }
        if ((int)$archivo['size'] > 2 * 1024 * 1024) {
            return ['success' => false, 'message' => 'La imagen no puede superar 2 MB.'];
        }

        $mime = (string)(mime_content_type($archivo['tmp_name']) ?: '');
        $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
        if ($ext === null) {
            return ['success' => false, 'message' => 'Formato no permitido: solo JPG o PNG.'];
        }

        $dir = dirname(__DIR__, 2) . '/storage/avatares';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $nombre  = 'av_' . $usuarioId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destino = $dir . '/' . $nombre;

        $movido = (PHP_SAPI === 'cli')
            ? copy($archivo['tmp_name'], $destino)
            : move_uploaded_file($archivo['tmp_name'], $destino);
        if (!$movido) {
            return ['success' => false, 'message' => 'No fue posible guardar la imagen.'];
        }

        // Borra la foto anterior (si era gestionada por este módulo)
        $stmt = $this->db->prepare("SELECT avatar FROM usuarios WHERE id = :uid");
        $stmt->execute([':uid' => $usuarioId]);
        $anterior = (string)($stmt->fetchColumn() ?: '');
        if ($anterior !== '' && preg_match('/^av_\d+_[a-f0-9]+\.(jpg|png)$/', $anterior)) {
            @unlink($dir . '/' . $anterior);
        }

        $this->db->prepare("UPDATE usuarios SET avatar = :av WHERE id = :uid")
            ->execute([':av' => $nombre, ':uid' => $usuarioId]);

        return ['success' => true, 'message' => 'Foto de perfil actualizada.', 'avatar' => $nombre];
    }

    /**
     * Ruta absoluta de la foto de un usuario, o null.
     * La foto de perfil es visible para cualquier usuario autenticado
     * (los pacientes ven a su profesional) — nunca fuera de sesión.
     */
    public function rutaFoto(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare("SELECT avatar FROM usuarios WHERE id = :uid");
        $stmt->execute([':uid' => $usuarioId]);
        $avatar = (string)($stmt->fetchColumn() ?: '');
        if ($avatar === '' || !preg_match('/^av_\d+_[a-f0-9]+\.(jpg|png)$/', $avatar)) {
            return null;
        }

        $ruta = dirname(__DIR__, 2) . '/storage/avatares/' . $avatar;
        $real = realpath($ruta);
        $jail = realpath(dirname(__DIR__, 2) . '/storage/avatares');
        if ($real === false || $jail === false || strpos($real, $jail) !== 0) {
            return null;
        }

        return [
            'ruta' => $real,
            'mime' => str_ends_with($real, '.png') ? 'image/png' : 'image/jpeg',
        ];
    }

    private function requierePerfil(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare("SELECT id FROM profesionales WHERE usuario_id = :uid LIMIT 1");
        $stmt->execute([':uid' => $usuarioId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
