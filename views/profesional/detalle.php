<?php
/**
 * VitaHome MVP 1.0 — Vista: Detalle de Cita (Profesional)
 * ============================================================
 * Archivo:     views/profesional/detalle.php
 * Descripción: Muestra exclusivamente la información clínica y
 *              operativa de una cita, preparando la interfaz
 *              para los flujos de aceptación y atención.
 *
 * Variables recibidas del Controller:
 *   $cita  → Array con toda la info de la solicitud
 *   $title → Título de la vista
 *
 * @package Views\Profesional
 * @version 1.0.0
 */

$cita = $cita ?? [];

if (empty($cita)) {
    echo '<div class="alert alert--error">No se encontró la información de la cita.</div>';
    return;
}

$esPreferente = !empty($cita['es_preferente']);
$esPrimeraAten = !empty($cita['es_primera_atencion']);
$esReasignado = !empty($cita['es_reasignado']);
$esDomicilio = (strpos(strtolower($cita['modalidad'] ?? ''), 'domicilio') !== false || ($cita['modalidad_id'] ?? 0) == 1);
$estadoStr = strtolower(trim($cita['estado'] ?? ''));

// Botones según estado (nombres reales de tabla_estados):
// 'Pendiente' (1)             -> el profesional debe Aceptar / Rechazar
// 'Aceptada'  (2)             -> Iniciar Atención (+ despacho si es domicilio)
// 'En Camino' (22)            -> Llegué / Iniciar Atención
// 'Profesional en Sitio' (23) -> Iniciar Atención
$mostrarAceptar  = in_array($estadoStr, ['pendiente', 'asignado', 'pendiente de confirmacion']);
$mostrarIniciar  = in_array($estadoStr, ['aceptada', 'aceptado', 'confirmado', 'programado', 'en camino', 'profesional en sitio']);
$mostrarEnCamino = $esDomicilio && in_array($estadoStr, ['aceptada', 'aceptado']);
$mostrarLlegada  = $esDomicilio && in_array($estadoStr, ['aceptada', 'aceptado', 'en camino']);
?>

<!-- Breadcrumb -->
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb__item"><a href="<?= \Core\View::url('profesional/agenda') ?>" class="breadcrumb__link">Mi Agenda</a></li>
            <li class="breadcrumb__item breadcrumb__item--active" aria-current="page">Detalle #<?= \Core\View::e($cita['codigo'] ?? 'N/A') ?></li>
        </ol>
    </nav>
</div>

<!-- ==========================================
     CABECERA Y ESTADO PRINCIPAL
     ========================================== -->
