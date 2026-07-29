<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — PH-1: Farmacia, pedido y entrega (dominio 07 §2)
 * ============================================================
 * El paciente convierte su fórmula FIRMADA (C-3) en pedido a
 * domicilio; VitaHome coordina con la farmacia aliada. Reglas:
 *
 *   1. Todo tras el flag `pharmacy.enabled` (el trío complementario
 *      nace apagado — lanzamiento por etapas).
 *   2. Un pedido nace SIEMPRE de una prescripción emitida y
 *      vigente (default 30 días) de una evolución FIRMADA —
 *      nunca ítems sueltos. Un pedido vivo por prescripción.
 *   3. El profesional NO modifica pedidos: si el medicamento
 *      cambia, el camino es clínico (adenda / nueva fórmula).
 *   4. La confirmación de recepción del paciente cierra el ciclo;
 *      sin confirmación en 24 h desde el despacho, cierre
 *      automático con nota y derecho a reclamo.
 */
class FarmaciaService
{
    public const ESTADOS = [
        'pendiente'      => 'Pendiente de validación',
        'validada'       => 'Validada por la farmacia',
        'en_preparacion' => 'En preparación',
        'en_despacho'    => 'En despacho',
        'entregada'      => 'Entregada',
        'cancelada'      => 'Cancelada',
        'rechazada'      => 'Rechazada',
    ];

    /** Transiciones válidas del pedido (07 §2.3). */
    private const TRANSICIONES = [
        'pendiente'      => ['validada', 'rechazada', 'cancelada'],
        'validada'       => ['en_preparacion', 'rechazada', 'cancelada'],
        'en_preparacion' => ['en_despacho'],
        'en_despacho'    => ['entregada'],
        'entregada'      => [],
        'cancelada'      => [],
        'rechazada'      => [],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Flag maestro PH-1. */
    public function habilitado(): bool
    {
        return (new FeatureFlagService())->isEnabled('pharmacy.enabled');
    }

    /** Catálogo activo de farmacias aliadas. */
    public function farmacias(): array
    {
        return $this->db->query("SELECT * FROM farmacias WHERE activa = 1 ORDER BY nombre")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // Pedido del paciente
    // ================================================================

    /**
     * El paciente convierte su fórmula en pedido a domicilio.
     */
    public function pedir(int $prescripcionId, int $usuarioId, int $direccionId, int $farmaciaId): array
    {
        if (!$this->habilitado()) {
            return $this->fallo('La farmacia a domicilio no está habilitada.', 'FLAG_OFF');
        }

        // Prescripción del paciente, emitida, de evolución firmada y vigente
        $stmt = $this->db->prepare(
            "SELECT pr.id, pr.codigo, pr.estado, pr.fecha_emision,
                    e.estado AS evolucion_estado, e.paciente_id,
                    pac.usuario_id AS paciente_usuario_id
             FROM prescripciones pr
             INNER JOIN evoluciones e ON pr.evolucion_id = e.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             WHERE pr.id = :id"
        );
        $stmt->execute([':id' => $prescripcionId]);
        $formula = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$formula || (int)$formula['paciente_usuario_id'] !== $usuarioId) {
            return $this->fallo('La fórmula no existe o no es tuya.');
        }
        if ($formula['estado'] !== 'emitida' || $formula['evolucion_estado'] !== 'firmada') {
            return $this->fallo('Solo las fórmulas emitidas de una historia firmada se convierten en pedido.');
        }
        $vigenciaDias = max(1, (new ConfigService())->getInt('farmacia_vigencia_formula_dias', 30));
        if (strtotime((string)$formula['fecha_emision']) < strtotime("-{$vigenciaDias} days")) {
            return $this->fallo("La fórmula superó su vigencia de {$vigenciaDias} días — pide una nueva valoración.", 'EXPIRED');
        }

        // Un pedido vivo por prescripción
        $stmt = $this->db->prepare(
            "SELECT codigo FROM pedidos_farmacia
             WHERE prescripcion_id = :id AND estado NOT IN ('cancelada','rechazada','entregada')"
        );
        $stmt->execute([':id' => $prescripcionId]);
        if ($vivo = $stmt->fetchColumn()) {
            return $this->fallo("Esta fórmula ya tiene un pedido en curso ({$vivo}).", 'ALREADY_EXISTS');
        }

        // Dirección del paciente y farmacia activa
        $stmt = $this->db->prepare("SELECT id FROM direcciones WHERE id = :id AND paciente_id = :pid");
        $stmt->execute([':id' => $direccionId, ':pid' => (int)$formula['paciente_id']]);
        if (!$stmt->fetch()) {
            return $this->fallo('La dirección de entrega no es tuya.');
        }
        $stmt = $this->db->prepare("SELECT id, nombre FROM farmacias WHERE id = :id AND activa = 1");
        $stmt->execute([':id' => $farmaciaId]);
        $farmacia = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$farmacia) {
            return $this->fallo('La farmacia seleccionada no está disponible.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "INSERT INTO pedidos_farmacia (prescripcion_id, paciente_id, direccion_entrega_id, farmacia_id)
                 VALUES (:pr, :pac, :dir, :far)"
            )->execute([':pr' => $prescripcionId, ':pac' => (int)$formula['paciente_id'],
                        ':dir' => $direccionId, ':far' => $farmaciaId]);
            $pedidoId = (int)$this->db->lastInsertId();
            $codigo = 'PED-' . str_pad((string)$pedidoId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE pedidos_farmacia SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $pedidoId]);

            // Nunca ítems sueltos: el pedido referencia TODOS los de la fórmula
            $this->db->prepare(
                "INSERT INTO pedido_farmacia_items (pedido_id, prescripcion_item_id)
                 SELECT :pedido, id FROM prescripcion_items WHERE prescripcion_id = :pr"
            )->execute([':pedido' => $pedidoId, ':pr' => $prescripcionId]);

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('FarmaciaService::pedir: ' . $e->getMessage());
            return $this->fallo('Error interno al crear el pedido.');
        }

