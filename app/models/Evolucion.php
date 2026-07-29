<?php

namespace App\Models;

use Core\Model;

/**
 * VitaHome — Modelo: Evolución Clínica (Dominio 04, Fase C-1)
 * ============================================================
 * El documento clínico del encuentro. Reglas duras:
 *   - Una evolución firmada NUNCA se actualiza (guardas en cada método).
 *   - La firma calcula el hash de integridad (04 §3) sobre el contenido
 *     completo (evolución + signos + diagnósticos).
 */
class Evolucion extends Model
{
    /**
     * Crea el borrador de evolución al iniciar la atención, con los
     * datos denormalizados del encuentro (documento autocontenido).
     */
    public function crearDesdeAtencion(int $atencionId): int
    {
        $sql = "INSERT INTO evoluciones
                    (uuid_publico, atencion_id, paciente_id, beneficiario_id, profesional_id,
                     especialidad_id, tipo_atencion, ubicacion, motivo_consulta, estado)
                SELECT
                    UUID(), a.id, s.paciente_id, s.beneficiario_id, a.profesional_id,
                    s.especialidad_id, LOWER(m.nombre),
                    COALESCE(d.direccion, p.enlace_consulta_virtual),
                    s.motivo_consulta, 'borrador'
                FROM atenciones a
                INNER JOIN solicitudes s ON a.solicitud_id = s.id
                INNER JOIN modalidades m ON s.modalidad_id = m.id
                INNER JOIN profesionales p ON a.profesional_id = p.id
                LEFT JOIN direcciones d ON s.direccion_id = d.id
                WHERE a.id = :aid
                  AND NOT EXISTS (SELECT 1 FROM evoluciones e WHERE e.atencion_id = a.id)";
        $this->execute($sql, [':aid' => $atencionId]);

        $row = $this->queryOne("SELECT id FROM evoluciones WHERE atencion_id = :aid", [':aid' => $atencionId]);
        return (int)($row['id'] ?? 0);
    }

    public function findByAtencion(int $atencionId): ?array
    {
        return $this->queryOne("SELECT * FROM evoluciones WHERE atencion_id = :aid LIMIT 1", [':aid' => $atencionId]);
    }

    /**
     * Actualiza el contenido narrativo del borrador. Falla en firmadas.
     */
    public function guardarBorrador(int $evolucionId, array $d): bool
    {
        $sql = "UPDATE evoluciones SET
                    enfermedad_actual  = :enfermedad,
                    examen_fisico      = :examen,
                    analisis_evolucion = :analisis,
                    plan_manejo        = :plan,
                    recomendaciones    = :recomendaciones,
                    observaciones      = :observaciones
                WHERE id = :id AND estado = 'borrador'";
        return $this->execute($sql, [
            ':enfermedad'     => $d['enfermedad_actual'] ?? '',
            ':examen'         => $d['examen_fisico'] ?? '',
            ':analisis'       => $d['analisis_evolucion'] ?? '',
            ':plan'           => $d['plan_manejo'] ?? '',
            ':recomendaciones'=> $d['recomendaciones'] ?? null,
            ':observaciones'  => $d['observaciones'] ?? null,
            ':id'             => $evolucionId
        ]);
    }

