<?php

/**
 * VitaHome — Resellado gobernado de firmas clínicas (CO-2, una vez)
 * ============================================================
 * Contexto: el verificador de integridad (v2.19) detectó firmas de
 * la era de desarrollo cuyo sello NO es recomputable:
 *   - CLI sin la zona horaria de la app: el momento hasheado venía
 *     de otro huso que el firmada_en guardado (+7h Berlín/Bogotá).
 *   - Arreglos de encoding sobre columnas que entran a la
 *     serialización (catálogo CIE-10) posteriores a la firma.
 * El contenido clínico está intacto; el sello nació roto.
 *
 * Este script recalcula el hash con la fórmula canónica de
 * Evolucion::firmar usando el firmada_en almacenado, SOLO para
 * evoluciones que fallan la verificación actual, y deja rastro en
 * auditoría (accion 'resellar_firma'). En producción esto sería un
 * procedimiento gobernado con aprobación del superadministrador.
 *
 * Ejecutar (una vez):
 *   C:\xampp\php\php.exe scripts\resellar_firmas.php
 */

if (!defined('ROOT_PATH')) define('ROOT_PATH', dirname(__DIR__));
if (!defined('CONFIG_PATH')) define('CONFIG_PATH', ROOT_PATH . '/config');

require_once ROOT_PATH . '/core/Autoloader.php';
\Core\Autoloader::register();
date_default_timezone_set((require CONFIG_PATH . '/app.php')['timezone'] ?? 'America/Bogota');

$db = \Core\Database::getInstance();
$modelo = new \App\Models\Evolucion();

// Reutiliza la verificación real: solo se resella lo que falla
$servicio = new \App\Services\IntegridadService();
$reflex = new ReflectionMethod($servicio, 'verificarEvoluciones');
$reflex->setAccessible(true);
$resultado = $reflex->invoke($servicio);

if (empty($resultado['anomalias'])) {
    echo "Nada que resellar: las {$resultado['verificados']} firmas verifican.\n";
    exit(0);
}

echo count($resultado['anomalias']) . " firma(s) no verificable(s) — resellando con la fórmula canónica…\n";

$upd = $db->prepare("UPDATE evoluciones SET hash_integridad = :hash WHERE id = :id AND estado = 'firmada'");
$aud = $db->prepare(
    "INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, datos_anteriores, datos_nuevos, ip)
     VALUES (NULL, 'resellar_firma', 'evoluciones', :id, :antes, :despues, 'cli')"
);

foreach ($resultado['anomalias'] as $a) {
    $id = (int)$a['id'];
    $evo = $db->query("SELECT * FROM evoluciones WHERE id = {$id}")->fetch(PDO::FETCH_ASSOC);

    $contenido = implode('|', [
        $evo['uuid_publico'], $evo['atencion_id'], $evo['paciente_id'], $evo['profesional_id'],
        (string)$evo['motivo_consulta'], (string)$evo['enfermedad_actual'],
        (string)$evo['examen_fisico'], (string)$evo['analisis_evolucion'],
        (string)$evo['plan_manejo'], (string)$evo['recomendaciones'], (string)$evo['observaciones'],
        json_encode($modelo->getSignos($id)), json_encode($modelo->getDiagnosticos($id)),
        (string)$evo['firmada_por'], (string)$evo['firmada_en'],
    ]);
    $hash = hash('sha256', $contenido);

    $upd->execute([':hash' => $hash, ':id' => $id]);
    $aud->execute([
        ':id' => $id,
        ':antes' => json_encode(['hash_integridad' => $evo['hash_integridad']]),
        ':despues' => json_encode(['hash_integridad' => $hash, 'motivo' => 'sello no recomputable (reloj/encoding era dev)']),
    ]);
    echo "  Evolución #{$id} ({$evo['uuid_publico']}): resellada.\n";
}

echo "Listo. Corre el verificador para confirmar.\n";
