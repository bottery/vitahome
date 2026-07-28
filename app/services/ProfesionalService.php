<?php

namespace App\Services;

use App\Models\Profesional;
use App\Models\Solicitud;
use App\Models\Atencion;

class ProfesionalService
{
    private Profesional $profesionalModel;
    private Solicitud $solicitudModel;
    private Atencion $atencionModel;

    public function __construct()
    {
        $this->profesionalModel = new Profesional();
        $this->solicitudModel = new Solicitud();
        $this->atencionModel = new Atencion();
    }

    /**
     * Obtiene el contexto completo de la agenda (Hoy y Próximos)
     * para un profesional dado su usuario_id.
     */
    public function getAgenda(int $usuarioId): array
    {
        $profesional = $this->profesionalModel->findByUsuarioId($usuarioId);
        
        if (!$profesional) {
            return [
                'success' => false,
                'message' => 'El usuario no está registrado como profesional.',
                'data' => null,
                'errors' => ['code' => 'PROF_NOT_FOUND']
            ];
        }

        $profesionalId = (int)$profesional['id'];

        $hoy = $this->solicitudModel->findAgendaHoy($profesionalId);
        $proximos = $this->solicitudModel->findAgendaProximos($profesionalId);

        return [
            'success' => true,
            'message' => 'Agenda obtenida correctamente.',
            'data' => [
                'hoy' => $hoy,
                'proximos' => $proximos
            ],
            'errors' => null
        ];
    }

    /**
     * Obtiene el detalle de una cita garantizando seguridad.
     */
    public function getDetalleCita(int $solicitudId, int $usuarioId): array
    {
        $profesional = $this->profesionalModel->findByUsuarioId($usuarioId);
        
        if (!$profesional) {
            return [
                'success' => false,
                'message' => 'El usuario no está registrado como profesional.',
                'data' => null,
                'errors' => ['code' => 'PROF_NOT_FOUND']
            ];
        }

        $profesionalId = (int)$profesional['id'];

        $detalle = $this->solicitudModel->findDetalleParaProfesional($solicitudId, $profesionalId);

        if (!$detalle) {
            return [
                'success' => false,
                'message' => 'La solicitud no existe o no tienes permiso para visualizarla.',
                'data' => null,
                'errors' => ['code' => 'FORBIDDEN_OR_NOT_FOUND']
            ];
        }

        return [
            'success' => true,
            'message' => 'Detalle obtenido correctamente.',
            'data' => $detalle,
            'errors' => null
        ];
    }

    public function procesarDecision(int $solicitudId, int $usuarioId, string $decision, ?string $motivo = null): array
    {
        $profesional = $this->profesionalModel->findByUsuarioId($usuarioId);
        
        if (!$profesional) {
            return [
                'success' => false,
                'message' => 'El usuario no está registrado como profesional.',
                'data' => null,
                'errors' => ['code' => 'PROF_NOT_FOUND']
            ];
        }

        $profesionalId = (int)$profesional['id'];

        if ($decision === 'ACEPTAR') {
            return $this->aceptarAsignacion($solicitudId, $profesionalId, $usuarioId);
        } elseif ($decision === 'RECHAZAR') {
            return $this->rechazarAsignacion($solicitudId, $profesionalId, $usuarioId, $motivo);
        } else {
            return [
                'success' => false,
                'message' => 'Decisión no válida.',
                'data' => null,
                'errors' => ['code' => 'INVALID_DECISION']
            ];
        }
    }

    private function aceptarAsignacion(int $solicitudId, int $profesionalId, int $usuarioId): array
    {
        $db = \Core\Database::getInstance();
        try {
            // 1. BEGIN
            $this->solicitudModel->beginTransaction();

            // 2. SELECT profesional FOR UPDATE
            $stmtProf = $db->prepare("SELECT id FROM profesionales WHERE id = :id FOR UPDATE");
            $stmtProf->execute([':id' => $profesionalId]);
            $stmtProf->fetch(\PDO::FETCH_ASSOC);

            // 3. SELECT solicitud FOR UPDATE
            $stmtSol = $db->prepare("SELECT estado_id, fecha_solicitud, hora_inicio, hora_fin FROM solicitudes WHERE id = :id AND profesional_id = :prof_id FOR UPDATE");
            $stmtSol->execute([':id' => $solicitudId, ':prof_id' => $profesionalId]);
            $solicitud = $stmtSol->fetch(\PDO::FETCH_ASSOC);

            if (!$solicitud || (int)$solicitud['estado_id'] !== 1) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'La solicitud no existe, no te pertenece o ya fue procesada.', 'data' => null, 'errors' => ['code' => 'INVALID_STATE']];
            }

