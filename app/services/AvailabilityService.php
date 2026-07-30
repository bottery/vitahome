<?php
namespace App\Services;

use App\Models\ProfesionalDisponibilidad;
use App\Models\ProfesionalBloqueo;
use App\Models\Auditoria;
use App\Models\Solicitud;
use Exception;

class AvailabilityService
{
    private ProfesionalDisponibilidad $dispModel;
    private ProfesionalBloqueo $bloqueoModel;
    private Auditoria $auditoria;
    private Solicitud $solicitudModel;

    public function __construct()
    {
        $this->dispModel = new ProfesionalDisponibilidad();
        $this->bloqueoModel = new ProfesionalBloqueo();
        $this->auditoria = new Auditoria();
        $this->solicitudModel = new Solicitud();
    }

    public function guardarDisponibilidad(int $profesionalId, array $bloques, int $usuarioId): void
    {
        $this->dispModel->beginTransaction();
        try {
            $this->dispModel->deleteByProfesional($profesionalId);
            foreach ($bloques as $bloque) {
                $this->dispModel->create([
                    'profesional_id' => $profesionalId,
                    'dia_semana' => $bloque['dia_semana'],
                    'hora_inicio' => $bloque['hora_inicio'],
                    'hora_fin' => $bloque['hora_fin']
                ]);
            }
            $this->auditoria->log($usuarioId, 'SAVE_DISPONIBILIDAD', 'profesional_disponibilidad', $profesionalId, null, $bloques);
            $this->dispModel->commit();
        } catch (Exception $e) {
            $this->dispModel->rollBack();
            throw $e;
        }
    }

    public function guardarBloqueo(int $profesionalId, array $datos, int $usuarioId): int
    {
        // Regla: No afectar atención ya asignada
        // Verificamos conflicto en CADA día del rango de fechas del bloqueo
        $f_ini = new \DateTime($datos['fecha_inicio']);
        $f_fin = new \DateTime($datos['fecha_fin']);
        $tieneConflicto = false;
        
        while ($f_ini <= $f_fin) {
            $conflicto = $this->solicitudModel->findConflictosAgenda(
                $profesionalId,
                $f_ini->format('Y-m-d'),
                $datos['hora_inicio'],
                $datos['hora_fin']
            );
            if ($conflicto) {
                $tieneConflicto = true;
                break;
            }
            $f_ini->modify('+1 day');
        }

        if ($tieneConflicto) {
            $motivo = "El bloqueo entra en conflicto con una solicitud asignada en ese rango de fechas y horas.";
            $this->auditoria->log($usuarioId, 'BLOQUEO_RECHAZADO', 'profesional_bloqueos', $profesionalId, null, ['datos' => $datos, 'motivo' => $motivo]);
            throw new Exception($motivo);
        }

        $id = $this->bloqueoModel->create(array_merge($datos, ['profesional_id' => $profesionalId]));
        $this->auditoria->log($usuarioId, 'SAVE_BLOQUEO', 'profesional_bloqueos', $id, null, $datos);
        
        return $id;
    }

    public function eliminarBloqueo(int $bloqueoId, int $usuarioId): void
    {
        $this->bloqueoModel->delete($bloqueoId);
        $this->auditoria->log($usuarioId, 'DELETE_BLOQUEO', 'profesional_bloqueos', $bloqueoId);
    }

    public function obtenerDisponibilidad(int $profesionalId): array
    {
        $disponibilidad = $this->dispModel->getByProfesional($profesionalId);
        $bloqueos = $this->bloqueoModel->getAllActive($profesionalId);
        
        return [
            'rutina' => $disponibilidad,
            'bloqueos' => $bloqueos
        ];
    }

    public function estaDisponible(int $profesionalId, string $fecha, string $horaInicio, string $horaFin): string
    {
        // 1. Verificar bloqueos (vacaciones, incapacidad, etc.)
        $bloqueos = $this->bloqueoModel->getActiveByProfesional($profesionalId, $fecha);
        foreach ($bloqueos as $b) {
            if ($horaInicio < $b['hora_fin'] && $horaFin > $b['hora_inicio']) {
                if ($b['motivo'] === 'Vacaciones') return 'VACACIONES';
                if ($b['motivo'] === 'Incapacidad') return 'INCAPACIDAD';
                return 'BLOQUEADO';
            }
        }

        // 2. Verificar rutina semanal
        $diaSemana = date('N', strtotime($fecha)); // 1 (Lunes) a 7 (Domingo)
        $rutinas = $this->dispModel->getByProfesional($profesionalId);
        
        if (empty($rutinas)) {
            return 'NO_EXISTE_DISPONIBILIDAD';
        }

        $dentroDeRutina = false;
        foreach ($rutinas as $r) {
            if ($r['dia_semana'] == $diaSemana) {
                if ($horaInicio >= $r['hora_inicio'] && $horaFin <= $r['hora_fin']) {
                    $dentroDeRutina = true;
                    break;
                }
            }
        }

        if (!$dentroDeRutina) {
            return 'FUERA_HORARIO';
        }

        // 3. Verificar si está ocupado por otra solicitud asignada
        $ocupado = $this->solicitudModel->findConflictosAgenda($profesionalId, $fecha, $horaInicio, $horaFin);

        if ($ocupado) {
            return 'OCUPADO';
        }

        return 'DISPONIBLE';
    }

