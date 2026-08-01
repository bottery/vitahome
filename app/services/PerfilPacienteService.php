<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Paciente;
use App\Models\Solicitud;
use Core\Database;
use PDO;
use Throwable;

/**
 * VitaHome MVP 1.0 — Perfil de Paciente y Dependientes (Épica 08)
 *
 * Gestiona:
 *   - Datos personales y clínicos básicos del paciente
 *   - Beneficiarios (dependientes) — máx. según config
 *   - Direcciones de atención — máx. según config
 */
class PerfilPacienteService
{
    private PDO $db;
    private Paciente $pacienteModel;
    private Solicitud $solicitudModel;

    /** @var array<string,mixed> */
    private array $appConfig;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->pacienteModel = new Paciente();
        $this->solicitudModel = new Solicitud();

        $path = dirname(__DIR__, 2) . '/config/app.php';
        $this->appConfig = file_exists($path) ? require $path : [];
    }

    // ================================================================
    // Lectura
    // ================================================================

    public function getPerfilCompleto(int $usuarioId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id AS usuario_id, u.email, u.nombre, u.apellido, u.telefono,
                    u.documento_tipo, u.documento_numero,
                    p.id AS paciente_id, p.fecha_nacimiento, p.genero, p.tipo_sangre,
                    p.uuid_publico, p.estado_civil, p.nacionalidad, p.sexo_biologico,
                    p.alergias, p.condiciones_preexistentes,
                    p.contacto_emergencia_nombre, p.contacto_emergencia_telefono
             FROM usuarios u
             INNER JOIN pacientes p ON p.usuario_id = u.id
             WHERE u.id = :uid
             LIMIT 1"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $perfil = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$perfil) {
            return null;
        }

        $pacienteId = (int)$perfil['paciente_id'];

        $stmtB = $this->db->prepare(
            "SELECT * FROM beneficiarios WHERE paciente_id = :pid ORDER BY activo DESC, nombre ASC"
        );
        $stmtB->execute([':pid' => $pacienteId]);

        $stmtD = $this->db->prepare(
            "SELECT d.*, c.nombre AS ciudad
             FROM direcciones d
             INNER JOIN ciudades c ON d.ciudad_id = c.id
             WHERE d.paciente_id = :pid
             ORDER BY d.activo DESC, d.principal DESC, d.etiqueta ASC"
        );
        $stmtD->execute([':pid' => $pacienteId]);

        $ciudades = $this->db->query(
            "SELECT id, nombre FROM ciudades ORDER BY nombre ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        // Contactos de emergencia normalizados (P-1)
        $stmtC = $this->db->prepare(
            "SELECT * FROM contactos_emergencia WHERE paciente_id = :pid ORDER BY es_principal DESC, nombre ASC"
        );
        $stmtC->execute([':pid' => $pacienteId]);

        return [
            'perfil'        => $perfil,
            'beneficiarios' => $stmtB->fetchAll(PDO::FETCH_ASSOC),
            'direcciones'   => $stmtD->fetchAll(PDO::FETCH_ASSOC),
            'ciudades'      => $ciudades,
            'contactos'     => $stmtC->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    // ================================================================
    // Datos personales
    // ================================================================

    public function actualizarDatos(int $usuarioId, array $data): array
    {
        $telefono = trim((string)($data['telefono'] ?? ''));
        if ($telefono !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $telefono)) {
            return ['success' => false, 'message' => 'El teléfono no tiene un formato válido.'];
        }

        $generosValidos = ['M', 'F', 'O', ''];
        $genero = (string)($data['genero'] ?? '');
        if (!in_array($genero, $generosValidos, true)) {
            return ['success' => false, 'message' => 'Género no válido.'];
        }

        $fechaNacimiento = trim((string)($data['fecha_nacimiento'] ?? ''));
        if ($fechaNacimiento !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $fechaNacimiento);
            if (!$d || $d->format('Y-m-d') !== $fechaNacimiento || $d > new \DateTime()) {
                return ['success' => false, 'message' => 'La fecha de nacimiento no es válida.'];
            }
        }

        try {
            $this->db->beginTransaction();

            $stmtU = $this->db->prepare("UPDATE usuarios SET telefono = :tel WHERE id = :uid");
            $stmtU->execute([':tel' => $telefono !== '' ? $telefono : null, ':uid' => $usuarioId]);

            // P-5: perfil ampliado — estado civil, nacionalidad y sexo
            // biológico (separado de la identidad de género)
            $estadoCivil = (string)($data['estado_civil'] ?? '');
            if (!in_array($estadoCivil, ['', 'soltero', 'casado', 'union_libre', 'separado', 'divorciado', 'viudo'], true)) {
                throw new \RuntimeException('Estado civil inválido.');
            }
            $sexoBiologico = (string)($data['sexo_biologico'] ?? '');
            if (!in_array($sexoBiologico, ['', 'masculino', 'femenino', 'intersexual', 'no_informado'], true)) {
                throw new \RuntimeException('Sexo biológico inválido.');
            }

            $stmtP = $this->db->prepare(
                "UPDATE pacientes SET
                    fecha_nacimiento = :fnac,
                    genero = :genero,
                    estado_civil = :ecivil,
                    nacionalidad = :nac,
                    sexo_biologico = :sexo,
                    tipo_sangre = :sangre,
                    alergias = :alergias,
                    condiciones_preexistentes = :condiciones,
                    contacto_emergencia_nombre = :ce_nombre,
                    contacto_emergencia_telefono = :ce_telefono
                 WHERE usuario_id = :uid"
            );
            $stmtP->execute([
                ':fnac'        => $fechaNacimiento !== '' ? $fechaNacimiento : null,
                ':genero'      => $genero !== '' ? $genero : null,
                ':ecivil'      => $estadoCivil !== '' ? $estadoCivil : null,
                ':nac'         => trim((string)($data['nacionalidad'] ?? '')) ?: null,
                ':sexo'        => $sexoBiologico !== '' ? $sexoBiologico : null,
                ':sangre'      => trim((string)($data['tipo_sangre'] ?? '')) ?: null,
                ':alergias'    => trim((string)($data['alergias'] ?? '')) ?: null,
                ':condiciones' => trim((string)($data['condiciones_preexistentes'] ?? '')) ?: null,
                ':ce_nombre'   => trim((string)($data['contacto_emergencia_nombre'] ?? '')) ?: null,
                ':ce_telefono' => trim((string)($data['contacto_emergencia_telefono'] ?? '')) ?: null,
                ':uid'         => $usuarioId
            ]);

            $this->solicitudModel->logAuditoria($usuarioId, 'actualizar_perfil', 'pacientes', $usuarioId, [
                'campos' => array_keys($data)
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PerfilPaciente actualizarDatos: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al guardar el perfil.'];
        }

        return ['success' => true, 'message' => 'Perfil actualizado correctamente.'];
    }

    // ================================================================
    // Beneficiarios (dependientes)
    // ================================================================

    public function crearBeneficiario(int $usuarioId, array $data): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }
        $pacienteId = (int)$paciente['id'];

        $nombre    = trim((string)($data['nombre'] ?? ''));
        $apellido  = trim((string)($data['apellido'] ?? ''));
        $docTipo   = (string)($data['documento_tipo'] ?? '');
        $docNumero = trim((string)($data['documento_numero'] ?? ''));
        $parentesco = (string)($data['parentesco'] ?? '');

        $tiposDoc    = ['CC', 'CE', 'TI', 'PP', 'RC', 'NIT', 'PA'];
        $parentescos = ['hijo', 'hija', 'padre', 'madre', 'conyuge', 'hermano', 'hermana', 'otro'];

        if ($nombre === '' || $apellido === '') {
            return ['success' => false, 'message' => 'El nombre y apellido del dependiente son obligatorios.'];
        }
        if (!in_array($docTipo, $tiposDoc, true) || $docNumero === '') {
            return ['success' => false, 'message' => 'El documento del dependiente es obligatorio.'];
        }
        if (!in_array($parentesco, $parentescos, true)) {
            return ['success' => false, 'message' => 'El parentesco seleccionado no es válido.'];
        }

        $max = (int)($this->appConfig['max_beneficiarios_paciente'] ?? 10);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM beneficiarios WHERE paciente_id = :pid AND activo = 1");
        $stmt->execute([':pid' => $pacienteId]);
        if ((int)$stmt->fetchColumn() >= $max) {
            return ['success' => false, 'message' => "Has alcanzado el máximo de {$max} dependientes activos."];
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO beneficiarios
                    (paciente_id, nombre, apellido, documento_tipo, documento_numero,
                     fecha_nacimiento, genero, parentesco, tipo_sangre, alergias, condiciones_preexistentes, activo)
                 VALUES
                    (:pid, :nombre, :apellido, :doc_tipo, :doc_numero,
                     :fnac, :genero, :parentesco, :sangre, :alergias, :condiciones, 1)"
            );
            $stmt->execute([
                ':pid'         => $pacienteId,
                ':nombre'      => $nombre,
                ':apellido'    => $apellido,
                ':doc_tipo'    => $docTipo,
                ':doc_numero'  => $docNumero,
                ':fnac'        => trim((string)($data['fecha_nacimiento'] ?? '')) ?: null,
                ':genero'      => in_array($data['genero'] ?? '', ['M', 'F', 'O'], true) ? $data['genero'] : null,
                ':parentesco'  => $parentesco,
                ':sangre'      => trim((string)($data['tipo_sangre'] ?? '')) ?: null,
                ':alergias'    => trim((string)($data['alergias'] ?? '')) ?: null,
                ':condiciones' => trim((string)($data['condiciones_preexistentes'] ?? '')) ?: null,
            ]);

            $beneficiarioId = (int)$this->db->lastInsertId();
            $this->solicitudModel->logAuditoria($usuarioId, 'crear_beneficiario', 'beneficiarios', $beneficiarioId, [
                'paciente_id' => $pacienteId, 'nombre' => $nombre . ' ' . $apellido
            ]);
        } catch (Throwable $e) {
            error_log('PerfilPaciente crearBeneficiario: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al registrar el dependiente.'];
        }

        return ['success' => true, 'message' => 'Dependiente registrado correctamente.'];
    }

    public function toggleBeneficiario(int $usuarioId, int $beneficiarioId): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }

        // Row Level Security: el beneficiario debe pertenecer al paciente
        $stmt = $this->db->prepare(
            "UPDATE beneficiarios SET activo = IF(activo = 1, 0, 1)
             WHERE id = :bid AND paciente_id = :pid"
        );
        $stmt->execute([':bid' => $beneficiarioId, ':pid' => (int)$paciente['id']]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'Dependiente no encontrado.'];
        }

        $this->solicitudModel->logAuditoria($usuarioId, 'toggle_beneficiario', 'beneficiarios', $beneficiarioId, []);

        return ['success' => true, 'message' => 'Estado del dependiente actualizado.'];
    }

    // ================================================================
    // Direcciones
    // ================================================================

    public function crearDireccion(int $usuarioId, array $data): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }
        $pacienteId = (int)$paciente['id'];

        $direccion = trim((string)($data['direccion'] ?? ''));
        $ciudadId  = (int)($data['ciudad_id'] ?? 0);

        if ($direccion === '' || $ciudadId <= 0) {
            return ['success' => false, 'message' => 'La dirección y la ciudad son obligatorias.'];
        }

        $max = (int)($this->appConfig['max_direcciones_paciente'] ?? 5);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM direcciones WHERE paciente_id = :pid AND activo = 1");
        $stmt->execute([':pid' => $pacienteId]);
        if ((int)$stmt->fetchColumn() >= $max) {
            return ['success' => false, 'message' => "Has alcanzado el máximo de {$max} direcciones activas."];
        }

        try {
            $stmtC = $this->db->prepare("SELECT COUNT(*) FROM direcciones WHERE paciente_id = :pid AND activo = 1");
            $stmtC->execute([':pid' => $pacienteId]);
            $esPrimera = ((int)$stmtC->fetchColumn() === 0);

            $stmtI = $this->db->prepare(
                "INSERT INTO direcciones
                    (paciente_id, etiqueta, direccion, complemento, ciudad_id, barrio, indicaciones, principal, activo)
                 VALUES
                    (:pid, :etiqueta, :direccion, :complemento, :ciudad_id, :barrio, :indicaciones, :principal, 1)"
            );
            $stmtI->execute([
                ':pid'          => $pacienteId,
                ':etiqueta'     => trim((string)($data['etiqueta'] ?? '')) ?: 'Dirección',
                ':direccion'    => $direccion,
                ':complemento'  => trim((string)($data['complemento'] ?? '')) ?: null,
                ':ciudad_id'    => $ciudadId,
                ':barrio'       => trim((string)($data['barrio'] ?? '')) ?: null,
                ':indicaciones' => trim((string)($data['indicaciones'] ?? '')) ?: null,
                ':principal'    => $esPrimera ? 1 : 0,
            ]);

            $direccionId = (int)$this->db->lastInsertId();
            $this->solicitudModel->logAuditoria($usuarioId, 'crear_direccion', 'direcciones', $direccionId, [
                'paciente_id' => $pacienteId
            ]);
        } catch (Throwable $e) {
            error_log('PerfilPaciente crearDireccion: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al registrar la dirección (verifica la ciudad seleccionada).'];
        }

        return ['success' => true, 'message' => 'Dirección registrada correctamente.'];
    }

    public function toggleDireccion(int $usuarioId, int $direccionId): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }

        $stmt = $this->db->prepare(
            "UPDATE direcciones SET activo = IF(activo = 1, 0, 1), principal = 0
             WHERE id = :did AND paciente_id = :pid"
        );
        $stmt->execute([':did' => $direccionId, ':pid' => (int)$paciente['id']]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'Dirección no encontrada.'];
        }

        $this->solicitudModel->logAuditoria($usuarioId, 'toggle_direccion', 'direcciones', $direccionId, []);

        return ['success' => true, 'message' => 'Estado de la dirección actualizado.'];
    }

    public function marcarDireccionPrincipal(int $usuarioId, int $direccionId): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }
        $pacienteId = (int)$paciente['id'];

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "UPDATE direcciones SET principal = 0 WHERE paciente_id = :pid"
            );
            $stmt->execute([':pid' => $pacienteId]);

            $stmt = $this->db->prepare(
                "UPDATE direcciones SET principal = 1
                 WHERE id = :did AND paciente_id = :pid AND activo = 1"
            );
            $stmt->execute([':did' => $direccionId, ':pid' => $pacienteId]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'La dirección no existe o está inactiva.'];
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PerfilPaciente marcarDireccionPrincipal: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno.'];
        }

        return ['success' => true, 'message' => 'Dirección principal actualizada.'];
    }

    // ================================================================
    // Contactos de emergencia (Dominio 02, Fase P-1)
    // ================================================================

    public function crearContacto(int $usuarioId, array $data): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }
        $pacienteId = (int)$paciente['id'];

        $nombre   = trim((string)($data['nombre'] ?? ''));
        $telefono = trim((string)($data['telefono'] ?? ''));
        if ($nombre === '' || $telefono === '') {
            return ['success' => false, 'message' => 'Nombre y teléfono del contacto son obligatorios.'];
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM contactos_emergencia WHERE paciente_id = :pid");
        $stmt->execute([':pid' => $pacienteId]);
        $existentes = (int)$stmt->fetchColumn();
        if ($existentes >= 5) {
            return ['success' => false, 'message' => 'Máximo 5 contactos de emergencia.'];
        }

        try {
            $stmtI = $this->db->prepare(
                "INSERT INTO contactos_emergencia (paciente_id, nombre, parentesco, telefono, telefono_alt, es_principal)
                 VALUES (:pid, :nombre, :parentesco, :tel, :tel_alt, :principal)"
            );
            $stmtI->execute([
                ':pid'        => $pacienteId,
                ':nombre'     => $nombre,
                ':parentesco' => trim((string)($data['parentesco'] ?? '')) ?: null,
                ':tel'        => $telefono,
                ':tel_alt'    => trim((string)($data['telefono_alt'] ?? '')) ?: null,
                ':principal'  => $existentes === 0 ? 1 : 0,
            ]);
            $this->solicitudModel->logAuditoria($usuarioId, 'crear_contacto_emergencia', 'contactos_emergencia', (int)$this->db->lastInsertId(), [
                'paciente_id' => $pacienteId
            ]);
        } catch (Throwable $e) {
            error_log('PerfilPaciente crearContacto: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al registrar el contacto.'];
        }

        return ['success' => true, 'message' => 'Contacto de emergencia registrado.'];
    }

    public function eliminarContacto(int $usuarioId, int $contactoId): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }

        $stmt = $this->db->prepare(
            "DELETE FROM contactos_emergencia WHERE id = :id AND paciente_id = :pid"
        );
        $stmt->execute([':id' => $contactoId, ':pid' => (int)$paciente['id']]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'Contacto no encontrado.'];
        }

        $this->solicitudModel->logAuditoria($usuarioId, 'eliminar_contacto_emergencia', 'contactos_emergencia', $contactoId, []);
        return ['success' => true, 'message' => 'Contacto eliminado.'];
    }

    public function contactoPrincipal(int $usuarioId, int $contactoId): array
    {
        $paciente = $this->pacienteModel->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return ['success' => false, 'message' => 'Perfil de paciente no encontrado.'];
        }
        $pacienteId = (int)$paciente['id'];

        $this->db->prepare("UPDATE contactos_emergencia SET es_principal = 0 WHERE paciente_id = :pid")
            ->execute([':pid' => $pacienteId]);
        $stmt = $this->db->prepare(
            "UPDATE contactos_emergencia SET es_principal = 1 WHERE id = :id AND paciente_id = :pid"
        );
        $stmt->execute([':id' => $contactoId, ':pid' => $pacienteId]);

        return $stmt->rowCount() > 0
            ? ['success' => true, 'message' => 'Contacto principal actualizado.']
            : ['success' => false, 'message' => 'Contacto no encontrado.'];
    }
}
