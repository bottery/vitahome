<?php

namespace App\Services;

use App\Models\Solicitud;
use App\Models\Tarifa;
use App\Models\Auditoria;
use App\Helpers\BusinessConstants;
use App\Helpers\ValidationHelper;
use Exception;

class SolicitudService
{
    private Solicitud $solicitudModel;
    private Tarifa $tarifaModel;
    private Auditoria $auditoriaModel;

    public function __construct()
    {
        $this->solicitudModel = new Solicitud();
        $this->tarifaModel    = new Tarifa();
        $this->auditoriaModel = new Auditoria();
    }

    /**
     * Crea una solicitud de atención domiciliaria
     *
     * @param int $usuarioId ID del usuario (paciente) que crea la solicitud
     * @param int $pacienteId ID interno del paciente en la tabla pacientes
     * @param array $data Datos del formulario
     * @param string $ip IP del usuario
     * @param string $userAgent User Agent del usuario
     * @return array{success: bool, message: string, data: array|null, errors: array|null}
     */
    public function createSolicitud(int $usuarioId, int $pacienteId, array $data, string $ip, string $userAgent): array
    {
        // 1. Validar los campos de entrada
        $errors = $this->validateInput($data);
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Existen errores en el formulario.',
                'data'    => null,
                'errors'  => $errors
            ];
        }

        // 2. Obtener tarifa activa para la especialidad y la modalidad
        $tarifa = $this->tarifaModel->getTarifaEstandar(
            (int) $data['especialidad_id'], 
            (int) $data['modalidad_id']
        );

        if (!$tarifa) {
            return [
                'success' => false,
                'message' => 'No se encontró una tarifa activa para este servicio.',
                'data'    => null,
                'errors'  => ['tarifa' => 'La especialidad no tiene configurada una tarifa para esta modalidad.']
            ];
        }

        // 3. Iniciar Transacción
        try {
            $this->solicitudModel->beginTransaction();

            $codigo = $this->solicitudModel->generateCodigo();

            // Snapshot financiero (BIFM): la tarifa se divide entre honorario del
            // profesional y margen VitaHome al momento de crear la solicitud.
            $tarifaMonto = (float)$tarifa['monto'];
            $honorario   = round($tarifaMonto * BusinessConstants::PORCENTAJE_HONORARIO_PROFESIONAL, 2);
            $margen      = round($tarifaMonto - $honorario, 2);

            // Insertar solicitud (Estado 4 = Pago Pendiente)
            $solicitudData = [
                'codigo'          => $codigo,
                'paciente_id'     => $pacienteId,
                'beneficiario_id' => !empty($data['beneficiario_id']) ? (int) $data['beneficiario_id'] : null,
                'profesional_id'  => null,
                'especialidad_id' => (int) $data['especialidad_id'],
                'direccion_id'    => !empty($data['direccion_id']) ? (int) $data['direccion_id'] : null,
                'modalidad_id'    => (int) $data['modalidad_id'],
                'fecha_solicitud' => $data['fecha_solicitud'],
                'hora_inicio'     => $data['hora_inicio'],
                'hora_fin'        => $data['hora_fin'],
                'motivo_consulta' => !empty($data['motivo_consulta']) ? $data['motivo_consulta'] : null,
                'estado_id'       => 4, // Pago Pendiente
                'tarifa'          => $tarifaMonto,
                'honorario_profesional' => $honorario,
                'margen_vitahome'       => $margen,
                'notas_paciente'  => !empty($data['notas_paciente']) ? $data['notas_paciente'] : null,
            ];

            $solicitudId = $this->solicitudModel->create($solicitudData);

            // Generar intención de pago oficial
            $pagoModel = new \App\Models\Pago();
            $pagoId = $pagoModel->create([
                'solicitud_id'   => $solicitudId,
                'monto'          => $tarifa['monto'],
                'metodo_pago_id' => 5, // Otro
                'estado_id'      => 10, // Pendiente
                'referencia_pago'=> uniqid('PAY-')
            ]);

            // Insertar histórico de estado
            $this->solicitudModel->logEstado([
                'solicitud_id'       => $solicitudId,
                'estado_anterior_id' => null,
                'estado_nuevo_id'    => 4,
                'cambiado_por'       => $usuarioId,
                'motivo'             => 'Creación inicial por el paciente. Generación de intención de pago.',
                'comentario_interno' => null,
                'ip'                 => $ip
            ]);

            // Registrar en auditoría
            $this->auditoriaModel->log(
                $usuarioId,
                'crear_solicitud',
                'solicitudes',
                $solicitudId,
                null, // Sin datos anteriores
                $solicitudData, // Datos nuevos
                $ip,
                $userAgent
            );

            // Confirmar Transacción
            $this->solicitudModel->commit();

            return [
                'success' => true,
                'message' => 'Solicitud e intención de pago creadas exitosamente.',
                'data'    => [
                    'solicitud_id' => $solicitudId,
                    'codigo'       => $codigo,
                    'pago_id'      => $pagoId
                ],
                'errors'  => null
            ];

        } catch (Exception $e) {
            $this->solicitudModel->rollBack();
            error_log("Error creando solicitud: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Ocurrió un error inesperado al procesar la solicitud.',
                'data'    => null,
                'errors'  => ['system' => 'Fallo interno del sistema. Intente nuevamente.']
            ];
        }
    }

    /**
     * Valida los datos de entrada
     */
    private function validateInput(array $data): array
    {
        $rules = [
            'especialidad_id' => 'required|integer',
            'modalidad_id'    => 'required|integer',
            'fecha_solicitud' => 'required|date',
            'hora_inicio'     => 'required',
            'hora_fin'        => 'required',
        ];

        $labels = [
            'especialidad_id' => 'especialidad',
            'modalidad_id'    => 'modalidad',
            'fecha_solicitud' => 'fecha de solicitud',
            'hora_inicio'     => 'hora de inicio',
            'hora_fin'        => 'hora de fin',
        ];

        $errors = ValidationHelper::validate($data, $rules, $labels);

        // Validación condicional: Si la modalidad es "domicilio" (id = 1), debe enviar direccion_id
        if (isset($data['modalidad_id']) && (int)$data['modalidad_id'] === 1) {
            if (empty($data['direccion_id'])) {
                if (!isset($errors['direccion_id'])) {
                    $errors['direccion_id'] = [];
                }
                $errors['direccion_id'][] = 'La dirección es obligatoria para la modalidad domicilio.';
            }
        }

        return ValidationHelper::flatten($errors);
    }

    /**
     * Obtiene la lista de solicitudes de un paciente
     */
    public function getListByPaciente(int $usuarioId): array
    {
        $pacienteModel = new \App\Models\Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId($usuarioId);
        
        if (!$pacienteData) {
            return [
                'success' => false,
                'message' => 'No se encontró el perfil de paciente.',
                'data'    => [],
                'errors'  => null
            ];
        }

        $solicitudes = $this->solicitudModel->findAllByPaciente((int)$pacienteData['id']);

        foreach ($solicitudes as &$s) {
            $s['saldo_pendiente'] = max(0, $s['valor_total'] - $s['valor_pagado']);
            
            if ($s['saldo_pendiente'] == 0) {
                $s['estado_pago'] = 'Pagado';
            } elseif ($s['valor_pagado'] > 0) {
                $s['estado_pago'] = 'Parcial';
            } else {
                $s['estado_pago'] = 'Pendiente';
            }

            // Según CTO: Validar desde el negocio.
            $s['puede_cancelar'] = in_array($s['estado_codigo'], ['pendiente', 'aceptada', 'pago_pendiente']);
        }

        return [
            'success' => true,
            'message' => 'Listado obtenido correctamente.',
            'data'    => $solicitudes,
            'errors'  => null
        ];
    }

    /**
     * Obtiene el detalle de una solicitud de un paciente
     */
    public function getDetalleByPaciente(int $solicitudId, int $usuarioId): array
    {
        $pacienteModel = new \App\Models\Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId($usuarioId);
        
        if (!$pacienteData) {
            return [
                'success' => false,
                'message' => 'No se encontró el perfil de paciente.',
                'data'    => null,
                'errors'  => null
            ];
        }

        $solicitud = $this->solicitudModel->findDetalleByIdAndPaciente($solicitudId, (int)$pacienteData['id']);

        if (!$solicitud) {
            return [
                'success' => false,
                'message' => 'Solicitud no encontrada o acceso denegado.',
                'data'    => null,
                'errors'  => null
            ];
        }

        $solicitud['saldo_pendiente'] = max(0, $solicitud['valor_total'] - $solicitud['valor_pagado']);
            
        if ($solicitud['saldo_pendiente'] == 0) {
            $solicitud['estado_pago'] = 'Pagado';
        } elseif ($solicitud['valor_pagado'] > 0) {
            $solicitud['estado_pago'] = 'Parcial';
        } else {
            $solicitud['estado_pago'] = 'Pendiente';
        }

        $solicitud['puede_cancelar'] = in_array($solicitud['estado_codigo'], ['pendiente', 'aceptada', 'pago_pendiente']);
        $solicitud['historial_estados'] = $this->solicitudModel->getHistorialEstados($solicitudId);

        return [
            'success' => true,
            'message' => 'Detalle obtenido correctamente.',
            'data'    => $solicitud,
            'errors'  => null
        ];
    }

    /**
     * Obtiene los catálogos necesarios para crear una solicitud
     */
    public function getCatalogosParaSolicitud(int $pacienteId): array
    {
        // En una arquitectura más limpia, cada entidad tendría su propio modelo (Especialidad, Profesional, etc.)
        // Para este micro sprint, centralizaremos las consultas de catálogos en el servicio, usando
        // la conexión del modelo principal que maneja el servicio (Solicitud) para evitar instanciar BaseModel directamente.
        
        $db = \Core\Database::getInstance();
        
        $stmtE = $db->query("SELECT id, nombre FROM especialidades ORDER BY nombre ASC");
        $especialidades = $stmtE->fetchAll(\PDO::FETCH_ASSOC);

        $stmtM = $db->query("SELECT id, nombre FROM modalidades");
        $modalidades = $stmtM->fetchAll(\PDO::FETCH_ASSOC);

        $stmtD = $db->prepare("SELECT id, etiqueta as nombre FROM direcciones WHERE paciente_id = :pid AND activo = 1");
        $stmtD->execute([':pid' => $pacienteId]);
        $direcciones = $stmtD->fetchAll(\PDO::FETCH_ASSOC);

        $stmtB = $db->prepare("SELECT id, nombre FROM beneficiarios WHERE paciente_id = :pid AND activo = 1");
        $stmtB->execute([':pid' => $pacienteId]);
        $beneficiarios = $stmtB->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'especialidades' => $especialidades,
            'modalidades'    => $modalidades,
            'direcciones'    => $direcciones,
            'beneficiarios'  => $beneficiarios,
        ];
    }
}