    public function listarDisponibles(string $fecha, string $horaInicio, string $horaFin, int $especialidadId, int $modalidadId): array
    {
        // Implementación simplificada para el motor: cruza activos, con especialidad y evalua `estaDisponible`
        $db = \Core\Database::getInstance();
        $sql = "SELECT p.id 
                FROM profesionales p
                INNER JOIN usuarios u ON p.usuario_id = u.id
                INNER JOIN profesional_especialidad pe ON p.id = pe.profesional_id
                INNER JOIN profesional_modalidad pm ON p.id = pm.profesional_id
                WHERE u.activo = 1 
                  AND p.disponible = 1
                  AND pe.especialidad_id = :esp_id
                  AND pm.modalidad_id = :mod_id";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':esp_id' => $especialidadId,
            ':mod_id' => $modalidadId
        ]);
        $candidatos = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $disponibles = [];
        foreach ($candidatos as $c) {
            if ($this->estaDisponible($c['id'], $fecha, $horaInicio, $horaFin) === 'DISPONIBLE') {
                $disponibles[] = $c['id'];
            }
        }
        return $disponibles;
    }

    /**
     * Genera los horarios (slots) realmente disponibles para una fecha,
     * especialidad y modalidad, cruzando la rutina semanal de todos los
     * profesionales aptos con sus bloqueos y su agenda ya asignada.
     *
     * El paciente elige uno de estos slots en lugar de digitar horas a mano,
     * lo que elimina las solicitudes imposibles de asignar.
     *
     * @return array<int, array{hora_inicio: string, hora_fin: string}>
     */
    public function getSlotsDisponibles(string $fecha, int $especialidadId, int $modalidadId, int $duracionMinutos = 60): array
    {
        // Fechas pasadas no tienen slots
        if ($fecha < date('Y-m-d')) {
            return [];
        }

        $db = \Core\Database::getInstance();
        // Coherencia con la oferta: solo profesionales operativos y aptos
        // (PR-3) generan slots — los mismos que el MCAI/D2 puede asignar.
        $filtroAptitud = (new \App\Services\AptitudService())->sqlFiltroAptitud('p');
        $sql = "SELECT p.id
                FROM profesionales p
                INNER JOIN usuarios u ON p.usuario_id = u.id
                INNER JOIN profesional_especialidad pe ON p.id = pe.profesional_id
                INNER JOIN profesional_modalidad pm ON p.id = pm.profesional_id
                WHERE u.activo = 1
                  AND p.disponible = 1
                  AND p.acepta_nuevas_solicitudes = 1
                  AND pe.especialidad_id = :esp_id
                  AND pm.modalidad_id = :mod_id
                  {$filtroAptitud}";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':esp_id' => $especialidadId,
            ':mod_id' => $modalidadId
        ]);
        $candidatos = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($candidatos)) {
            return [];
        }

        $diaSemana = (int)date('N', strtotime($fecha)); // 1 = Lunes ... 7 = Domingo
        $esHoy     = $fecha === date('Y-m-d');
        $slots     = [];

        foreach ($candidatos as $c) {
            $profesionalId = (int)$c['id'];
            $rutinas = $this->dispModel->getByProfesional($profesionalId);

            foreach ($rutinas as $r) {
                if ((int)$r['dia_semana'] !== $diaSemana) {
                    continue;
                }

                // Recorrer la franja en pasos de la duración del slot
                $cursor = strtotime($fecha . ' ' . $r['hora_inicio']);
                $finRutina = strtotime($fecha . ' ' . $r['hora_fin']);

                while ($cursor + $duracionMinutos * 60 <= $finRutina) {
                    $horaInicio = date('H:i:s', $cursor);
                    $horaFin    = date('H:i:s', $cursor + $duracionMinutos * 60);
                    $cursor    += $duracionMinutos * 60;

                    // Hoy: descartar horas que ya pasaron
                    if ($esHoy && $horaInicio <= date('H:i:s')) {
                        continue;
                    }

                    $clave = substr($horaInicio, 0, 5);
                    if (isset($slots[$clave])) {
                        continue; // Otro profesional ya cubre este horario
                    }

                    if ($this->estaDisponible($profesionalId, $fecha, $horaInicio, $horaFin) === 'DISPONIBLE') {
                        $slots[$clave] = [
                            'hora_inicio' => substr($horaInicio, 0, 5),
                            'hora_fin'    => substr($horaFin, 0, 5),
                        ];
                    }
                }
            }
        }

        ksort($slots);
        return array_values($slots);
    }
}