        (new Auditoria())->log($usuarioId, 'crear_pedido_farmacia', 'pedidos_farmacia', $pedidoId,
            null, ['codigo' => $codigo, 'formula' => $formula['codigo'], 'farmacia' => $farmacia['nombre']],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        (new NotificationService())->notificarRol(3, 'pedido_farmacia',
            'Nuevo pedido de farmacia',
            "El pedido {$codigo} (fórmula {$formula['codigo']}) espera validación de {$farmacia['nombre']}.",
            'coordinador/farmacia');

        \Core\EventBus::dispatch('PrescriptionReceived', ['pedido_id' => $pedidoId, 'prescripcion_id' => $prescripcionId]);

        return $this->ok("Pedido {$codigo} creado. La farmacia validará stock y vigencia de tu fórmula.",
            ['pedido_id' => $pedidoId, 'codigo' => $codigo]);
    }

    /**
     * El paciente confirma la recepción (cierra el ciclo) — también
     * puede confirmarla el coordinador como repartidor.
     */
    public function confirmarEntrega(int $pedidoId, int $usuarioId): array
    {
        $pedido = $this->porId($pedidoId);
        if (!$pedido) {
            return $this->fallo('El pedido no existe.');
        }
        if (!in_array('entregada', self::TRANSICIONES[$pedido['estado']], true)) {
            return $this->fallo('Solo se confirma un pedido en despacho.');
        }

        $esDueno = (int)$pedido['paciente_usuario_id'] === $usuarioId;
        $esGestor = (new AuthorizationService())->can($usuarioId, 'pharmacy.manage_orders');
        if (!$esDueno && !$esGestor) {
            return $this->fallo('Solo el paciente (o la coordinación como repartidor) confirma la entrega.');
        }

        $this->db->prepare(
            "UPDATE pedidos_farmacia
             SET estado = 'entregada', entregada_en = NOW(), confirmada_por = :quien
             WHERE id = :id"
        )->execute([':quien' => $esDueno ? 'paciente' : 'repartidor', ':id' => $pedidoId]);

        \Core\EventBus::dispatch('MedicationDelivered', ['pedido_id' => $pedidoId]);

        return $this->ok("Pedido {$pedido['codigo']} entregado. Gracias por confirmar.");
    }