<div class="panel mb-6">
    <div class="panel__body d-flex flex-col md-flex-row justify-between items-start md-items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-primary mb-1">
                Servicio #<?= \Core\View::e($cita['codigo'] ?? 'N/A') ?>
            </h1>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge" style="background-color: var(--gray-100); color: var(--text-primary);">
                    <?= \Core\View::e($cita['estado'] ?? 'Desconocido') ?>
                </span>
                <?php if ($esPreferente): ?>
                    <span class="badge" style="background-color: var(--color-warning-light); color: var(--color-warning);">🌟 Paciente Preferente</span>
                <?php endif; ?>
                <?php if ($esPrimeraAten): ?>
                    <span class="badge" style="background-color: var(--color-success-light); color: var(--color-success);">🟢 1ra Atención</span>
                <?php endif; ?>
                <?php if ($esReasignado): ?>
                    <span class="badge" style="background-color: var(--gray-200); color: var(--text-secondary);">🔄 Reasignado</span>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Acciones Principales (Bloque Operativo Vertical Slice Futuro) -->
        <div class="d-flex flex-wrap gap-3 w-full md-w-auto">
            <?php if ($mostrarAceptar): ?>
                <form action="<?= \Core\View::url('profesional/cita/rechazar') ?>" method="POST" class="d-inline" onsubmit="return confirm('¿Estás seguro de rechazar este servicio?');">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="id" value="<?= \Core\View::e($cita['id'] ?? '') ?>">
                    <input type="hidden" name="motivo" value="Rechazo por disponibilidad del profesional">
                    <button type="submit" class="btn btn--outline-error flex-1 md-flex-none" aria-label="Rechazar servicio #<?= \Core\View::e($cita['codigo'] ?? 'N/A') ?>">
                        Rechazar
                    </button>
                </form>
                <form action="<?= \Core\View::url('profesional/cita/aceptar') ?>" method="POST" class="d-inline" onsubmit="return confirm('¿Estás seguro de aceptar este servicio?');">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="id" value="<?= \Core\View::e($cita['id'] ?? '') ?>">
                    <button type="submit" class="btn btn--primary flex-1 md-flex-none" aria-label="Aceptar servicio #<?= \Core\View::e($cita['codigo'] ?? 'N/A') ?>">
                        Aceptar Servicio
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($mostrarEnCamino): ?>
                <form action="<?= \Core\View::url('profesional/cita/despacho') ?>" method="POST" class="d-inline" onsubmit="return confirm('¿Registrar que vas en camino? El paciente será notificado.');">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="id" value="<?= \Core\View::e($cita['id'] ?? '') ?>">
                    <input type="hidden" name="hito" value="en_camino">
                    <button type="submit" class="btn btn--outline-primary flex-1 md-flex-none">
                        🚗 Voy en camino
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($mostrarLlegada): ?>
                <form action="<?= \Core\View::url('profesional/cita/despacho') ?>" method="POST" class="d-inline" onsubmit="return confirm('¿Registrar tu llegada al sitio? El paciente será notificado.');">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="id" value="<?= \Core\View::e($cita['id'] ?? '') ?>">
                    <input type="hidden" name="hito" value="llegada">
                    <button type="submit" class="btn btn--outline-primary flex-1 md-flex-none">
                        📍 Llegué
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($mostrarIniciar): ?>
                <form action="<?= \Core\View::url('profesional/cita/iniciar') ?>" method="POST" class="d-inline flex-1 md-flex-none" style="min-width: 200px;" onsubmit="return confirm('¿Estás seguro de INICIAR la atención? El tiempo comenzará a correr y se creará el contexto clínico.');">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="id" value="<?= \Core\View::e($cita['id'] ?? '') ?>">
                    <button type="submit" class="btn btn--success btn--block w-full" aria-label="Iniciar atención para servicio #<?= \Core\View::e($cita['codigo'] ?? 'N/A') ?>">
                        ▶️ Iniciar Atención
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ==========================================
     DATOS CLÍNICOS Y OPERATIVOS (Grid Layout)
     ========================================== -->
