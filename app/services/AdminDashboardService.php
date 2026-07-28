<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;
use Exception;
use DateTime;
use DateTimeZone;
use App\Helpers\BusinessConstants;

/**
 * VitaHome MVP 1.0 — Servicio de Dashboard para SuperAdministrador
 *
 * Agrupa la información de métricas (KPIs) desde la base de datos
 * para alimentar el Dashboard Ejecutivo (Épica 06).
 *
 * @package App\Services
 * @version 1.1.1
 * @author  Backend PHP VitaHome
 */
class AdminDashboardService
{
    /**
     * @var PDO Conexión a la base de datos
     */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Retorna todos los datos del Dashboard Ejecutivo.
     *
     * @return array<string, mixed>
     */
    public function getDashboardKpis(): array
    {
        return [
            'usuarios'        => $this->getUsuariosKpis(),
            'operacion'       => $this->getOperacionKpis(),
            'finanzas'        => $this->getFinanzasKpis(),
            'actividad'       => $this->getActividadKpis(),
            'accesos_rapidos' => $this->getQuickAccessLinks(),
        ];
    }

    /**
     * Prepara la respuesta enriquecida para un KPI.
     *
     * @param string    $id    Identificador único del KPI
     * @param string    $label Etiqueta legible del KPI
     * @param int|float $value Valor numérico del KPI
     * @return array<string, mixed>
     */
    private function formatKpiSuccess(string $id, string $label, $value): array
    {
        $timezone = new DateTimeZone('America/Bogota');
        $now = new DateTime('now', $timezone);

        return [
            'id'         => $id,
            'label'      => $label,
            'value'      => $value,
            'trend'      => null,
            'delta'      => null,
            'updated_at' => $now->format('c'),
            'status'     => 'ok',
            'message'    => null,
        ];
    }

    /**
     * Prepara la respuesta de error para un KPI.
     *
     * @param string $id      Identificador único del KPI
     * @param string $label   Etiqueta legible del KPI
     * @param string $message Mensaje de error
     * @return array<string, mixed>
     */
    private function formatKpiError(string $id, string $label, string $message): array
    {
        $timezone = new DateTimeZone('America/Bogota');
        $now = new DateTime('now', $timezone);

        return [
            'id'         => $id,
            'label'      => $label,
            'value'      => 0,
            'trend'      => null,
            'delta'      => null,
            'updated_at' => $now->format('c'),
            'status'     => 'error',
            'message'    => $message,
        ];
    }

    /**
     * TODO [EXTRACT_TO_REPOSITORY]: Este bloque se extraerá a DashboardRepository::countUsuarios()
     *
     * @return array<string, array<string, mixed>>
     */
    private function getUsuariosKpis(): array
    {
        try {
            $rolPaciente = BusinessConstants::ROL_PACIENTE;
            $rolProfesional = BusinessConstants::ROL_PROFESIONAL;
            $rolCoordinador = BusinessConstants::ROL_COORDINADOR;

            $sql = "SELECT 
                        SUM(IF(rol_id = :rol_paciente, 1, 0)) AS total_pacientes,
                        SUM(IF(rol_id = :rol_profesional, 1, 0)) AS total_profesionales,
                        SUM(IF(rol_id = :rol_coordinador, 1, 0)) AS total_coordinadores
                    FROM usuarios";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':rol_paciente', $rolPaciente, PDO::PARAM_INT);
            $stmt->bindValue(':rol_profesional', $rolProfesional, PDO::PARAM_INT);
            $stmt->bindValue(':rol_coordinador', $rolCoordinador, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'total_pacientes'     => $this->formatKpiSuccess('pacientes_total', 'Pacientes', (int) ($result['total_pacientes'] ?? 0)),
                'total_profesionales' => $this->formatKpiSuccess('profesionales_total', 'Profesionales', (int) ($result['total_profesionales'] ?? 0)),
                'total_coordinadores' => $this->formatKpiSuccess('coordinadores_total', 'Coordinadores', (int) ($result['total_coordinadores'] ?? 0)),
            ];
        } catch (Exception $e) {
            $errorMsg = 'No fue posible obtener la información.';
            return [
                'total_pacientes'     => $this->formatKpiError('pacientes_total', 'Pacientes', $errorMsg),
                'total_profesionales' => $this->formatKpiError('profesionales_total', 'Profesionales', $errorMsg),
                'total_coordinadores' => $this->formatKpiError('coordinadores_total', 'Coordinadores', $errorMsg),
            ];
        }
    }

