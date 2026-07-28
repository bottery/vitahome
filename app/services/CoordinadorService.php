<?php

namespace App\Services;

use App\Models\Solicitud;
use App\Models\Pago;

class CoordinadorService
{
    private Solicitud $solicitudModel;
    private Pago $pagoModel;
    private McaiService $mcaiService;

    public function __construct()
    {
        $this->solicitudModel = new Solicitud();
        $this->pagoModel = new Pago();
        $this->mcaiService = new McaiService();
    }

    public function getDashboardMetrics(): array
    {
        // Claves kpi_* alineadas con views/coordinador/dashboard.php
        $icv = null;
        try {
            $icv = (new IcvService())->getResumenGlobal();
        } catch (\Exception $e) {
            error_log('Coordinador dashboard ICV: ' . $e->getMessage());
        }

        return [
            'success' => true,
            'message' => 'Métricas obtenidas correctamente.',
            'data' => [
                'kpi_pagos_pendientes'        => $this->solicitudModel->countPagosPendientes(),
                'kpi_pendientes_asignacion'   => $this->solicitudModel->countPendientesAsignacion(),
                'kpi_profesionales_atendiendo'=> $this->solicitudModel->countProfesionalesAtendiendo(),
                'kpi_servicios_hoy'           => $this->solicitudModel->countServiciosDelDia(),
                'icv'                         => $icv,
                'actividad_reciente'          => $this->getActividadReciente()
            ],
            'errors' => null
        ];
    }

    /**
     * Últimas transiciones de estado de solicitudes (feed operativo).
     */
    private function getActividadReciente(int $limit = 8): array
    {
        $db = \Core\Database::getInstance();
        $limit = max(1, min(20, $limit));

        $stmt = $db->query(
            "SELECT se.fecha_creacion, se.motivo, s.codigo,
                    te.nombre AS estado_nuevo,
                    CONCAT(u.nombre, ' ', u.apellido) AS actor
             FROM solicitud_estados se
             INNER JOIN solicitudes s ON se.solicitud_id = s.id
             INNER JOIN tabla_estados te ON se.estado_nuevo_id = te.id
             LEFT JOIN usuarios u ON se.cambiado_por = u.id
             ORDER BY se.id DESC
             LIMIT {$limit}"
        );

        $actividad = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $actividad[] = [
                'titulo'      => $row['codigo'] . ' → ' . $row['estado_nuevo'],
                'descripcion' => trim(($row['motivo'] ?: 'Cambio de estado')
                                 . ($row['actor'] ? ' — ' . $row['actor'] : ' — Sistema')),
                'hora'        => date('d/m H:i', strtotime($row['fecha_creacion']))
            ];
        }

