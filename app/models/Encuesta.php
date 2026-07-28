<?php

declare(strict_types=1);

namespace App\Models;

/**
 * VitaHome MVP 1.0 — Modelo Encuesta (CQTP-01)
 *
 * Modelo oficial para la tabla `encuestas`.
 * Gestiona encuestas bidireccionales de calidad post-atención.
 *
 * Tabla: encuestas
 * Migración: 004_epic07_calidad_icv.sql
 *
 * Flujo:
 *   Controller → CalidadService → Encuesta (este modelo) → PDO → MySQL
 *
 * Relaciones:
 *   encuestas.atencion_id         → atenciones.id
 *   encuestas.evaluador_usuario_id → usuarios.id
 *   encuestas.evaluado_usuario_id  → usuarios.id
 *
 * @package App\Models
 * @version 2.0.0
 * @author  Backend PHP VitaHome (Recovery CQTP-01)
 */
class Encuesta extends BaseModel
{
    protected string $table = 'encuestas';
    protected string $primaryKey = 'id';

    protected array $fillable = [
        'atencion_id',
        'evaluador_usuario_id',
        'evaluado_usuario_id',
        'direccion',
        'estado',
        'puntuacion_promedio',
        'comentario_general',
        'congelada',
        'motivo_congelamiento',
    ];

    /**
     * Verifica si ya existen encuestas para una atención.
     * HOTFIX R2.5-001: Guarda de idempotencia.
     */
    public function existsByAtencionId(int $atencionId): bool
    {
        $sql = "SELECT 1 FROM encuestas WHERE atencion_id = :atencion_id LIMIT 1";
        $result = $this->queryOne($sql, [':atencion_id' => $atencionId]);
        return !empty($result);
    }

    /**
     * Crea las encuestas bidireccionales automáticas al finalizar una atención.
     * HOTFIX R2.5-001: Idempotencia completa — verifica existencia previa.
     *
     * Genera dos encuestas:
     *   1. Paciente evalúa a Profesional (paciente_a_profesional)
     *   2. Profesional evalúa a Paciente (profesional_a_paciente)
     *
     * @param int $atencionId            ID de la atención finalizada
     * @param int $pacienteUsuarioId     usuario_id del paciente
     * @param int $profesionalUsuarioId  usuario_id del profesional
     *
     * @return bool true si se crearon, false si ya existían (idempotente)
     */
    public function crearEncuestasBidireccionales(
        int $atencionId,
        int $pacienteUsuarioId,
        int $profesionalUsuarioId
    ): bool {
        $this->beginTransaction();

        try {
            // Guarda de idempotencia: verificar existencia previa
            if ($this->existsByAtencionId($atencionId)) {
                $this->commit();
                return false; // Ya existen, absorber silenciosamente
            }

            // Paciente evalúa a Profesional
            $this->create([
                'atencion_id'          => $atencionId,
                'evaluador_usuario_id' => $pacienteUsuarioId,
                'evaluado_usuario_id'  => $profesionalUsuarioId,
                'direccion'            => 'paciente_a_profesional',
                'estado'               => 'pendiente',
            ]);

            // Profesional evalúa a Paciente
            $this->create([
                'atencion_id'          => $atencionId,
                'evaluador_usuario_id' => $profesionalUsuarioId,
                'evaluado_usuario_id'  => $pacienteUsuarioId,
                'direccion'            => 'profesional_a_paciente',
                'estado'               => 'pendiente',
            ]);

            $this->commit();
            return true;
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // ================================================================
    // Consultas de encuestas pendientes
    // ================================================================

    /**
     * Obtiene encuestas pendientes de un usuario evaluador.
     *
     * Row Level Security: solo retorna encuestas donde el usuario
     * es el evaluador (evaluador_usuario_id).
     *
     * Expiración: excluye encuestas con más de 72 horas de antigüedad.
     *
     * @param int $usuarioId ID del usuario evaluador
     *
     * @return array<int, array<string, mixed>> Encuestas pendientes
     */
    public function getPendientesPorEvaluador(int $usuarioId): array
    {
        $sql = "SELECT
                    e.id AS encuesta_id,
                    e.atencion_id,
                    e.direccion,
                    e.evaluado_usuario_id,
                    e.fecha_creacion,
                    s.codigo AS solicitud_codigo,
                    s.fecha_solicitud AS fecha_servicio,
                    CONCAT(u_eval.nombre, ' ', u_eval.apellido) AS evaluado_nombre
                FROM encuestas e
                INNER JOIN atenciones a ON e.atencion_id = a.id
                INNER JOIN solicitudes s ON a.solicitud_id = s.id
                INNER JOIN usuarios u_eval ON e.evaluado_usuario_id = u_eval.id
                WHERE e.evaluador_usuario_id = :usuario_id
                  AND e.estado = 'pendiente'
                  AND e.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 72 HOUR)
                ORDER BY e.fecha_creacion ASC";

        return $this->query($sql, [':usuario_id' => $usuarioId]);
    }

    // ================================================================
    // Acceso con Row Level Security
    // ================================================================

    /**
     * Obtiene una encuesta verificando que el usuario sea el evaluador.
     *
     * Row Level Security: valida propiedad antes de retornar.
     *
     * @param int $encuestaId ID de la encuesta
     * @param int $usuarioId  ID del usuario evaluador
     *
     * @return array<string, mixed>|null Encuesta o null si no pertenece al usuario
     */
    public function getEncuestaDeEvaluador(int $encuestaId, int $usuarioId): ?array
    {
        $sql = "SELECT * FROM encuestas 
                WHERE id = :id 
                  AND evaluador_usuario_id = :evaluador_id 
                LIMIT 1";

        return $this->queryOne($sql, [
            ':id'           => $encuestaId,
            ':evaluador_id' => $usuarioId,
        ]);
    }

    // ================================================================
    // Actualización de estado
    // ================================================================

    /**
     * Marca una encuesta como respondida con su puntuación promedio y comentario.
     *
     * @param int         $encuestaId ID de la encuesta
     * @param float       $promedio   Puntuación promedio calculada
     * @param string|null $comentario Comentario general opcional
     *
     * @return bool true si se actualizó
     */
    public function marcarRespondida(int $encuestaId, float $promedio, ?string $comentario): bool
    {
        $sql = "UPDATE encuestas 
                SET estado = 'respondida', 
                    puntuacion_promedio = :promedio, 
                    comentario_general = :comentario 
                WHERE id = :id 
                  AND estado = 'pendiente'";

        return $this->execute($sql, [
            ':promedio'   => $promedio,
            ':comentario' => $comentario,
            ':id'         => $encuestaId,
        ]) > 0;
    }

    /**
     * Expira encuestas pendientes con más de 72 horas.
     *
     * @return int Número de encuestas expiradas
     */
    public function expirarAntiguas(): int
    {
        $sql = "UPDATE encuestas 
                SET estado = 'expirada' 
                WHERE estado = 'pendiente' 
                  AND fecha_creacion < DATE_SUB(NOW(), INTERVAL 72 HOUR)";

        return $this->execute($sql);
    }
}