    /**
     * TODO [EXTRACT_TO_REPOSITORY]: Este bloque se extraerá a DashboardRepository::countSolicitudes()
     *
     * @return array<string, array<string, mixed>>
     */
    private function getOperacionKpis(): array
    {
        try {
            $estadoPendiente = BusinessConstants::SOLICITUD_PENDIENTE;
            $estadoPagoPendiente = BusinessConstants::SOLICITUD_PAGO_PENDIENTE;
            $estadoEnCurso = BusinessConstants::SOLICITUD_EN_CURSO;
            $estadoCompletada = BusinessConstants::SOLICITUD_COMPLETADA;

            $sql = "SELECT 
                        COUNT(*) AS totales,
                        SUM(IF(estado_id IN (:est_pend, :est_pago_pend), 1, 0)) AS pendientes,
                        SUM(IF(estado_id = :est_curso, 1, 0)) AS en_curso,
                        SUM(IF(estado_id = :est_comp, 1, 0)) AS finalizadas
                    FROM solicitudes";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':est_pend', $estadoPendiente, PDO::PARAM_INT);
            $stmt->bindValue(':est_pago_pend', $estadoPagoPendiente, PDO::PARAM_INT);
            $stmt->bindValue(':est_curso', $estadoEnCurso, PDO::PARAM_INT);
            $stmt->bindValue(':est_comp', $estadoCompletada, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'totales'     => $this->formatKpiSuccess('solicitudes_totales', 'Solicitudes Totales', (int) ($result['totales'] ?? 0)),
                'pendientes'  => $this->formatKpiSuccess('solicitudes_pendientes', 'Solicitudes Pendientes', (int) ($result['pendientes'] ?? 0)),
                'en_curso'    => $this->formatKpiSuccess('solicitudes_en_curso', 'Solicitudes En Curso', (int) ($result['en_curso'] ?? 0)),
                'finalizadas' => $this->formatKpiSuccess('solicitudes_finalizadas', 'Solicitudes Finalizadas', (int) ($result['finalizadas'] ?? 0)),
            ];
        } catch (Exception $e) {
            $errorMsg = 'No fue posible obtener la información.';
            return [
                'totales'     => $this->formatKpiError('solicitudes_totales', 'Solicitudes Totales', $errorMsg),
                'pendientes'  => $this->formatKpiError('solicitudes_pendientes', 'Solicitudes Pendientes', $errorMsg),
                'en_curso'    => $this->formatKpiError('solicitudes_en_curso', 'Solicitudes En Curso', $errorMsg),
                'finalizadas' => $this->formatKpiError('solicitudes_finalizadas', 'Solicitudes Finalizadas', $errorMsg),
            ];
        }
    }

    /**
     * TODO [EXTRACT_TO_REPOSITORY]: Este bloque se extraerá a DashboardRepository::countPagos()
     *
     * @return array<string, array<string, mixed>>
     */
    private function getFinanzasKpis(): array
    {
        try {
            $pagoPendiente = BusinessConstants::PAGO_PENDIENTE;
            $pagoVerificado = BusinessConstants::PAGO_VERIFICADO;

            $sql = "SELECT 
                        SUM(IF(estado_id = :pago_pend, 1, 0)) AS pendientes,
                        SUM(IF(estado_id = :pago_verif, 1, 0)) AS verificados
                    FROM pagos";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':pago_pend', $pagoPendiente, PDO::PARAM_INT);
            $stmt->bindValue(':pago_verif', $pagoVerificado, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'pendientes'  => $this->formatKpiSuccess('pagos_pendientes', 'Pagos Pendientes', (int) ($result['pendientes'] ?? 0)),
                'verificados' => $this->formatKpiSuccess('pagos_verificados', 'Pagos Verificados', (int) ($result['verificados'] ?? 0)),
            ];
        } catch (Exception $e) {
            $errorMsg = 'No fue posible obtener la información.';
            return [
                'pendientes'  => $this->formatKpiError('pagos_pendientes', 'Pagos Pendientes', $errorMsg),
                'verificados' => $this->formatKpiError('pagos_verificados', 'Pagos Verificados', $errorMsg),
            ];
        }
    }

