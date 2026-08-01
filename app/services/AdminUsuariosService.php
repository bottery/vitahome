<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;
use Exception;
use RuntimeException;
use App\Helpers\BusinessConstants;
use App\Models\Auditoria;

/**
 * Servicio de Gestión de Usuarios para el SuperAdministrador
 *
 * Encapsula la lógica de negocio para el Slice 6.2 (Épica 06).
 */
class AdminUsuariosService
{
    private PDO $db;
    private Auditoria $auditoria;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->auditoria = new Auditoria();
    }

    /**
     * Obtiene la lista de usuarios con paginación Server-Side (DA-07)
     * y ordenamiento determinístico (DA-08).
     *
     * @param int $page
     * @param int $limit
     * @return array<string, mixed>
     */
    public function getUsuariosPaginated(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        // COUNT independiente
        $stmtCount = $this->db->query("SELECT COUNT(*) FROM usuarios");
        $total = (int) $stmtCount->fetchColumn();

        // Consulta con ORDER BY id DESC y LIMIT/OFFSET
        $sql = "SELECT u.id, u.email, u.nombre, u.apellido, u.documento_numero, u.activo, r.nombre AS rol_nombre 
                FROM usuarios u
                INNER JOIN roles r ON u.rol_id = r.id
                ORDER BY u.id DESC
                LIMIT :limit OFFSET :offset";
                
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalPages = ceil($total / $limit);

        return [
            'data'         => $usuarios,
            'total'        => $total,
            'current_page' => $page,
            'total_pages'  => $totalPages,
            'limit'        => $limit,
        ];
    }

    /**
     * Obtiene un usuario específico para vista de solo lectura (DA-04).
     *
     * @param int $id
     * @return array<string, mixed>
     * @throws RuntimeException Si el usuario no existe (404)
     */
    public function getUsuarioById(int $id): array
    {
        $sql = "SELECT u.id, u.email, u.nombre, u.apellido, u.telefono, u.documento_tipo, 
                       u.documento_numero, u.activo, u.ultimo_login, u.fecha_creacion, 
                       r.nombre AS rol_nombre, u.rol_id
                FROM usuarios u
                INNER JOIN roles r ON u.rol_id = r.id
                WHERE u.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            throw new RuntimeException("Usuario no encontrado", 404);
        }

        return $usuario;
    }

    /**
     * Restablecimiento seguro de contraseña (DA-01, DA-09).
     * 
     * @param int $usuarioId
     * @param int $adminId
     * @param string|null $ip
     * @return string Contraseña temporal generada
     * @throws RuntimeException
     */
    public function resetPassword(int $usuarioId, int $adminId, ?string $ip): string
    {
        $usuario = $this->getUsuarioById($usuarioId); // Validar existencia

        // Evitar auto-reset para admin (regla implícita de seguridad, aunque el requerimiento dice "auto-bloqueo", extender a acciones destructivas)
        if ($usuarioId === $adminId) {
            throw new RuntimeException("No puedes restablecer tu propia contraseña desde este módulo.", 403);
        }

        // Generar contraseña segura (DA-01, DA-09) - Min 12 chars
        $tempPassword = bin2hex(random_bytes(6)); // 12 caracteres hex
        $hash = password_hash($tempPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $this->db->beginTransaction();

        try {
            $sql = "UPDATE usuarios SET password_hash = :hash, fecha_actualizacion = NOW() WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':hash', $hash, PDO::PARAM_STR);
            $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
            $stmt->execute();

            // Auditoría (DA-03)
            $this->auditoria->log(
                $adminId,
                'reset_password',
                'usuarios',
                $usuarioId,
                null,
                null, // Nunca guardar hash ni contraseña (DA-03)
                $ip,
                'Sistema Admin'
            );

            $this->db->commit();

            return $tempPassword; // Única vez que se muestra
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new RuntimeException("Error al restablecer contraseña: " . $e->getMessage(), 500);
        }
    }

    /**
     * Alterna el estado activo/inactivo de un usuario (DA-02).
     *
     * @param int $usuarioId
     * @param int $adminId
     * @param string|null $ip
     * @return bool Nuevo estado del usuario
     * @throws RuntimeException
     */
    public function toggleStatus(int $usuarioId, int $adminId, ?string $ip): bool
    {
        $usuario = $this->getUsuarioById($usuarioId);

        // Protección contra auto-bloqueo
        if ($usuarioId === $adminId) {
            throw new RuntimeException("No puedes modificar tu propio estado.", 403);
        }

        $nuevoEstado = $usuario['activo'] ? 0 : 1;

        // Si se intenta desactivar, verificar procesos activos (DA-02)
        if ($nuevoEstado === 0) {
            $this->checkActiveProcesses((int) $usuario['rol_id'], $usuarioId);
        }

        $this->db->beginTransaction();

        try {
            // I-2: la columna espejo y la máquina de estados van juntas
            // (activar/desactivar operativo = activo/suspendido de la cuenta)
            $sql = "UPDATE usuarios SET activo = :activo,
                        estado = IF(:activo2 = 1, 'activo', 'suspendido'),
                        fecha_actualizacion = NOW()
                    WHERE id = :id AND estado NOT IN ('bloqueado', 'eliminado')";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':activo', $nuevoEstado, PDO::PARAM_INT);
            $stmt->bindValue(':activo2', $nuevoEstado, PDO::PARAM_INT);
            $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException("La cuenta está bloqueada o eliminada: gestiónala desde 'Cuenta y sesiones'.", 409);
            }

            // Auditoría (DA-03)
            $this->auditoria->log(
                $adminId,
                $nuevoEstado ? 'activar_usuario' : 'desactivar_usuario',
                'usuarios',
                $usuarioId,
                ['activo' => $usuario['activo']],
                ['activo' => $nuevoEstado],
                $ip,
                'Sistema Admin'
            );

            $this->db->commit();

            return (bool) $nuevoEstado;
        } catch (Exception $e) {
            $this->db->rollBack();
            // Propagar excepciones de lógica (409) limpiamente
            if ($e->getCode() === 409) {
                throw $e;
            }
            throw new RuntimeException("Error al cambiar estado: " . $e->getMessage(), 500);
        }
    }

    /**
     * Roles que el actor puede otorgar al crear usuarios internos.
     * Los pacientes se registran solos — nunca se crean desde aquí.
     *
     *   - Superadmin (rol 5): todos los internos, incluido otro superadmin.
     *   - Admin (rol 4):      internos salvo superadmin.
     *   - Coordinador (rol 3): SOLO profesionales (decisión de negocio).
     *
     * @return int[] IDs de rol permitidos para este actor
     */
    public function rolesQuePuedeCrear(int $actorId): array
    {
        $stmt = $this->db->prepare("SELECT rol_id FROM usuario_roles WHERE usuario_id = :uid");
        $stmt->execute([':uid' => $actorId]);
        $rolesActor = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));

        if (in_array(BusinessConstants::ROL_SUPERADMIN, $rolesActor, true)) {
            return [
                BusinessConstants::ROL_PROFESIONAL,
                BusinessConstants::ROL_COORDINADOR,
                BusinessConstants::ROL_ADMIN,
                BusinessConstants::ROL_SUPERADMIN,
                BusinessConstants::ROL_AUDITOR,
                BusinessConstants::ROL_CONTABILIDAD,
            ];
        }
        if (in_array(BusinessConstants::ROL_ADMIN, $rolesActor, true)) {
            return [
                BusinessConstants::ROL_PROFESIONAL,
                BusinessConstants::ROL_COORDINADOR,
                BusinessConstants::ROL_ADMIN,
                BusinessConstants::ROL_AUDITOR,
                BusinessConstants::ROL_CONTABILIDAD,
            ];
        }
        if (in_array(BusinessConstants::ROL_COORDINADOR, $rolesActor, true)) {
            return [BusinessConstants::ROL_PROFESIONAL];
        }
        return [];
    }

    /**
     * Crea un usuario interno (profesional o coordinador) con contraseña temporal.
     *
     * Para profesionales crea además el perfil operativo mínimo:
     * fila en `profesionales`, especialidad, modalidades y tarifa por modalidad,
     * de forma que el nuevo profesional pueda ser encontrado por el MCAI apenas
     * configure su disponibilidad.
     *
     * @return array{usuario_id: int, password_temporal: string}
     * @throws RuntimeException
     */
    public function crearUsuario(array $data, int $adminId, ?string $ip): array
    {
        $rolId = (int)($data['rol_id'] ?? 0);
        if (!in_array($rolId, $this->rolesQuePuedeCrear($adminId), true)) {
            throw new RuntimeException(
                $rolId === BusinessConstants::ROL_SUPERADMIN
                    ? "Solo un superadministrador puede crear otro superadministrador."
                    : "No tienes autorización para crear usuarios con ese rol.",
                403
            );
        }

        $nombre    = trim((string)($data['nombre'] ?? ''));
        $apellido  = trim((string)($data['apellido'] ?? ''));
        $email     = strtolower(trim((string)($data['email'] ?? '')));
        $docTipo   = (string)($data['documento_tipo'] ?? 'CC');
        $docNumero = trim((string)($data['documento_numero'] ?? ''));
        $telefono  = trim((string)($data['telefono'] ?? ''));

        if ($nombre === '' || $apellido === '' || $docNumero === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Nombre, apellido, documento y un correo válido son obligatorios.", 422);
        }

        // Unicidad
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email OR documento_numero = :doc");
        $stmt->execute([':email' => $email, ':doc' => $docNumero]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException("Ya existe un usuario con ese correo o documento.", 409);
        }

        // Datos de profesional
        $especialidadId = (int)($data['especialidad_id'] ?? 0);
        $modalidades    = array_filter(array_map('intval', (array)($data['modalidades'] ?? [])));
        $tarifaMonto    = (float)($data['tarifa'] ?? 0);

        if ($rolId === BusinessConstants::ROL_PROFESIONAL) {
            if ($especialidadId <= 0 || empty($modalidades) || $tarifaMonto <= 0) {
                throw new RuntimeException("Para un profesional debes indicar especialidad, al menos una modalidad y la tarifa del servicio.", 422);
            }
        }

        $tempPassword = bin2hex(random_bytes(6)); // 12 caracteres hex
        $hash = password_hash($tempPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $this->db->beginTransaction();
        try {
            $sql = "INSERT INTO usuarios (rol_id, email, password_hash, nombre, apellido, telefono, documento_tipo, documento_numero, activo, email_verificado)
                    VALUES (:rol, :email, :hash, :nombre, :apellido, :tel, :doc_tipo, :doc_num, 1, 1)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':rol'      => $rolId,
                ':email'    => $email,
                ':hash'     => $hash,
                ':nombre'   => $nombre,
                ':apellido' => $apellido,
                ':tel'      => $telefono !== '' ? $telefono : null,
                ':doc_tipo' => $docTipo,
                ':doc_num'  => $docNumero,
            ]);
            $usuarioId = (int)$this->db->lastInsertId();

            // RBAC (Fase I-1): usuario_roles es la fuente de autorización
            $stmt = $this->db->prepare(
                "INSERT IGNORE INTO usuario_roles (usuario_id, rol_id, asignado_por) VALUES (:uid, :rol, :actor)"
            );
            $stmt->execute([':uid' => $usuarioId, ':rol' => $rolId, ':actor' => $adminId]);

            if ($rolId === BusinessConstants::ROL_PROFESIONAL) {
                $stmt = $this->db->prepare(
                    "INSERT INTO profesionales (usuario_id, registro_medico, titulo_profesional, perfil_completo, disponible, acepta_nuevas_solicitudes)
                     VALUES (:uid, :registro, :titulo, 1, 1, 1)"
                );
                $stmt->execute([
                    ':uid'      => $usuarioId,
                    ':registro' => trim((string)($data['registro_medico'] ?? '')) ?: null,
                    ':titulo'   => trim((string)($data['titulo_profesional'] ?? '')) ?: null,
                ]);
                $profesionalId = (int)$this->db->lastInsertId();

                $stmt = $this->db->prepare("INSERT INTO profesional_especialidad (profesional_id, especialidad_id) VALUES (:pid, :eid)");
                $stmt->execute([':pid' => $profesionalId, ':eid' => $especialidadId]);

                $stmtMod = $this->db->prepare("INSERT INTO profesional_modalidad (profesional_id, modalidad_id) VALUES (:pid, :mid)");
                $stmtTar = $this->db->prepare("INSERT INTO tarifas (profesional_id, modalidad_id, monto, moneda, activo) VALUES (:pid, :mid, :monto, 'COP', 1)");
                foreach ($modalidades as $modId) {
                    $stmtMod->execute([':pid' => $profesionalId, ':mid' => $modId]);
                    $stmtTar->execute([':pid' => $profesionalId, ':mid' => $modId, ':monto' => $tarifaMonto]);
                }
            }

            $this->auditoria->log(
                $adminId,
                'crear_usuario',
                'usuarios',
                $usuarioId,
                null,
                ['rol_id' => $rolId, 'email' => $email],
                $ip,
                'Sistema Admin'
            );

            $this->db->commit();

            return ['usuario_id' => $usuarioId, 'password_temporal' => $tempPassword];
        } catch (Exception $e) {
            $this->db->rollBack();
            if ((int)$e->getCode() >= 400) {
                throw $e;
            }
            throw new RuntimeException("Error al crear el usuario: " . $e->getMessage(), 500);
        }
    }

    /**
     * Verifica que el usuario no tenga procesos activos antes de ser desactivado (DA-02).
     *
     * @param int $rolId
     * @param int $usuarioId
     * @throws RuntimeException Con código HTTP 409
     */
    private function checkActiveProcesses(int $rolId, int $usuarioId): void
    {
        if ($rolId === BusinessConstants::ROL_PROFESIONAL) {
            // Verificar solicitudes asignadas no finalizadas (estados activos)
            $sql = "SELECT COUNT(*) FROM solicitudes 
                    WHERE profesional_id = :id 
                    AND estado_id NOT IN (:est_rechazada, :est_comp, :est_canc)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
            $stmt->bindValue(':est_rechazada', BusinessConstants::SOLICITUD_RECHAZADA, PDO::PARAM_INT);
            $stmt->bindValue(':est_comp', BusinessConstants::SOLICITUD_COMPLETADA, PDO::PARAM_INT);
            $stmt->bindValue(':est_canc', BusinessConstants::SOLICITUD_CANCELADA, PDO::PARAM_INT);
            $stmt->execute();
            
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException("El profesional tiene solicitudes en curso o asignadas. No puede ser desactivado.", 409);
            }
        } elseif ($rolId === BusinessConstants::ROL_PACIENTE) {
            // Verificar solicitudes del paciente no finalizadas
            $sql = "SELECT COUNT(*) FROM solicitudes 
                    WHERE paciente_id = :id 
                    AND estado_id NOT IN (:est_rechazada, :est_comp, :est_canc)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $usuarioId, PDO::PARAM_INT);
            $stmt->bindValue(':est_rechazada', BusinessConstants::SOLICITUD_RECHAZADA, PDO::PARAM_INT);
            $stmt->bindValue(':est_comp', BusinessConstants::SOLICITUD_COMPLETADA, PDO::PARAM_INT);
            $stmt->bindValue(':est_canc', BusinessConstants::SOLICITUD_CANCELADA, PDO::PARAM_INT);
            $stmt->execute();
            
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException("El paciente tiene solicitudes activas o atenciones en proceso. No puede ser desactivado.", 409);
            }
        }
    }
}