            // 4. findConflictosAgenda()
            $hayConflicto = $this->solicitudModel->findConflictosAgenda(
                $profesionalId, 
                $solicitud['fecha_solicitud'], 
                $solicitud['hora_inicio'], 
                $solicitud['hora_fin'], 
                $solicitudId
            );

            // 5. Si existe conflicto: ROLLBACK
            if ($hayConflicto) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'Conflicto de horarios detectado. Ya tienes una atención en ese horario.', 'data' => null, 'errors' => ['code' => 'OVERLAP_DETECTED']];
            }

            // 6. Actualizar estado
            $nuevoEstadoId = 2; // Aceptada/Programada
            $this->solicitudModel->updateEstado($solicitudId, $nuevoEstadoId);
            
            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_anterior_id' => 1,
                'estado_nuevo_id' => $nuevoEstadoId,
                'cambiado_por' => $usuarioId,
                'motivo' => null,
                'comentario_interno' => 'Profesional aceptó el servicio.',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            // 7. Registrar auditoría
            $this->solicitudModel->logAuditoria($usuarioId, 'aceptar_solicitud', 'solicitudes', $solicitudId, [
                'estado_anterior' => 1,
                'estado_nuevo' => $nuevoEstadoId
            ]);

            // 8. COMMIT
            $this->solicitudModel->commit();

            return ['success' => true, 'message' => 'Has aceptado el servicio correctamente.', 'data' => ['solicitud_id' => $solicitudId, 'nuevo_estado_id' => $nuevoEstadoId], 'errors' => null];

        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            return ['success' => false, 'message' => 'Error interno procesando la decisión.', 'data' => null, 'errors' => ['code' => 'INTERNAL_ERROR', 'details' => $e->getMessage()]];
        }
    }

    private function rechazarAsignacion(int $solicitudId, int $profesionalId, int $usuarioId, ?string $motivo): array
    {
        if (empty(trim((string)$motivo))) {
            return ['success' => false, 'message' => 'El motivo de rechazo es obligatorio.', 'data' => null, 'errors' => ['code' => 'REASON_REQUIRED']];
        }

        $db = \Core\Database::getInstance();
        try {
            $this->solicitudModel->beginTransaction();

            $stmtSol = $db->prepare("SELECT estado_id FROM solicitudes WHERE id = :id AND profesional_id = :prof_id FOR UPDATE");
            $stmtSol->execute([':id' => $solicitudId, ':prof_id' => $profesionalId]);
            $solicitud = $stmtSol->fetch(\PDO::FETCH_ASSOC);

            if (!$solicitud || (int)$solicitud['estado_id'] !== 1) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'La solicitud no existe, no te pertenece o ya fue procesada.', 'data' => null, 'errors' => ['code' => 'INVALID_STATE']];
            }

            // 1. Liberar asignación
            $this->solicitudModel->updateProfesional($solicitudId, null);

            // 2. Retornar solicitud a PENDIENTE_ASIGNACION (1)
            $this->solicitudModel->updateEstado($solicitudId, 1);

            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_anterior_id' => 1,
                'estado_nuevo_id' => 1,
                'cambiado_por' => $usuarioId,
                'motivo' => $motivo,
                'comentario_interno' => 'Profesional declinó el servicio. Retorna a Pendiente Asignación.',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            // 3. Registrar auditoría
            $this->solicitudModel->logAuditoria($usuarioId, 'rechazar_solicitud', 'solicitudes', $solicitudId, [
                'estado_anterior' => 1,
                'estado_nuevo' => 1,
                'motivo' => $motivo
            ]);

            // 4. COMMIT
            $this->solicitudModel->commit();

            return ['success' => true, 'message' => 'Has rechazado el servicio.', 'data' => ['solicitud_id' => $solicitudId, 'nuevo_estado_id' => 1], 'errors' => null];

        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            return ['success' => false, 'message' => 'Error interno procesando el rechazo.', 'data' => null, 'errors' => ['code' => 'INTERNAL_ERROR', 'details' => $e->getMessage()]];
        }
    }

    /**
     * Inicia una atención clínica (transición de estado Aceptada -> En Curso)
     * HOTFIX R2.1-001: Candado pesimista sobre profesional para eliminar Write Skew.
     */
    public function iniciarAtencion(int $solicitudId, int $usuarioId): array
    {
        $profesional = $this->profesionalModel->findByUsuarioId($usuarioId);
        
        if (!$profesional) {
            return [
                'success' => false,
                'message' => 'El usuario no está registrado como profesional.',
                'data' => null,
                'errors' => ['code' => 'PROF_NOT_FOUND']
            ];
        }

        $profesionalId = (int)$profesional['id'];

        // Fast-fail optimista (sin bloqueo, reduce latencia en caso obvio)
        if ($this->solicitudModel->hasAtencionEnCurso($profesionalId)) {
            return [
                'success' => false,
                'message' => 'No puedes iniciar una atención mientras tengas otra en curso.',
                'data' => null,
                'errors' => ['code' => 'CONCURRENT_ENCOUNTER']
            ];
        }

        $db = \Core\Database::getInstance();
        try {
            // 1. BEGIN
            $this->solicitudModel->beginTransaction();

            // 2. SELECT profesional FOR UPDATE — serializa todas las operaciones
            //    concurrentes del mismo profesional, eliminando Write Skew.
            $stmtProf = $db->prepare("SELECT id FROM profesionales WHERE id = :id FOR UPDATE");
            $stmtProf->execute([':id' => $profesionalId]);
            $stmtProf->fetch(\PDO::FETCH_ASSOC);

            // 3. Validación de atención en curso BAJO EL CANDADO
            //    Ahora es imposible que dos TX lean simultáneamente "sin atención activa".
            if ($this->solicitudModel->hasAtencionEnCurso($profesionalId)) {
                $this->solicitudModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'No puedes iniciar una atención mientras tengas otra en curso.',
                    'data' => null,
                    'errors' => ['code' => 'CONCURRENT_ENCOUNTER']
                ];
            }

            // 4. SELECT solicitud FOR UPDATE — pertenencia y estado
            $solicitud = $this->solicitudModel->findSolicitudForUpdate($solicitudId, $profesionalId);

            if (!$solicitud) {
                $this->solicitudModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'La solicitud no existe, fue reasignada o no te pertenece.',
                    'data' => null,
                    'errors' => ['code' => 'NOT_FOUND_OR_REASSIGNED']
                ];
            }

            // 5. Validar estado válido (Solo desde 2 = Aceptada/Programada)
            if ((int)$solicitud['estado_id'] !== 2) {
                $this->solicitudModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'El estado actual de la solicitud no permite iniciar la atención.',
                    'data' => null,
                    'errors' => ['code' => 'INVALID_STATE_TRANSITION']
                ];
            }

            // 5.5. La atención no puede iniciarse antes del día programado
            if (($solicitud['fecha_solicitud'] ?? '') > date('Y-m-d')) {
                $this->solicitudModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'La atención solo puede iniciarse el día programado del servicio (' . $solicitud['fecha_solicitud'] . ').',
                    'data' => null,
                    'errors' => ['code' => 'SERVICE_DATE_NOT_REACHED']
                ];
            }

            $nuevoEstadoId = 7; // En Curso

            // 6. Crear Contexto Clínico
            $atencionId = $this->atencionModel->iniciarContexto($solicitudId, $profesionalId);

            // 7. Cambiar estado
            $this->solicitudModel->updateEstado($solicitudId, $nuevoEstadoId);

            // 8. Historial
            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_anterior_id' => 2,
                'estado_nuevo_id' => $nuevoEstadoId,
                'cambiado_por' => $usuarioId,
                'motivo' => null,
                'comentario_interno' => 'Inicio de atención registrado por Profesional.',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            // 8. Auditoría
            $this->solicitudModel->logAuditoria($usuarioId, 'iniciar_atencion', 'solicitudes', $solicitudId, [
                'estado_anterior' => 2,
                'estado_nuevo' => $nuevoEstadoId,
                'atencion_id' => $atencionId
            ]);

            // 9. COMMIT
            $this->solicitudModel->commit();

            return [
                'success' => true,
                'message' => 'Atención iniciada con éxito. Historia Clínica habilitada.',
                'data' => [
                    'solicitud_id' => $solicitudId, 
                    'nuevo_estado_id' => $nuevoEstadoId,
                    'atencion_id' => $atencionId
                ],
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->solicitudModel->rollBack();
            return [
                'success' => false,
                'message' => 'Error interno al iniciar la atención.',
                'data' => null,
                'errors' => ['code' => 'INTERNAL_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    /**
     * Guarda un borrador de la historia clínica (Actualiza la atención).
     * HOTFIX R2.2-001: Lectura bajo candado pesimista para eliminar Lost Update.
     */
    public function guardarBorradorHistoriaClinica(int $atencionId, int $usuarioId, array $data): array
    {
        $profesional = $this->profesionalModel->findByUsuarioId($usuarioId);
        
        if (!$profesional) {
            return [
                'success' => false,
                'message' => 'El usuario no está registrado como profesional.',
                'data' => null,
                'errors' => ['code' => 'PROF_NOT_FOUND']
            ];
        }

        $profesionalId = (int)$profesional['id'];

        try {
            // 1. BEGIN
            $this->atencionModel->beginTransaction();

            // 2. SELECT atención FOR UPDATE — serializa escrituras concurrentes
            $atencion = $this->atencionModel->findForUpdate($atencionId, $profesionalId);

            if (!$atencion) {
                $this->atencionModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'Atención no encontrada o no tienes permisos.',
                    'data' => null,
                    'errors' => ['code' => 'NOT_FOUND_OR_FORBIDDEN']
                ];
            }

            // 3. Validar estado bajo el candado
            if ((int)$atencion['estado_id'] === 14) {
                $this->atencionModel->rollBack();
                return [
                    'success' => false,
                    'message' => 'La atención ya está cerrada, no se puede modificar.',
                    'data' => null,
                    'errors' => ['code' => 'CLOSED_ENCOUNTER']
                ];
            }

            // 4. Actualizar contenido + fecha_actualizacion
            $this->atencionModel->guardarBorrador($atencionId, $data);
            
            // 5. Auditoría clínica de guardado
            $this->solicitudModel->logAuditoria($usuarioId, 'guardar_borrador_hc', 'atenciones', $atencionId, [
                'atencion_id' => $atencionId,
                'campos_actualizados' => array_keys($data)
            ]);

            // 6. COMMIT
            $this->atencionModel->commit();

            return [
                'success' => true,
                'message' => 'Borrador guardado exitosamente.',
                'data' => ['atencion_id' => $atencionId],
                'errors' => null
            ];
        } catch (\Exception $e) {
            $this->atencionModel->rollBack();
            return [
                'success' => false,
                'message' => 'Error interno al guardar la historia clínica.',
                'data' => null,
                'errors' => ['code' => 'INTERNAL_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }

    /**
     * Obtiene los datos actuales de la historia clínica.
     */
    public function getHistoriaClinica(int $atencionId, int $usuarioId): array
    {
        $profesional = $this->profesionalModel->findByUsuarioId($usuarioId);
        if (!$profesional) {
            return ['success' => false, 'message' => 'Usuario no es profesional.', 'data' => null, 'errors' => null];
        }
        
        $atencion = $this->atencionModel->getDetalle($atencionId);
        if (!$atencion || (int)$atencion['profesional_id'] !== (int)$profesional['id']) {
            return ['success' => false, 'message' => 'Sin permisos.', 'data' => null, 'errors' => null];
        }

        // Obtener detalles de la solicitud también para mostrar identificación/motivo
        $solicitudId = (int)$atencion['solicitud_id'];
        $detalleSolicitud = $this->solicitudModel->findDetalleParaProfesional($solicitudId, (int)$profesional['id']);

        return [
            'success' => true,
            'message' => 'Datos obtenidos',
            'data' => [
                'atencion' => $atencion,
                'solicitud' => $detalleSolicitud
            ],
            'errors' => null
        ];
    }

    /**
     * Finaliza la atención (Borrador -> Cerrada) y sella la Historia Clínica.
     */
    public function finalizarAtencion(int $atencionId, int $usuarioId): array
    {
        $profesional = $this->profesionalModel->findByUsuarioId($usuarioId);
        if (!$profesional) {
            return ['success' => false, 'message' => 'Profesional no encontrado.', 'data' => null, 'errors' => ['code' => 'PROF_NOT_FOUND']];
        }
        $profesionalId = (int)$profesional['id'];

        try {
            // 0. DIRTY READ para obtener solicitud_id y cumplir Global Lock Policy (Solicitud -> Atencion)
            $atencionDirty = $this->atencionModel->getDetalle($atencionId);
            if (!$atencionDirty || (int)$atencionDirty['profesional_id'] !== $profesionalId) {
                return ['success' => false, 'message' => 'Atencion no encontrada o sin permisos.', 'data' => null, 'errors' => ['code' => 'NOT_FOUND_OR_FORBIDDEN']];
            }
            $solicitudId = (int)$atencionDirty['solicitud_id'];

            // 1. BEGIN
            $this->solicitudModel->beginTransaction();

            // 2. SELECT solicitud FOR UPDATE (LOCK 1)
            $solicitud = $this->solicitudModel->findSolicitudForUpdate($solicitudId, $profesionalId);
            if (!$solicitud || (int)$solicitud['estado_id'] !== 7) { // 7 = En Curso
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'La solicitud no est en curso.', 'data' => null, 'errors' => ['code' => 'INVALID_STATE']];
            }

            // 3. SELECT atencion FOR UPDATE (LOCK 2)
            $atencion = $this->atencionModel->getDetalleForUpdate($atencionId);
            if (!$atencion || (int)$atencion['profesional_id'] !== $profesionalId) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'Atencion no encontrada o sin permisos.', 'data' => null, 'errors' => ['code' => 'NOT_FOUND_OR_FORBIDDEN']];
            }

            // 3. Ejecutar todas las validaciones (dentro del candado)
            if ((int)$atencion['estado_id'] === 14) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'La atención ya se encuentra cerrada.', 'data' => null, 'errors' => ['code' => 'ALREADY_CLOSED']];
            }

            if (empty(trim($atencion['diagnostico'] ?? '')) || empty(trim($atencion['tratamiento'] ?? ''))) {
                $this->solicitudModel->rollBack();
                return ['success' => false, 'message' => 'El diagnstico y la conducta/tratamiento son obligatorios para cerrar.', 'data' => null, 'errors' => ['code' => 'MISSING_CLINICAL_DATA']];
            }

            $solicitudId = (int)$atencion['solicitud_id'];

            // 4. Actualizar Historia Clínica
            $this->atencionModel->cerrarAtencion($atencionId);

            $nuevoEstadoId = 8; // Completada
            $this->solicitudModel->updateEstado($solicitudId, $nuevoEstadoId);

            $this->solicitudModel->logEstado([
                'solicitud_id' => $solicitudId,
                'estado_anterior_id' => 7,
                'estado_nuevo_id' => $nuevoEstadoId,
                'cambiado_por' => $usuarioId,
                'motivo' => 'Cierre Clínico oficial (MVP)',
                'comentario_interno' => 'Historia Clínica cerrada exitosamente.',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            // 5. Registrar auditora
            $this->solicitudModel->logAuditoria($usuarioId, 'cierre_clinico', 'atenciones', $atencionId, [
                'atencion_id' => $atencionId,
                'solicitud_id' => $solicitudId,
                'estado_nuevo' => $nuevoEstadoId
            ]);

            // 6. COMMIT
            $this->solicitudModel->commit();

            // 7. Emitir ClinicalClosed. Solo después del COMMIT.
            \Core\EventBus::dispatch('ClinicalClosed', ['atencion_id' => $atencionId]);

            return [
                'success' => true,
                'message' => 'Cierre Clínico realizado con éxito. Historia Clínica sellada.',
                'data' => [
                    'solicitud_id' => $solicitudId,
                    'atencion_id' => $atencionId,
                    'nuevo_estado_id' => $nuevoEstadoId
                ],
                'errors' => null
            ];
        } catch (\Exception $e) {
            // Si ocurre cualquier excepcin: ROLLBACK y No emitir evento.
            $this->solicitudModel->rollBack();
            return [
                'success' => false,
                'message' => 'Error interno al cerrar la atención.',
                'data' => null,
                'errors' => ['code' => 'INTERNAL_ERROR', 'details' => $e->getMessage()]
            ];
        }
    }
}