    /**
     * TODO [EXTRACT_TO_REPOSITORY]: Este bloque se extraerá a DashboardRepository::countActividadHoy()
     * Nota: Utiliza la fecha programada (`fecha_solicitud`) en zona horaria America/Bogota.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getActividadKpis(): array
    {
        try {
            $timezone = new DateTimeZone('America/Bogota');
            $hoy = (new DateTime('now', $timezone))->format('Y-m-d');

            $sql = "SELECT COUNT(*) AS total
                    FROM solicitudes 
                    WHERE fecha_solicitud = :hoy";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':hoy', $hoy, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'servicios_hoy' => $this->formatKpiSuccess('servicios_programados_hoy', 'Servicios Programados Hoy', (int) ($result['total'] ?? 0)),
            ];
        } catch (Exception $e) {
            return [
                'servicios_hoy' => $this->formatKpiError('servicios_programados_hoy', 'Servicios Programados Hoy', 'No fue posible obtener la información.'),
            ];
        }
    }

    /**
     * Estructura los accesos rápidos para el frontend.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getQuickAccessLinks(): array
    {
        return [
            [
                'titulo'      => 'Pacientes',
                'descripcion' => 'Gestión de pacientes del sistema',
                'icono'       => '👥',
                'color'       => '#0F4C81',
                'ruta'        => '?route=admin/pacientes',
                'disponible'  => true,
                'coming_soon' => false,
                'order'       => 1,
            ],
            [
                'titulo'      => 'Profesionales',
                'descripcion' => 'Gestión del personal médico',
                'icono'       => '⚕️',
                'color'       => '#2E86AB',
                'ruta'        => '?route=admin/profesionales',
                'disponible'  => true,
                'coming_soon' => false,
                'order'       => 2,
            ],
            [
                'titulo'      => 'Coordinadores',
                'descripcion' => 'Gestión de coordinadores operativos',
                'icono'       => '👔',
                'color'       => '#1B4332',
                'ruta'        => '?route=admin/coordinadores',
                'disponible'  => true,
                'coming_soon' => false,
                'order'       => 3,
            ],
            [
                'titulo'      => 'Solicitudes',
                'descripcion' => 'Monitoreo de citas y servicios',
                'icono'       => '📋',
                'color'       => '#E94F37',
                'ruta'        => '?route=admin/solicitudes',
                'disponible'  => true,
                'coming_soon' => false,
                'order'       => 4,
            ],
            [
                'titulo'      => 'Finanzas',
                'descripcion' => 'Aprobación y control de pagos',
                'icono'       => '💰',
                'color'       => '#4CAF50',
                'ruta'        => '?route=admin/finanzas',
                'disponible'  => true,
                'coming_soon' => false,
                'order'       => 5,
            ],
            [
                'titulo'      => 'Calidad',
                'descripcion' => 'Encuestas y calificaciones',
                'icono'       => '⭐',
                'color'       => '#F4D35E',
                'ruta'        => '?route=admin/calidad',
                'disponible'  => false,
                'coming_soon' => true,
                'order'       => 6,
            ],
            [
                'titulo'      => 'Configuración',
                'descripcion' => 'Parámetros generales del sistema',
                'icono'       => '⚙️',
                'color'       => '#64748B',
                'ruta'        => '?route=admin/configuracion',
                'disponible'  => false,
                'coming_soon' => true,
                'order'       => 7,
            ],
            [
                'titulo'      => 'Observabilidad',
                'descripcion' => 'Logs y auditoría técnica',
                'icono'       => '📊',
                'color'       => '#8B5CF6',
                'ruta'        => '?route=admin/auditoria',
                'disponible'  => false,
                'coming_soon' => true,
                'order'       => 8,
            ],
        ];
    }
}