    /** Cancelación: paciente dueño (solo pendiente) o coordinación (pendiente/validada). */
    public function cancelar(int $pedidoId, int $usuarioId, string $motivo): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('La cancelación exige un motivo.');
        }
        $pedido = $this->porId($pedidoId);
        if (!$pedido) {
            return $this->fallo('El pedido no existe.');
        }

        $esDueno = (int)$pedido['paciente_usuario_id'] === $usuarioId;
        $esGestor = (new AuthorizationService())->can($usuarioId, 'pharmacy.resolve_incidents');
        if (!$esDueno && !$esGestor) {
            return $this->fallo('Solo el paciente o la coordinación cancelan un pedido.');
        }
        if ($esDueno && !$esGestor && $pedido['estado'] !== 'pendiente') {
            return $this->fallo('Tu pedido ya está en manos de la farmacia — pide la cancelación a soporte.');
        }
        if (!in_array('cancelada', self::TRANSICIONES[$pedido['estado']], true)) {
            return $this->fallo("Un pedido {$pedido['estado']} ya no se cancela.");
        }

        $this->db->prepare(
            "UPDATE pedidos_farmacia SET estado = 'cancelada', cancelado_motivo = :motivo WHERE id = :id"
        )->execute([':motivo' => mb_substr($motivo, 0, 255), ':id' => $pedidoId]);

        \Core\EventBus::dispatch('PharmacyOrderCancelled', ['pedido_id' => $pedidoId]);

        return $this->ok("Pedido {$pedido['codigo']} cancelado.");
    }

    // ================================================================
    // Gestión del coordinador (pharmacy.manage_orders)
    // ================================================================

    /** Validación de la farmacia: stock + fórmula OK, fija costos. */
    public function validar(int $pedidoId, int $actorId, float $costoMedicamentos, float $costoDomicilio): array
    {
        $pedido = $this->porId($pedidoId);
        if (!$pedido) {
            return $this->fallo('El pedido no existe.');
        }
        if (!in_array('validada', self::TRANSICIONES[$pedido['estado']], true)) {
            return $this->fallo("Un pedido {$pedido['estado']} no se valida.");
        }
        if ($costoMedicamentos < 0 || $costoDomicilio < 0) {
            return $this->fallo('Los costos no pueden ser negativos.');
        }

        $this->db->prepare(
            "UPDATE pedidos_farmacia
             SET estado = 'validada', costo_medicamentos = :med, costo_domicilio = :dom
             WHERE id = :id"
        )->execute([':med' => $costoMedicamentos, ':dom' => $costoDomicilio, ':id' => $pedidoId]);

        $total = number_format($costoMedicamentos + $costoDomicilio, 0, ',', '.');
        (new NotificationService())->notificar((int)$pedido['paciente_usuario_id'], 'pedido_farmacia',
            'Tu pedido fue validado',
            "La farmacia confirmó tu pedido {$pedido['codigo']}. Total a pagar contra entrega: \${$total}.",
            'paciente/solicitudes/detalle?id=' . (int)$pedido['solicitud_id']);

        \Core\EventBus::dispatch('MedicationValidated', ['pedido_id' => $pedidoId]);

        return $this->ok("Pedido {$pedido['codigo']} validado (total \${$total}, cobro contra entrega).");
    }

    /** Rechazo con orientación (sin stock / fórmula vencida / aclaración). */
    public function rechazar(int $pedidoId, int $actorId, string $motivo): array
    {
        if (!(new AuthorizationService())->can($actorId, 'pharmacy.resolve_incidents')) {
            return $this->fallo('No tienes permiso para resolver incidencias de farmacia.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('El rechazo exige un motivo que oriente al paciente.');
        }
        $pedido = $this->porId($pedidoId);
        if (!$pedido) {
            return $this->fallo('El pedido no existe.');
        }
        if (!in_array('rechazada', self::TRANSICIONES[$pedido['estado']], true)) {
            return $this->fallo("Un pedido {$pedido['estado']} no se rechaza.");
        }

        $this->db->prepare(
            "UPDATE pedidos_farmacia SET estado = 'rechazada', rechazo_motivo = :motivo WHERE id = :id"
        )->execute([':motivo' => mb_substr($motivo, 0, 255), ':id' => $pedidoId]);

        (new NotificationService())->notificar((int)$pedido['paciente_usuario_id'], 'pedido_farmacia',
            'Tu pedido no pudo procesarse',
            "El pedido {$pedido['codigo']} fue rechazado: {$motivo}. Si necesitas el medicamento, contáctanos.",
            'paciente/solicitudes/detalle?id=' . (int)$pedido['solicitud_id']);

        \Core\EventBus::dispatch('PharmacyOrderRejected', ['pedido_id' => $pedidoId]);

        return $this->ok("Pedido {$pedido['codigo']} rechazado y paciente orientado.");
    }

    /** validada → en_preparacion. */
    public function preparar(int $pedidoId, int $actorId): array
    {
        return $this->transicionSimple($pedidoId, 'en_preparacion', 'MedicationPrepared',
            fn($p) => "Pedido {$p['codigo']} en preparación.");
    }

    /** en_preparacion → en_despacho (con responsable de entrega). */
    public function despachar(int $pedidoId, int $actorId, string $responsable): array
    {
        $responsable = trim($responsable);
        if (mb_strlen($responsable) < 3) {
            return $this->fallo('Indica el responsable de la entrega.');
        }
        $pedido = $this->porId($pedidoId);
        if (!$pedido) {
            return $this->fallo('El pedido no existe.');
        }
        if (!in_array('en_despacho', self::TRANSICIONES[$pedido['estado']], true)) {
            return $this->fallo("Un pedido {$pedido['estado']} no se despacha.");
        }

        $this->db->prepare(
            "UPDATE pedidos_farmacia
             SET estado = 'en_despacho', responsable_entrega = :resp, despachada_en = NOW()
             WHERE id = :id"
        )->execute([':resp' => mb_substr($responsable, 0, 120), ':id' => $pedidoId]);

        (new NotificationService())->notificar((int)$pedido['paciente_usuario_id'], 'pedido_farmacia',
            'Tu pedido va en camino',
            "El pedido {$pedido['codigo']} salió con {$responsable}. Confirma la recepción cuando llegue.",
            'paciente/solicitudes/detalle?id=' . (int)$pedido['solicitud_id']);

        \Core\EventBus::dispatch('MedicationDispatched', ['pedido_id' => $pedidoId]);

        return $this->ok("Pedido {$pedido['codigo']} en despacho con {$responsable}.");
    }

    /**
     * Cron: cierre automático de despachos sin confirmación en 24 h
     * (con nota 'auto' y derecho a reclamo por soporte).
     */
    public function cierreAutomaticoEntregas(): array
    {
        $stmt = $this->db->query(
            "SELECT id, codigo FROM pedidos_farmacia
             WHERE estado = 'en_despacho' AND despachada_en < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
        );
        $cerrados = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $this->db->prepare(
                "UPDATE pedidos_farmacia
                 SET estado = 'entregada', entregada_en = NOW(), confirmada_por = 'auto'
                 WHERE id = :id AND estado = 'en_despacho'"
            )->execute([':id' => (int)$p['id']]);
            $cerrados++;
        }
        return ['cerrados_automaticamente' => $cerrados];
    }

    // ================================================================
    // Consultas
    // ================================================================

    /** Pedido con contexto (paciente, fórmula, farmacia, solicitud). */
    public function porId(int $pedidoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pf.*, pr.codigo AS formula_codigo, f.nombre AS farmacia,
                    pac.usuario_id AS paciente_usuario_id,
                    CONCAT(u.nombre, ' ', u.apellido) AS paciente,
                    a.solicitud_id
             FROM pedidos_farmacia pf
             INNER JOIN prescripciones pr ON pf.prescripcion_id = pr.id
             INNER JOIN evoluciones e ON pr.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN farmacias f ON pf.farmacia_id = f.id
             INNER JOIN pacientes pac ON pf.paciente_id = pac.id
             INNER JOIN usuarios u ON pac.usuario_id = u.id
             WHERE pf.id = :id"
        );
        $stmt->execute([':id' => $pedidoId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        return $p ?: null;
    }

    /** Tablero del coordinador. */
    public function tablero(): array
    {
        return $this->db->query(
            "SELECT pf.*, pr.codigo AS formula_codigo, f.nombre AS farmacia,
                    CONCAT(u.nombre, ' ', u.apellido) AS paciente,
                    d.direccion AS direccion_entrega,
                    (SELECT COUNT(*) FROM pedido_farmacia_items i WHERE i.pedido_id = pf.id) AS items
             FROM pedidos_farmacia pf
             INNER JOIN prescripciones pr ON pf.prescripcion_id = pr.id
             INNER JOIN farmacias f ON pf.farmacia_id = f.id
             INNER JOIN pacientes pac ON pf.paciente_id = pac.id
             INNER JOIN usuarios u ON pac.usuario_id = u.id
             INNER JOIN direcciones d ON pf.direccion_entrega_id = d.id
             ORDER BY FIELD(pf.estado, 'pendiente','validada','en_preparacion','en_despacho','entregada','rechazada','cancelada'), pf.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Pedidos de las fórmulas de una solicitud (vista del paciente). */
    public function pedidosDeSolicitud(int $solicitudId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pf.*, pr.codigo AS formula_codigo, f.nombre AS farmacia
             FROM pedidos_farmacia pf
             INNER JOIN prescripciones pr ON pf.prescripcion_id = pr.id
             INNER JOIN evoluciones e ON pr.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN farmacias f ON pf.farmacia_id = f.id
             WHERE a.solicitud_id = :id
             ORDER BY pf.id DESC"
        );
        $stmt->execute([':id' => $solicitudId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================

    private function transicionSimple(int $pedidoId, string $nuevoEstado, string $evento, callable $mensaje): array
    {
        $pedido = $this->porId($pedidoId);
        if (!$pedido) {
            return $this->fallo('El pedido no existe.');
        }
        if (!in_array($nuevoEstado, self::TRANSICIONES[$pedido['estado']], true)) {
            return $this->fallo("Un pedido {$pedido['estado']} no pasa a {$nuevoEstado}.");
        }

        $this->db->prepare("UPDATE pedidos_farmacia SET estado = :e WHERE id = :id")
            ->execute([':e' => $nuevoEstado, ':id' => $pedidoId]);

        \Core\EventBus::dispatch($evento, ['pedido_id' => $pedidoId]);

        return $this->ok($mensaje($pedido));
    }

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data];
    }

    private function fallo(string $mensaje, ?string $code = null): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null,
                'errors' => $code ? ['code' => $code] : null];
    }
}
