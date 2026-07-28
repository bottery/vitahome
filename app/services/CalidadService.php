<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Encuesta;
use App\Models\Paciente;
use App\Models\Profesional;
use App\Models\Solicitud;
use App\Models\PreguntaEncuesta;
use App\Models\RespuestaEncuesta;
use Core\Database;
use Exception;

/**
 * VitaHome MVP 1.0 — CalidadService (CQTP-01)
 *
 * Único orquestador de lógica de negocio para el módulo de Calidad.
 * Implementa el contrato oficial definido en MODULE_RECOVERY_SPEC_CQTP01 §6.
 *
 * Contrato público:
 *   - getPreguntas(string $direccion): array
 *   - getEncuestasPendientes(int $usuarioId): array
 *   - responderEncuesta(int $encuestaId, int $usuarioId, array $respuestas, ?string $comentario): array
 *   - generarEncuestaPendiente(int $atencionId, int $pacienteId, int $profesionalId): void
 *
 * Principios:
 *   - Fat Models, Thin Controllers (MODULE_RECOVERY_SPEC §1)
 *   - Row Level Security en todas las operaciones
 *   - Transacciones atómicas para operaciones compuestas
 *   - Aislamiento de dominio (resolución interna de IDs)
 *   - Sin acceso directo a PDO (delega a modelos)
 *
 * @package App\Services
 * @version 2.1.0
 * @author  Backend PHP VitaHome (Recovery CQTP-01)
 */
class CalidadService
{
    private Encuesta $encuestaModel;
    private PreguntaEncuesta $preguntaModel;
    private RespuestaEncuesta $respuestaModel;
    private Paciente $pacienteModel;
    private Profesional $profesionalModel;
    private Solicitud $solicitudModel;

    public function __construct()
    {
        $this->encuestaModel    = new Encuesta();
        $this->preguntaModel    = new PreguntaEncuesta();
        $this->respuestaModel   = new RespuestaEncuesta();
        $this->pacienteModel    = new Paciente();
        $this->profesionalModel = new Profesional();
        $this->solicitudModel   = new Solicitud();
    }

    // ================================================================
    // Contrato §6.1 — Catálogo de preguntas
    // ================================================================

    /**
     * Obtiene las preguntas activas del catálogo para una dirección.
     *
     * @param string $direccion 'paciente_a_profesional' o 'profesional_a_paciente'
     *
     * @return array<int, array<string, mixed>> Preguntas activas ordenadas por orden
     */
    public function getPreguntas(string $direccion): array
    {
        $direccionesValidas = ['paciente_a_profesional', 'profesional_a_paciente'];

        if (!in_array($direccion, $direccionesValidas, true)) {
            return [];
        }

        return $this->preguntaModel->getActivasPorDireccion($direccion);
    }

    // ================================================================
    // Contrato §6.2 — Encuestas pendientes
    // ================================================================

    /**
     * Obtiene encuestas pendientes para un usuario evaluador.
     *
     * Row Level Security: solo retorna encuestas donde el usuario
     * es el evaluador. Excluye encuestas con más de 72h.
     *
     * @param int $usuarioId ID del usuario (evaluador)
     *
     * @return array<int, array<string, mixed>> Encuestas pendientes
     */
    public function getEncuestasPendientes(int $usuarioId): array
    {
        return $this->encuestaModel->getPendientesPorEvaluador($usuarioId);
    }

    // ================================================================
    // Contrato §6.3 — Responder encuesta
    // ================================================================