        return $actividad;
    }

    public function getBandejaTrabajo(): array
    {
        $solicitudes = $this->solicitudModel->findBandejaCoordinador();
        
        return [
            'success' => true,
            'message' => 'Bandeja obtenida correctamente.',
            'data' => $solicitudes,
            'errors' => null
        ];
    }

    public function validarPago(int $solicitudId, bool $esValido, string $motivo, int $coordinadorId, string $ip): array
    {
        try {
            $this->solicitudModel->beginTransaction();

            $pago = $this->pagoModel->findLastBySolicitud($solicitudId);
            if (!$pago) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'No hay pagos asociados a esta solicitud.', 'data' => null, 'errors' => null];
            }

            // 11 = Verificado, 12 = Rechazado
            $nuevoEstadoPago = $esValido ? 11 : 12;
            $this->pagoModel->updateEstado($solicitudId, $nuevoEstadoPago, $motivo, $coordinadorId);

            // Cambiar estado solicitud si es válido
            // Si es válido -> pendiente asignacion (asumamos que MCAI lo tomará o Coordinador)
            // Para el MVP y siguiendo Epic 04: "Validar: El dinero se asienta... la solicitud se transfiere instantáneamente al MCAI".
            // Para "Rechazar: Se devuelve al paciente" -> estado sigue siendo el mismo o cambia a "rechazada" o algo así.
            // Según la Epic 04: Creada -> Pago_En_Revision -> Pendiente_Asignacion
            // Usaremos 1 (Pendiente) para Pendiente_Asignacion
            if ($esValido) {
                // Cambiar estado a pendiente (ID 1)
                $this->solicitudModel->updateEstado($solicitudId, 1);
                
                // Log Estado
                $this->solicitudModel->logEstado([
                    'solicitud_id' => $solicitudId,
                    'estado_nuevo_id' => 1,
                    'cambiado_por' => $coordinadorId,
                    'motivo' => 'Pago validado, transferido a MCAI',
                    'ip' => $ip
                ]);
            } else {
                // Enviar a Esperando Paciente. No tenemos estado exacto de Esperando Paciente en BD, así que podríamos dejarlo en Pendiente (1) o crear log.
                // Logueamos rechazo de pago.
                $this->solicitudModel->logEstado([
                    'solicitud_id' => $solicitudId,
                    'estado_nuevo_id' => 1, // mantiene estado
                    'cambiado_por' => $coordinadorId,
                    'motivo' => 'Pago rechazado: ' . $motivo,
                    'ip' => $ip
                ]);
            }

            $this->solicitudModel->commit();

            return [
                'success' => true,
                'message' => 'Pago ' . ($esValido ? 'validado' : 'rechazado') . ' correctamente.',
                'data' => null,
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Error al validar pago: ' . $e->getMessage());
            return [
                'success' => false, 
                'message' => 'Error interno al procesar el pago.', 
                'data' => null, 
                'errors' => ['code' => 'TX_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    public function asignarProfesionalManual(int $solicitudId, int $profesionalId, int $coordinadorId, string $ip): array
    {
        $db = \Core\Database::getInstance();
        try {
            $this->solicitudModel->beginTransaction();

            // 0. LOCK GLOBAL POLICY: Profesional -> Solicitud -> Atencion
            $stmtLockProf = $db->prepare("SELECT id FROM profesionales WHERE id = :id FOR UPDATE");
            $stmtLockProf->execute([':id' => $profesionalId]);

            // 1. SELECT solicitud FOR UPDATE
            $stmtSol = $db->prepare("SELECT estado_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin FROM solicitudes WHERE id = :id FOR UPDATE");
            $stmtSol->execute([':id' => $solicitudId]);
            $solicitud = $stmtSol->fetch(\PDO::FETCH_ASSOC);

            if (!$solicitud) {
                throw new \Exception("La solicitud no existe.");
            }

            // 2. Validar estado = PENDIENTE_ASIGNACION (1) y profesional_id IS NULL
            if ($solicitud['estado_id'] != 1 || $solicitud['profesional_id'] !== null) {
                throw new \Exception("La solicitud ya no está pendiente de asignación o fue tomada por otro flujo.");
            }

            // 3. SELECT profesional FOR UPDATE con validaciones de negocio
            // Validar: activo, disponible, cobertura (modalidad) y especialidad
            $sqlProf = "
                SELECT p.id 
                FROM profesionales p
                INNER JOIN usuarios u ON p.usuario_id = u.id
                INNER JOIN profesional_especialidad pe ON p.id = pe.profesional_id
                INNER JOIN profesional_modalidad pm ON p.id = pm.profesional_id
                WHERE p.id = :pid
                  AND u.activo = 1 
                  AND p.disponible = 1
                  AND pe.especialidad_id = :esp_id
                  AND pm.modalidad_id = :mod_id
                FOR UPDATE
            ";
            $stmtProf = $db->prepare($sqlProf);
            $stmtProf->execute([
                ':pid' => $profesionalId,
                ':esp_id' => $solicitud['especialidad_id'],
                ':mod_id' => $solicitud['modalidad_id']
            ]);
            $profValid = $stmtProf->fetch(\PDO::FETCH_ASSOC);

            if (!$profValid) {
                throw new \Exception("El profesional seleccionado no está activo, no tiene disponibilidad, o no cumple los criterios de especialidad y cobertura.");
            }

            // 3.5. Validar conflictos de agenda mediante AvailabilityService
            $availabilityService = new \App\Services\AvailabilityService();
            $estadoDisp = $availabilityService->estaDisponible(
                $profesionalId,
                $solicitud['fecha_solicitud'],
                $solicitud['hora_inicio'],
                $solicitud['hora_fin']
            );

            if ($estadoDisp !== 'DISPONIBLE') {
                throw new \Exception("El profesional seleccionado no está disponible: " . $estadoDisp);
            }

            // 4. Actualizar solicitud
            $this->solicitudModel->updateProfesional($solicitudId, $profesionalId);
            $this->solicitudModel->updateEstado($solicitudId, 2); // 2 = Aceptada/Asignada

            // 5. Registrar estado
            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_nuevo_id' => 2,
                'cambiado_por' => $coordinadorId,
                'motivo' => 'Asignación manual por coordinador (Override MCAI)',
                'ip' => $ip
            ]);

            // 6. Registrar en auditoría
            $this->solicitudModel->logAuditoria(
                $coordinadorId, 
                'ASIGNACION_MANUAL', 
                'solicitudes', 
                $solicitudId, 
                [
                    'solicitud_id' => $solicitudId,
                    'profesional_id' => $profesionalId,
                    'coordinador_id' => $coordinadorId,
                    'estado_anterior' => $solicitud['estado_id'],
                    'estado_nuevo' => 2,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'motivo' => 'ASIGNACION_MANUAL'
                ]
            );

            $this->solicitudModel->commit();

            return [
                'success' => true,
                'message' => 'Profesional asignado manualmente.',
                'data' => null,
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Error al asignar profesional: ' . $e->getMessage());
            return [
                'success' => false, 
                'message' => $e->getMessage(), 
                'data' => null, 
                'errors' => ['code' => 'TX_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    public function reasignar(int $solicitudId, int $coordinadorId, string $ip): array
    {
        try {
            $this->solicitudModel->beginTransaction();

            // Liberar profesional
            $this->solicitudModel->updateProfesional($solicitudId, null);
            
            // Volver a pendiente (1)
            $this->solicitudModel->updateEstado($solicitudId, 1);

            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_nuevo_id' => 1,
                'cambiado_por' => $coordinadorId,
                'motivo' => 'Reasignación solicitada por Coordinador',
                'ip' => $ip
            ]);

            $this->solicitudModel->commit();

            return [
                'success' => true,
                'message' => 'Solicitud enviada a reasignación.',
                'data' => null,
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Error al reasignar solicitud: ' . $e->getMessage());
            return [
                'success' => false, 
                'message' => 'Error interno al reasignar la solicitud.', 
                'data' => null, 
                'errors' => ['code' => 'TX_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    public function getCentroAlertas(): array
    {
        // Simplificado para MVP
        return [
            'success' => true,
            'message' => 'Alertas obtenidas.',
            'data' => [
                'pagos_pendientes' => $this->solicitudModel->countPagosPendientes(),
                'fallos_asignacion' => 0 // Dummy para el centro de alertas
            ],
            'errors' => null
        ];
    }
}
