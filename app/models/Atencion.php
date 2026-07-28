<?php

namespace App\Models;

use Core\Model;

/**
 * Modelo para Atenciones y Adjuntos Clínicos (Historia Clínica)
 */
class Atencion extends Model
{
    /**
     * Inicia el contexto clínico (crea la atención base vacía).
     */
    public function iniciarContexto(int $solicitudId, int $profesionalId): int
    {
        $sql = "INSERT INTO atenciones 
                (solicitud_id, profesional_id, fecha_inicio, estado_id, fecha_creacion, fecha_actualizacion) 
                VALUES 
                (:solicitud_id, :profesional_id, NOW(), 7, NOW(), NOW())";
        
        $this->execute($sql, [
            ':solicitud_id' => $solicitudId,
            ':profesional_id' => $profesionalId
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Inserta una nueva atención clínica
     * @return int ID de la atención insertada
     */
    public function insertAtencion(array $data): int
    {
        $sql = "INSERT INTO atenciones 
                (solicitud_id, profesional_id, fecha_inicio, fecha_fin, diagnostico, tratamiento, 
                 observaciones, recomendaciones, requiere_seguimiento, fecha_seguimiento, notas_seguimiento, estado_id, fecha_creacion, fecha_actualizacion) 
                VALUES 
                (:solicitud_id, :profesional_id, :fecha_inicio, NOW(), :diagnostico, :tratamiento, 
                 :observaciones, :recomendaciones, :requiere_seguimiento, :fecha_seguimiento, :notas_seguimiento, :estado_id, NOW(), NOW())";
        
        $this->execute($sql, [
            ':solicitud_id' => $data['solicitud_id'],
            ':profesional_id' => $data['profesional_id'],
            ':fecha_inicio' => $data['fecha_inicio'],
            ':diagnostico' => $data['diagnostico'],
            ':tratamiento' => $data['tratamiento'],
            ':observaciones' => $data['observaciones'] ?? null,
            ':recomendaciones' => $data['recomendaciones'] ?? null,
            ':requiere_seguimiento' => $data['requiere_seguimiento'] ?? 0,
            ':fecha_seguimiento' => $data['fecha_seguimiento'] ?? null,
            ':notas_seguimiento' => $data['notas_seguimiento'] ?? null,
            ':estado_id' => 14 // Completada
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Inserta un adjunto clínico
     */
    public function insertAdjunto(array $data): int
    {
        $sql = "INSERT INTO adjuntos_clinicos 
                (atencion_id, tipo, nombre_archivo, ruta_archivo, mime_type, tamano_bytes, descripcion, subido_por, fecha_creacion) 
                VALUES 
                (:atencion_id, :tipo, :nombre_archivo, :ruta_archivo, :mime_type, :tamano_bytes, :descripcion, :subido_por, NOW())";
        
        $this->execute($sql, [
            ':atencion_id' => $data['atencion_id'],
            ':tipo' => $data['tipo'],
            ':nombre_archivo' => $data['nombre_archivo'],
            ':ruta_archivo' => $data['ruta_archivo'],
            ':mime_type' => $data['mime_type'],
            ':tamano_bytes' => $data['tamano_bytes'],
            ':descripcion' => $data['descripcion'] ?? null,
            ':subido_por' => $data['subido_por']
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Bloquea y recupera la atención con candado pesimista.
     * HOTFIX R2.2-001: Previene Lost Update durante guardado concurrente.
     */
    public function findForUpdate(int $atencionId, int $profesionalId): ?array
    {
        $sql = "SELECT id, solicitud_id, profesional_id, estado_id, observaciones
                FROM atenciones 
                WHERE id = :id AND profesional_id = :profesional_id 
                FOR UPDATE";
        return $this->queryOne($sql, [
            ':id' => $atencionId,
            ':profesional_id' => $profesionalId
        ]);
    }

    /**
     * Guarda el progreso de la historia clínica sin cerrarla (Borrador).
     * HOTFIX R2.2-001: Incluye fecha_actualizacion = NOW().
     */
    public function guardarBorrador(int $atencionId, array $data): bool
    {
        // En MVP, guardamos anamnesis, signos_vitales, examen_fisico en observaciones
        // codificado como JSON para mantener el esquema existente.
        $observacionesData = [
            'anamnesis'      => $data['anamnesis'] ?? '',
            'signos_vitales' => $data['signos_vitales'] ?? '',
            'examen_fisico'  => $data['examen_fisico'] ?? '',
            'observaciones'  => $data['observaciones'] ?? ''
        ];
        
        $sql = "UPDATE atenciones SET 
                diagnostico = :diagnostico,
                tratamiento = :tratamiento,
                observaciones = :observaciones_json,
                fecha_actualizacion = NOW()
                WHERE id = :atencion_id";
                
        return $this->execute($sql, [
            ':diagnostico'        => $data['diagnostico'] ?? '',
            ':tratamiento'        => $data['tratamiento'] ?? '',
            ':observaciones_json' => json_encode($observacionesData),
            ':atencion_id'        => $atencionId
        ]);
    }

    /**
     * Obtiene el detalle de la atención, desempaquetando el JSON de observaciones.
     */
    public function getDetalle(int $atencionId): ?array
    {
        $sql = "SELECT * FROM atenciones WHERE id = :id LIMIT 1";
        $row = $this->queryOne($sql, [':id' => $atencionId]);
        if ($row) {
            $obs = json_decode($row['observaciones'] ?? '{}', true);
            if (!is_array($obs)) {
                $obs = ['observaciones' => $row['observaciones']];
            }
            $row['anamnesis'] = $obs['anamnesis'] ?? '';
            $row['signos_vitales'] = $obs['signos_vitales'] ?? '';
            $row['examen_fisico'] = $obs['examen_fisico'] ?? '';
            $row['observaciones_texto'] = $obs['observaciones'] ?? '';
        }
        return $row;
    }

    /**
     * Obtiene el detalle de la atención con candado pesimista (FOR UPDATE).
     */
    public function getDetalleForUpdate(int $atencionId): ?array
    {
        $sql = "SELECT * FROM atenciones WHERE id = :id LIMIT 1 FOR UPDATE";
        $row = $this->queryOne($sql, [':id' => $atencionId]);
        if ($row) {
            $obs = json_decode($row['observaciones'] ?? '{}', true);
            if (!is_array($obs)) {
                $obs = ['observaciones' => $row['observaciones']];
            }
            $row['anamnesis'] = $obs['anamnesis'] ?? '';
            $row['signos_vitales'] = $obs['signos_vitales'] ?? '';
            $row['examen_fisico'] = $obs['examen_fisico'] ?? '';
            $row['observaciones_texto'] = $obs['observaciones'] ?? '';
        }
        return $row;
    }

    /**
     * Obtiene la última atención asociada a una solicitud.
     */
    public function findUltimaBySolicitud(int $solicitudId): ?array
    {
        $sql = "SELECT * FROM atenciones WHERE solicitud_id = :sid ORDER BY id DESC LIMIT 1";
        return $this->queryOne($sql, [':sid' => $solicitudId]);
    }

    /**
     * Cierra la atención clínica y registra la fecha de fin.
     */
    public function cerrarAtencion(int $atencionId): bool
    {
        $sql = "UPDATE atenciones SET estado_id = 14, fecha_fin = NOW(), fecha_actualizacion = NOW() WHERE id = :id";
        return $this->execute($sql, [':id' => $atencionId]);
    }
}
