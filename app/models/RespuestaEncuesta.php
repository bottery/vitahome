<?php

declare(strict_types=1);

namespace App\Models;

/**
 * VitaHome MVP 1.0 — Modelo RespuestaEncuesta (CQTP-01)
 *
 * Modelo oficial para la tabla `respuestas_encuesta`.
 * Almacena respuestas individuales (pregunta ↔ puntuación) de cada encuesta.
 *
 * Tabla: respuestas_encuesta
 * Migración: 004_epic07_calidad_icv.sql
 *
 * Flujo:
 *   Controller → CalidadService → RespuestaEncuesta (este modelo) → PDO → MySQL
 *
 * Relaciones:
 *   respuestas_encuesta.encuesta_id → encuestas.id (CASCADE)
 *   respuestas_encuesta.pregunta_id → preguntas_encuesta.id
 *
 * Constraints:
 *   UNIQUE(encuesta_id, pregunta_id) — una respuesta por pregunta
 *   CHECK(puntuacion BETWEEN 1 AND 5)
 *
 * @package App\Models
 * @version 1.0.0
 * @author  Backend PHP VitaHome (Recovery CQTP-01)
 */
class RespuestaEncuesta extends BaseModel
{
    protected string $table = 'respuestas_encuesta';
    protected string $primaryKey = 'id';

    protected array $fillable = [
        'encuesta_id',
        'pregunta_id',
        'puntuacion',
    ];

    // ================================================================
    // Inserción de respuestas
    // ================================================================

    /**
     * Inserta un lote de respuestas para una encuesta.
     *
     * Cada respuesta es un par [pregunta_id => puntuacion].
     * Este método NO gestiona transacciones — el Service las gestiona.
     *
     * @param int                 $encuestaId ID de la encuesta
     * @param array<int, int>     $respuestas [pregunta_id => puntuacion]
     *
     * @return float Promedio de puntuación calculado
     */
    public function insertarLote(int $encuestaId, array $respuestas): float
    {
        $sql = "INSERT INTO respuestas_encuesta (encuesta_id, pregunta_id, puntuacion)
                VALUES (:encuesta_id, :pregunta_id, :puntuacion)";

        $totalPuntos = 0;
        $totalRespuestas = 0;

        foreach ($respuestas as $preguntaId => $puntuacion) {
            $this->execute($sql, [
                ':encuesta_id' => $encuestaId,
                ':pregunta_id' => (int) $preguntaId,
                ':puntuacion'  => (int) $puntuacion,
            ]);

            $totalPuntos += (int) $puntuacion;
            $totalRespuestas++;
        }

        return $totalRespuestas > 0
            ? round($totalPuntos / $totalRespuestas, 2)
            : 0.0;
    }

    // ================================================================
    // Consultas
    // ================================================================

    /**
     * Obtiene todas las respuestas de una encuesta específica.
     *
     * @param int $encuestaId ID de la encuesta
     *
     * @return array<int, array<string, mixed>> Respuestas con detalle de pregunta
     */
    public function getRespuestasPorEncuesta(int $encuestaId): array
    {
        $sql = "SELECT 
                    r.id,
                    r.pregunta_id,
                    r.puntuacion,
                    p.codigo,
                    p.texto
                FROM respuestas_encuesta r
                INNER JOIN preguntas_encuesta p ON r.pregunta_id = p.id
                WHERE r.encuesta_id = :encuesta_id
                ORDER BY p.orden ASC";

        return $this->query($sql, [':encuesta_id' => $encuestaId]);
    }
}
