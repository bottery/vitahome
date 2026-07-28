<?php
require_once __DIR__ . '/../core/Autoloader.php';
\Core\Autoloader::register();

use App\Services\AvailabilityService;

$service = new AvailabilityService();
$profesionalId = 1; // Assuming Professional 1 exists
$usuarioId = 1;

function printResult($name, $closure) {
    echo "====================================\n";
    echo "Prueba: $name\n";
    try {
        $res = $closure();
        if ($res !== null) echo "[RESULTADO] $res\n";
        echo "[ÉXITO]\n";
    } catch (\Exception $e) {
        echo "[EXCEPCIÓN] " . $e->getMessage() . "\n";
    }
    echo "\n";
}

// 1. Profesional con dos bloques horarios el mismo día (Lunes = 1)
printResult("Guardar 2 bloques el mismo día", function() use ($service, $profesionalId, $usuarioId) {
    $service->guardarDisponibilidad($profesionalId, [
        ['dia_semana' => 1, 'hora_inicio' => '08:00:00', 'hora_fin' => '12:00:00'],
        ['dia_semana' => 1, 'hora_inicio' => '14:00:00', 'hora_fin' => '18:00:00']
    ], $usuarioId);
});

// 5. Consulta de disponibilidad exitosa (Lunes 09:00 - 10:00)
// Asumiremos que la fecha actual es el próximo Lunes
$nextMonday = date('Y-m-d', strtotime('next monday'));
printResult("Consulta Exitosa (dentro de horario)", function() use ($service, $profesionalId, $nextMonday) {
    return $service->estaDisponible($profesionalId, $nextMonday, '09:00:00', '10:00:00');
});

// 6. Consulta fuera del horario (Lunes 13:00 - 14:00)
printResult("Consulta Fuera de Horario", function() use ($service, $profesionalId, $nextMonday) {
    return $service->estaDisponible($profesionalId, $nextMonday, '13:00:00', '14:00:00');
});

// 2. Profesional en vacaciones
printResult("Guardar Vacaciones", function() use ($service, $profesionalId, $nextMonday, $usuarioId) {
    $service->guardarBloqueo($profesionalId, [
        'motivo' => 'Vacaciones',
        'fecha_inicio' => $nextMonday,
        'fecha_fin' => $nextMonday,
        'hora_inicio' => '00:00:00',
        'hora_fin' => '23:59:59',
        'estado' => 'ACTIVO',
        'observaciones' => 'Test de Vacaciones'
    ], $usuarioId);
});

// Re-consulta para ver si dice VACACIONES
printResult("Consulta en Vacaciones", function() use ($service, $profesionalId, $nextMonday) {
    return $service->estaDisponible($profesionalId, $nextMonday, '09:00:00', '10:00:00');
});

// 3. Profesional bloqueado temporalmente (Incapacidad)
$nextTuesday = date('Y-m-d', strtotime('next tuesday'));
printResult("Guardar Incapacidad (Bloqueo Temporal)", function() use ($service, $profesionalId, $nextTuesday, $usuarioId) {
    // Primero damos disponibilidad para que no diga fuera_horario
    $service->guardarDisponibilidad($profesionalId, [
        ['dia_semana' => 2, 'hora_inicio' => '08:00:00', 'hora_fin' => '18:00:00']
    ], $usuarioId);

    $service->guardarBloqueo($profesionalId, [
        'motivo' => 'Incapacidad',
        'fecha_inicio' => $nextTuesday,
        'fecha_fin' => $nextTuesday,
        'hora_inicio' => '10:00:00',
        'hora_fin' => '12:00:00'
    ], $usuarioId);
});

printResult("Consulta en Bloqueo Temporal", function() use ($service, $profesionalId, $nextTuesday) {
    return $service->estaDisponible($profesionalId, $nextTuesday, '10:30:00', '11:00:00');
});

// 4. Intento de bloqueo con atención ya asignada
// Necesitamos insertar una solicitud dummy asignada para probar esto
printResult("Intento de Bloqueo con atención asignada", function() use ($service, $profesionalId, $nextTuesday, $usuarioId) {
    // Insert dummy assigned request manually via DB
    $db = \Core\Database::getInstance();
    $db->exec("INSERT INTO solicitudes (paciente_id, especialidad_id, modalidad_id, tarifa, estado_id, profesional_id, fecha_solicitud, hora_inicio, hora_fin) 
               VALUES (1, 1, 1, 100, 2, $profesionalId, '$nextTuesday', '15:00:00', '16:00:00')");
    
    // Now attempt to block that time
    $service->guardarBloqueo($profesionalId, [
        'motivo' => 'Congreso',
        'fecha_inicio' => $nextTuesday,
        'fecha_fin' => $nextTuesday,
        'hora_inicio' => '14:00:00',
        'hora_fin' => '17:00:00'
    ], $usuarioId);
});

echo "Pruebas finalizadas.\n";