    /**
     * Reemplaza la toma de signos vitales del borrador (C-1: una toma
     * editable; el esquema soporta N tomas para fases futuras).
     */
    public function guardarSignos(int $evolucionId, array $s, int $tomadoPor): void
    {
        // Guarda de inmutabilidad
        $estado = $this->queryOne("SELECT estado FROM evoluciones WHERE id = :id", [':id' => $evolucionId]);
        if (($estado['estado'] ?? '') !== 'borrador') {
            return;
        }

        $this->execute("DELETE FROM signos_vitales WHERE evolucion_id = :id", [':id' => $evolucionId]);

        $limpiar = fn($v) => ($v === '' || $v === null) ? null : $v;
        $peso  = $limpiar($s['peso_kg'] ?? null);
        $talla = $limpiar($s['talla_cm'] ?? null);

        // Si no llegó ningún valor, no se inserta toma vacía
        $valores = array_filter([
            $peso, $talla,
            $limpiar($s['ta_sistolica'] ?? null), $limpiar($s['ta_diastolica'] ?? null),
            $limpiar($s['frecuencia_cardiaca'] ?? null), $limpiar($s['frecuencia_respiratoria'] ?? null),
            $limpiar($s['saturacion_o2'] ?? null), $limpiar($s['temperatura_c'] ?? null),
            $limpiar($s['glucemia_mg_dl'] ?? null), $limpiar($s['dolor_escala'] ?? null),
        ], fn($v) => $v !== null);
        if (empty($valores)) {
            return;
        }

        // IMC calculado, nunca digitado (04 §4)
        $imc = null;
        if ($peso !== null && $talla !== null && (float)$talla > 0) {
            $imc = round((float)$peso / pow((float)$talla / 100, 2), 1);
        }

        $this->execute(
            "INSERT INTO signos_vitales
                (evolucion_id, tomado_por, peso_kg, talla_cm, imc, ta_sistolica, ta_diastolica,
                 frecuencia_cardiaca, frecuencia_respiratoria, saturacion_o2, temperatura_c,
                 glucemia_mg_dl, dolor_escala)
             VALUES (:eid, :por, :peso, :talla, :imc, :tas, :tad, :fc, :fr, :spo2, :temp, :glu, :dolor)",
            [
                ':eid' => $evolucionId, ':por' => $tomadoPor,
                ':peso' => $peso, ':talla' => $talla, ':imc' => $imc,
                ':tas' => $limpiar($s['ta_sistolica'] ?? null), ':tad' => $limpiar($s['ta_diastolica'] ?? null),
                ':fc' => $limpiar($s['frecuencia_cardiaca'] ?? null), ':fr' => $limpiar($s['frecuencia_respiratoria'] ?? null),
                ':spo2' => $limpiar($s['saturacion_o2'] ?? null), ':temp' => $limpiar($s['temperatura_c'] ?? null),
                ':glu' => $limpiar($s['glucemia_mg_dl'] ?? null), ':dolor' => $limpiar($s['dolor_escala'] ?? null),
            ]
        );
    }

    public function getSignos(int $evolucionId): ?array
    {
        return $this->queryOne(
            "SELECT * FROM signos_vitales WHERE evolucion_id = :id ORDER BY id DESC LIMIT 1",
            [':id' => $evolucionId]
        );
    }

    /**
     * Sincroniza los diagnósticos del borrador con la lista enviada.
     * $diagnosticos: [['codigo' => 'J00', 'tipo' => 'principal', 'observacion' => ''], ...]
     */
    public function sincronizarDiagnosticos(int $evolucionId, array $diagnosticos): void
    {
        $estado = $this->queryOne("SELECT estado FROM evoluciones WHERE id = :id", [':id' => $evolucionId]);
        if (($estado['estado'] ?? '') !== 'borrador') {
            return;
        }

        $this->execute("DELETE FROM diagnosticos WHERE evolucion_id = :id", [':id' => $evolucionId]);

        $stmt = $this->db->prepare(
            "INSERT INTO diagnosticos (evolucion_id, cie10_codigo, tipo, observacion)
             SELECT :eid, c.codigo, :tipo, :obs FROM catalogo_cie10 c WHERE c.codigo = :codigo AND c.activo = 1"
        );
        foreach ($diagnosticos as $dx) {
            $codigo = strtoupper(trim((string)($dx['codigo'] ?? '')));
            $tipo   = in_array($dx['tipo'] ?? '', ['principal', 'secundario', 'impresion_diagnostica'], true)
                ? $dx['tipo'] : 'secundario';
            if ($codigo === '') {
                continue;
            }
            $stmt->execute([
                ':eid' => $evolucionId,
                ':tipo' => $tipo,
                ':obs' => mb_substr(trim((string)($dx['observacion'] ?? '')), 0, 500) ?: null,
                ':codigo' => $codigo
            ]);
        }
    }

    public function getDiagnosticos(int $evolucionId): array
    {
        return $this->query(
            "SELECT d.cie10_codigo, d.tipo, d.observacion, c.descripcion
             FROM diagnosticos d
             INNER JOIN catalogo_cie10 c ON c.codigo = d.cie10_codigo
             WHERE d.evolucion_id = :id
             ORDER BY FIELD(d.tipo, 'principal', 'secundario', 'impresion_diagnostica'), d.id",
            [':id' => $evolucionId]
        );
    }

    public function contarPrincipales(int $evolucionId): int
    {
        $row = $this->queryOne(
            "SELECT COUNT(*) c FROM diagnosticos WHERE evolucion_id = :id AND tipo = 'principal'",
            [':id' => $evolucionId]
        );
        return (int)($row['c'] ?? 0);
    }