    /**
     * Procesa la respuesta completa de una encuesta.
     *
     * Flujo transaccional:
     *   1. Verificar propiedad (Row Level Security)
     *   2. Verificar estado pendiente
     *   3. Verificar expiración (72h)
     *   4. Validar preguntas contra catálogo
     *   5. Validar puntuaciones (1-5)
     *   6. Insertar respuestas individuales
     *   7. Calcular promedio
     *   8. Marcar encuesta como respondida
     *
     * @param int         $encuestaId ID de la encuesta
     * @param int         $usuarioId  ID del usuario evaluador
     * @param array       $respuestas [pregunta_id => puntuacion]
     * @param string|null $comentario Comentario general opcional
     *
     * @return array{success: bool, message: string} Resultado de la operación
     */
    public function responderEncuesta(
        int $encuestaId,
        int $usuarioId,
        array $respuestas,
        ?string $comentario
    ): array {
        // 1. Row Level Security: verificar propiedad
        $encuesta = $this->encuestaModel->getEncuestaDeEvaluador($encuestaId, $usuarioId);

        if ($encuesta === null) {
            return [
                'success' => false,
                'message' => 'Encuesta no encontrada o no autorizada.',
            ];
        }

        // 2. Verificar estado pendiente
        if ($encuesta['estado'] !== 'pendiente') {
            return [
                'success' => false,
                'message' => 'Esta encuesta ya fue respondida o ha expirado.',
            ];
        }

        // 3. Verificar expiración (72 horas)
        $fechaCreacion = strtotime($encuesta['fecha_creacion']);
        $limiteExpiracion = time() - (72 * 3600);

        if ($fechaCreacion < $limiteExpiracion) {
            return [
                'success' => false,
                'message' => 'Esta encuesta ha expirado.',
            ];
        }

        // 4. Validar preguntas contra catálogo activo
        $direccion = $encuesta['direccion'];
        $preguntasValidas = $this->preguntaModel->getIdsActivasPorDireccion($direccion);

        if (empty($preguntasValidas)) {
            return [
                'success' => false,
                'message' => 'No hay preguntas activas para esta dirección.',
            ];
        }

        // Normalizar respuestas: asegurar claves int
        $respuestasNormalizadas = [];
        foreach ($respuestas as $preguntaId => $puntuacion) {
            $preguntaId = (int) $preguntaId;
            $puntuacion = (int) $puntuacion;

            // Validar que la pregunta pertenece al catálogo activo
            if (!in_array($preguntaId, $preguntasValidas, true)) {
                return [
                    'success' => false,
                    'message' => "La pregunta ID {$preguntaId} no es válida para esta encuesta.",
                ];
            }

            // 5. Validar rango de puntuación (1-5)
            if ($puntuacion < 1 || $puntuacion > 5) {
                return [
                    'success' => false,
                    'message' => 'Las puntuaciones deben estar entre 1 y 5.',
                ];
            }

            $respuestasNormalizadas[$preguntaId] = $puntuacion;
        }

        if (empty($respuestasNormalizadas)) {
            return [
                'success' => false,
                'message' => 'No se enviaron respuestas válidas.',
            ];
        }

        // Sanitizar comentario
        if ($comentario !== null) {
            $comentario = htmlspecialchars(trim($comentario), ENT_QUOTES, 'UTF-8');
            if ($comentario === '') {
                $comentario = null;
            }
        }

        // 6-8. Transacción atómica: insertar respuestas + actualizar encuesta
        $db = Database::getInstance();

        try {
            $db->beginTransaction();

            // 6. Insertar respuestas individuales y 7. Calcular promedio
            $promedio = $this->respuestaModel->insertarLote($encuestaId, $respuestasNormalizadas);

            // 8. Marcar encuesta como respondida
            $this->encuestaModel->marcarRespondida($encuestaId, $promedio, $comentario);

            $db->commit();

            // Motor ICV (Slice 7.2): notificar fuera de la transacción
            \Core\EventBus::dispatch('SurveyResponded', [
                'encuesta_id'         => $encuestaId,
                'direccion'           => $encuesta['direccion'],
                'evaluado_usuario_id' => (int)$encuesta['evaluado_usuario_id'],
                'promedio'            => $promedio,
            ]);

            return [
                'success' => true,
                'message' => '¡Gracias por tu evaluación! Tu respuesta ha sido registrada.',
            ];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            return [
                'success' => false,
                'message' => 'Error al registrar la respuesta. Intente nuevamente.',
            ];
        }
    }

    // ================================================================
    // Contrato §6.4 — Generación automática
    // ================================================================

    /**
     * Genera encuestas bidireccionales pendientes al finalizar una atención.
     * HOTFIX R2.5-001: Idempotencia + auditoría.
     *
     * Aislamiento de dominio: acepta IDs de tablas `pacientes` y `profesionales`,
     * y resuelve internamente los `usuario_id` correspondientes para la tabla
     * `encuestas` (que referencia `usuarios.id`).
     *
     * Se invoca desde el listener ClinicalClosed al finalizar una atención.
     * Crea dos encuestas: paciente→profesional y profesional→paciente.
     *
     * @param int $atencionId    ID de la atención finalizada
     * @param int $pacienteId    ID del paciente (tabla pacientes)
     * @param int $profesionalId ID del profesional (tabla profesionales)
     *
     * @return void
     *
     * @throws Exception Si no se pueden resolver los usuario_id o la creación falla
     */
    public function generarEncuestaPendiente(
        int $atencionId,
        int $pacienteId,
        int $profesionalId
    ): void {
        // Aislamiento de dominio: resolver paciente_id → usuario_id
        $paciente = $this->pacienteModel->find($pacienteId);
        if ($paciente === null) {
            throw new Exception("Paciente ID {$pacienteId} no encontrado.");
        }
        $pacienteUsuarioId = (int) $paciente['usuario_id'];

        // Aislamiento de dominio: resolver profesional_id → usuario_id
        $profesional = $this->profesionalModel->find($profesionalId);
        if ($profesional === null) {
            throw new Exception("Profesional ID {$profesionalId} no encontrado.");
        }
        $profesionalUsuarioId = (int) $profesional['usuario_id'];

        $created = $this->encuestaModel->crearEncuestasBidireccionales(
            $atencionId,
            $pacienteUsuarioId,
            $profesionalUsuarioId
        );

        // Registrar auditoría (HOTFIX R2.5-001)
        if ($created) {
            $this->solicitudModel->logAuditoria(
                0, // Sistema (evento automático, sin usuario directo)
                'generar_encuestas_cqtp',
                'encuestas',
                $atencionId,
                [
                    'atencion_id' => $atencionId,
                    'paciente_usuario_id' => $pacienteUsuarioId,
                    'profesional_usuario_id' => $profesionalUsuarioId,
                    'direcciones' => ['paciente_a_profesional', 'profesional_a_paciente']
                ]
            );
        } else {
            error_log("CQTP Idempotencia: Encuestas ya existentes para Atención ID {$atencionId}. Absorción silenciosa.");
        }
    }
}