<div class="d-grid md-gap-6 gap-4" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
    
    <!-- Panel Izquierdo: Info del Paciente y Operativa -->
    <div class="d-flex flex-col gap-4 md-gap-6">
        
        <!-- Identificación -->
        <div class="panel">
            <div class="panel__header">
                <h2 class="text-lg font-semibold text-primary">Información del Paciente</h2>
            </div>
            <div class="panel__body">
                <div class="d-flex items-center gap-4">
                    <div class="avatar avatar--lg bg-primary text-white">
                        <?= \Core\View::e(mb_strtoupper(mb_substr($cita['paciente_nombre'] ?? 'P', 0, 1))) ?>
                    </div>
                    <div>
                        <h3 class="font-bold text-xl m-0"><?= \Core\View::e($cita['paciente_nombre'] ?? 'No registrado') ?></h3>
                        <p class="text-sm text-secondary mt-1">
                            Documento: <?= \Core\View::e($cita['paciente_documento'] ?? 'No disponible') ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Coordenadas Operativas -->
        <div class="panel">
            <div class="panel__header">
                <h2 class="text-lg font-semibold text-primary">Coordenadas del Servicio</h2>
            </div>
            <div class="panel__body d-flex flex-col gap-3">
                <div class="d-flex justify-between items-center">
                    <span class="text-secondary font-medium">Especialidad:</span>
                    <span class="font-medium text-right"><?= \Core\View::e($cita['especialidad'] ?? 'N/A') ?></span>
                </div>
                <div class="d-flex justify-between items-center">
                    <span class="text-secondary font-medium">Modalidad:</span>
                    <span class="font-medium text-right"><?= \Core\View::e($cita['modalidad'] ?? 'N/A') ?></span>
                </div>
                
                <div class="divider-h my-1" style="height:1px; background-color:var(--border-color);"></div>
                
                <div class="d-flex justify-between items-center">
                    <span class="text-secondary font-medium">Fecha Programada:</span>
                    <span class="font-medium text-right"><?= \Core\View::e($cita['fecha'] ?? $cita['fecha_solicitud'] ?? 'N/A') ?></span>
                </div>
                <div class="d-flex justify-between items-center">
                    <span class="text-secondary font-medium">Hora de Inicio:</span>
                    <span class="font-medium text-right"><?= \Core\View::e(substr($cita['hora_inicio'] ?? 'N/A', 0, 5)) ?></span>
                </div>
                <div class="d-flex justify-between items-center">
                    <span class="text-secondary font-medium">Duración Estimada:</span>
                    <span class="font-medium text-right">⏱️ <?= \Core\View::e($cita['duracion_estimada'] ?? '60 min') ?></span>
                </div>
                
                <?php if ($esDomicilio && !empty($cita['direccion'])): ?>
                    <div class="divider-h my-1" style="height:1px; background-color:var(--border-color);"></div>
                    <div>
                        <span class="text-secondary font-medium d-block mb-1">Dirección de Atención:</span>
                        <p class="text-sm bg-gray-50 p-3 rounded-md m-0">
                            📍 <?= \Core\View::e($cita['direccion']) ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Panel Derecho: Contexto Clínico -->
    <div class="d-flex flex-col gap-4 md-gap-6">
        
        <div class="panel h-full">
            <div class="panel__header">
                <h2 class="text-lg font-semibold text-primary">Contexto Clínico Previsto</h2>
            </div>
            <div class="panel__body d-flex flex-col gap-4">
                
                <!-- Motivo Consulta -->
                <div>
                    <h3 class="text-sm font-bold text-secondary uppercase tracking-wide mb-2">Motivo de Consulta Declarado</h3>
                    <?php if (!empty($cita['motivo_consulta'])): ?>
                        <p class="text-md text-primary bg-gray-50 p-4 rounded-lg m-0" style="line-height: 1.5; border-left: 4px solid var(--color-primary);">
                            <?= \Core\View::e($cita['motivo_consulta']) ?>
                        </p>
                    <?php else: ?>
                        <p class="text-sm text-muted italic">El paciente no especificó un motivo de consulta al momento de agendar.</p>
                    <?php endif; ?>
                </div>

                <!-- Notas y Observaciones -->
                <div>
                    <h3 class="text-sm font-bold text-secondary uppercase tracking-wide mb-2">Observaciones y Notas Operativas</h3>
                    <?php if (!empty($cita['notas_paciente'])): ?>
                        <div class="alert alert--warning mb-0">
                            <p class="text-sm m-0"><strong>Nota del Paciente:</strong> <?= \Core\View::e($cita['notas_paciente']) ?></p>
                        </div>
                    <?php else: ?>
                        <p class="text-sm text-muted italic">Sin observaciones adicionales.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Info Vacía de Historia Clínica para preparar la UI de la Épica -->
                <div class="mt-auto pt-4">
                    <div class="empty-state py-4 border rounded-lg border-dashed" style="border-color: var(--border-color);">
                        <div class="empty-state__icon text-2xl">📋</div>
                        <h4 class="text-sm font-semibold mt-2">Historia Clínica No Iniciada</h4>
                        <p class="text-xs text-muted mt-1 px-4 text-center">La sección de evolución, signos vitales y adjuntos se habilitará una vez iniciada la atención.</p>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>