    /**
     * Firma la evolución: calcula el hash de integridad sobre el contenido
     * completo y sella. Solo borradores.
     */
    public function firmar(int $evolucionId, int $firmadaPorUsuarioId): bool
    {
        $evo = $this->queryOne("SELECT * FROM evoluciones WHERE id = :id AND estado = 'borrador'", [':id' => $evolucionId]);
        if (!$evo) {
            return false;
        }

        $signos = $this->getSignos($evolucionId);
        $dxs    = $this->getDiagnosticos($evolucionId);

        // El momento hasheado y el guardado deben ser EL MISMO string:
        // el verificador de integridad (CO-2) recalcula el hash desde
        // las columnas — con NOW() de MySQL el sello no sería recomputable.
        $momento = date('Y-m-d H:i:s');

        $contenido = implode('|', [
            $evo['uuid_publico'], $evo['atencion_id'], $evo['paciente_id'], $evo['profesional_id'],
            (string)$evo['motivo_consulta'], (string)$evo['enfermedad_actual'],
            (string)$evo['examen_fisico'], (string)$evo['analisis_evolucion'],
            (string)$evo['plan_manejo'], (string)$evo['recomendaciones'], (string)$evo['observaciones'],
            json_encode($signos), json_encode($dxs),
            (string)$firmadaPorUsuarioId, $momento
        ]);
        $hash = hash('sha256', $contenido);

        return $this->execute(
            "UPDATE evoluciones
             SET estado = 'firmada', firmada_en = :momento, firmada_por = :por, hash_integridad = :hash
             WHERE id = :id AND estado = 'borrador'",
            [':momento' => $momento, ':por' => $firmadaPorUsuarioId, ':hash' => $hash, ':id' => $evolucionId]
        );
    }

    // ================================================================
    // Adendas y lecturas (Fase C-2)
    // ================================================================

    /**
     * Agrega una adenda firmada a una evolución YA firmada, del propio
     * autor. La adenda se escribe y firma en un solo acto (04 §3).
     */
    public function agregarAdenda(int $evolucionId, int $autorUsuarioId, string $tipo, string $contenido): bool
    {
        if (!in_array($tipo, ['ampliacion', 'correccion', 'aclaracion', 'nota_seguimiento'], true)) {
            return false;
        }
        $contenido = trim($contenido);
        if ($contenido === '') {
            return false;
        }

        // Solo sobre evoluciones firmadas cuyo firmante sea el autor
        $evo = $this->queryOne(
            "SELECT id, uuid_publico, firmada_por FROM evoluciones WHERE id = :id AND estado = 'firmada'",
            [':id' => $evolucionId]
        );
        if (!$evo || (int)$evo['firmada_por'] !== $autorUsuarioId) {
            return false;
        }

        $hash = hash('sha256', implode('|', [
            $evo['uuid_publico'], $evolucionId, $tipo, $contenido, $autorUsuarioId, date('Y-m-d H:i:s')
        ]));

        return $this->execute(
            "INSERT INTO evolucion_adendas (evolucion_id, tipo, contenido, autor_usuario_id, hash_integridad)
             VALUES (:eid, :tipo, :contenido, :autor, :hash)",
            [':eid' => $evolucionId, ':tipo' => $tipo, ':contenido' => $contenido, ':autor' => $autorUsuarioId, ':hash' => $hash]
        );
    }

    public function getAdendas(int $evolucionId): array
    {
        return $this->query(
            "SELECT a.*, CONCAT(u.nombre, ' ', u.apellido) AS autor_nombre
             FROM evolucion_adendas a
             INNER JOIN usuarios u ON a.autor_usuario_id = u.id
             WHERE a.evolucion_id = :id
             ORDER BY a.firmada_en ASC",
            [':id' => $evolucionId]
        );
    }

    /**
     * Registra una lectura de contenido clínico (04 §1.3). Nunca rompe
     * el flujo del llamador.
     */
    public function registrarAcceso(int $usuarioId, string $rol, int $pacienteId, ?int $evolucionId, string $motivo): void
    {
        try {
            $this->execute(
                "INSERT INTO accesos_clinicos (usuario_id, rol_en_acceso, paciente_id, evolucion_id, motivo_acceso, ip)
                 VALUES (:uid, :rol, :pid, :eid, :motivo, :ip)",
                [
                    ':uid' => $usuarioId, ':rol' => $rol, ':pid' => $pacienteId,
                    ':eid' => $evolucionId, ':motivo' => $motivo,
                    ':ip' => $_SERVER['REMOTE_ADDR'] ?? null
                ]
            );
        } catch (\Throwable $e) {
            error_log('registrarAcceso clínico: ' . $e->getMessage());
        }
    }

    /**
     * Búsqueda type-ahead en el catálogo CIE-10.
     */
    public function buscarCie10(string $q, int $limit = 12): array
    {
        $limit = max(1, min(30, $limit));
        return $this->query(
            "SELECT codigo, descripcion FROM catalogo_cie10
             WHERE activo = 1 AND (codigo LIKE :cod OR descripcion LIKE :txt)
             ORDER BY codigo
             LIMIT {$limit}",
            [':cod' => strtoupper($q) . '%', ':txt' => '%' . $q . '%']
        );
    }
}
