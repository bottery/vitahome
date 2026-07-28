<?php

namespace App\Models;

class Pago extends BaseModel
{
    /**
     * Crea un nuevo registro de pago (Intención)
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO pagos (solicitud_id, monto, descuento, impuestos, metodo_pago_id, estado_id, referencia_pago)
                VALUES (:sol_id, :monto, :descuento, :impuestos, :metodo, :estado, :ref)";
        $this->execute($sql, [
            ':sol_id'    => $data['solicitud_id'],
            ':monto'     => $data['monto'],
            ':descuento' => $data['descuento'] ?? 0,
            ':impuestos' => $data['impuestos'] ?? 0,
            ':metodo'    => $data['metodo_pago_id'],
            ':estado'    => $data['estado_id'],
            ':ref'       => $data['referencia_pago']
        ]);
        $id = $this->lastInsertId();

        // Código formal del pago (F-1, 06 §3.2): propio e inmutable,
        // independiente de la referencia bancaria que digite el paciente.
        $this->execute(
            "UPDATE pagos SET codigo = :codigo WHERE id = :id",
            [':codigo' => 'PAY-' . str_pad((string)$id, 8, '0', STR_PAD_LEFT), ':id' => $id]
        );

        return $id;
    }

    /**
     * Actualiza el estado de un pago
     */
    public function updateEstado(int $solicitudId, int $nuevoEstadoId, ?string $notasVerificacion = null, ?int $verificadoPor = null, ?string $dispositivo = null): void
    {
        $sql = "UPDATE pagos
                SET estado_id = :estado_id,
                    notas_verificacion = :notas,
                    verificado_por = :verificado_por,
                    dispositivo_aprobacion = COALESCE(:dispositivo, dispositivo_aprobacion),
                    fecha_verificacion = CURRENT_TIMESTAMP
                WHERE solicitud_id = :solicitud_id";
        $this->execute($sql, [
            ':estado_id' => $nuevoEstadoId,
            ':notas' => $notasVerificacion,
            ':verificado_por' => $verificadoPor,
            ':dispositivo' => $dispositivo !== null ? substr($dispositivo, 0, 255) : null,
            ':solicitud_id' => $solicitudId
        ]);
    }

    /**
     * Obtiene el último pago de una solicitud
     */
    public function findLastBySolicitud(int $solicitudId): ?array
    {
        $sql = "SELECT * FROM pagos WHERE solicitud_id = :solicitud_id ORDER BY id DESC LIMIT 1";
        return $this->queryOne($sql, [':solicitud_id' => $solicitudId]);
    }

    /**
     * Registra el comprobante de transferencia subido por el paciente.
     */
    public function guardarComprobante(int $pagoId, string $path, string $nombreArchivo, string $mime, int $bytes, ?string $referencia = null): void
    {
        $sql = "UPDATE pagos
                SET comprobante = :path,
                    nombre_archivo_comprobante = :nombre,
                    mime_type_comprobante = :mime,
                    tamano_bytes_comprobante = :bytes,
                    referencia_pago = COALESCE(:ref, referencia_pago)
                WHERE id = :id";
        $this->execute($sql, [
            ':path'   => $path,
            ':nombre' => $nombreArchivo,
            ':mime'   => $mime,
            ':bytes'  => $bytes,
            ':ref'    => $referencia,
            ':id'     => $pagoId
        ]);
    }

    /**
     * Obtiene un pago por id (sin filtro de pertenencia — uso interno/coordinador).
     */
    public function findById(int $pagoId): ?array
    {
        return $this->queryOne("SELECT * FROM pagos WHERE id = :id", [':id' => $pagoId]);
    }

    /**
     * Obtiene la información resumida para el Checkout, cruzada con la solicitud y validando al paciente.
     */
    public function getResumenCheckout(int $pagoId, int $usuarioId): ?array
    {
        $sql = "SELECT p.*, s.codigo as solicitud_codigo, s.tarifa, s.estado_id as solicitud_estado_id,
                       e.nombre as especialidad, m.nombre as modalidad
                FROM pagos p
                INNER JOIN solicitudes s ON p.solicitud_id = s.id
                INNER JOIN especialidades e ON s.especialidad_id = e.id
                INNER JOIN modalidades m ON s.modalidad_id = m.id
                WHERE p.id = :id AND s.paciente_id = (SELECT id FROM pacientes WHERE usuario_id = :uid LIMIT 1)";
        
        return $this->queryOne($sql, [
            ':id' => $pagoId,
            ':uid' => $usuarioId
        ]);
    }
}
