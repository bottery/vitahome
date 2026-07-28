<?php

declare(strict_types=1);

namespace App\Models;

/**
 * VitaHome MVP 1.0 — Modelo PreguntaEncuesta (CQTP-01)
 *
 * Modelo oficial para la tabla `preguntas_encuesta`.
 * Catálogo maestro de preguntas bidireccionales de calidad.
 *
 * Tabla: preguntas_encuesta
 * Migración: 004_epic07_calidad_icv.sql
 *
 * Flujo:
 *   Controller → CalidadService → PreguntaEncuesta (este modelo) → PDO → MySQL
 *
 * @package App\Models
 * @version 2.0.0
 * @author  Backend PHP VitaHome (Recovery CQTP-01)
 */
class PreguntaEncuesta extends BaseModel
{
    protected string $table = 'preguntas_encuesta';
    protected string $primaryKey = 'id';
    protected ?string $activeColumn = 'activo';

    protected array $fillable = [
        'direccion',
        'codigo',
        'texto',
        'descripcion',
        'orden',
        'activo',
    ];

    // ================================================================
    // Consultas del catálogo
    // ================================================================

    /**
     * Retorna todas las preguntas activas para una dirección específica.
     *
     * @param string $direccion 'paciente_a_profesional' o 'profesional_a_paciente'
     *
     * @return array<int, array<string, mixed>> Preguntas ordenadas por orden ASC
     */
    public function getActivasPorDireccion(string $direccion): array
    {
        $sql = "SELECT id, codigo, texto, descripcion, orden 
                FROM preguntas_encuesta 
                WHERE direccion = :direccion 
                  AND activo = 1 
                ORDER BY orden ASC";

        return $this->query($sql, [':direccion' => $direccion]);
    }

    /**
     * Obtiene los IDs de todas las preguntas activas para una dirección.
     *
     * Útil para validar que las respuestas enviadas correspondan
     * a preguntas válidas antes de insertarlas.
     *
     * @param string $direccion 'paciente_a_profesional' o 'profesional_a_paciente'
     *
     * @return array<int, int> Lista de IDs válidos
     */
    public function getIdsActivasPorDireccion(string $direccion): array
    {
        $sql = "SELECT id FROM preguntas_encuesta 
                WHERE direccion = :direccion 
                  AND activo = 1";

        $rows = $this->query($sql, [':direccion' => $direccion]);

        return array_map(fn(array $row): int => (int) $row['id'], $rows);
    }
}
