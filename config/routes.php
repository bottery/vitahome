<?php

declare(strict_types=1);

/**
 * VitaHome MVP 1.0 — Mapa de Rutas
 *
 * Cada entrada define una ruta válida del sistema.
 *
 * Formatos de clave soportados:
 *
 *   'ruta'          → Ruta genérica. El método HTTP se valida con [2].
 *   'method:ruta'   → Ruta específica por método. Tiene prioridad sobre genérica.
 *                      Permite GET y POST en la misma URL con distintos handlers.
 *
 * Formato de valor:
 *   [Controller, Acción, Método HTTP, [Middleware]]
 *
 * Middleware disponibles:
 *   'auth'         → AuthMiddleware        (sesión activa requerida)
 *   'guest'        → GuestMiddleware       (solo visitantes no autenticados)
 *   'csrf'         → CsrfMiddleware        (token CSRF válido en POST)
 *   'admin'        → AdminMiddleware       (rol_id = 4)
 *   'coordinador'  → CoordinadorMiddleware (rol_id = 3)
 *   'profesional'  → ProfesionalMiddleware (rol_id = 2)
 *   'paciente'     → PacienteMiddleware    (rol_id = 1)
 *
 * Las rutas de negocio se agregarán conforme se construya cada módulo.
 *
 * @package Config
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */

return [

    // ================================================================
    // RUTA DE PRUEBA — Verificar que el Core MVC funciona
    // ================================================================

    'test/hello' => ['TestController', 'hello', 'GET', []],

    // ================================================================
    // AUTENTICACIÓN
    // ================================================================

    // Login
    'get:auth/login'   => ['AuthController', 'showLogin',    'GET',  ['guest']],
    'post:auth/login'  => ['AuthController', 'login',        'POST', ['guest']],

    // Registro
    'get:auth/registro'  => ['AuthController', 'showRegister', 'GET',  ['guest']],
    'post:auth/registro' => ['AuthController', 'register',     'POST', ['guest']],

    // Recuperación de contraseña
    'get:auth/recuperar'    => ['AuthController', 'showRecuperar',   'GET',  ['guest']],
    'post:auth/recuperar'   => ['AuthController', 'postRecuperar',   'POST', ['guest']],
    'get:auth/restablecer'  => ['AuthController', 'showRestablecer', 'GET',  ['guest']],
    'post:auth/restablecer' => ['AuthController', 'postRestablecer', 'POST', ['guest']],
    // Verificación de email real (I-3)
    'get:auth/verificar'               => ['AuthController', 'verificar', 'GET', ['guest']],
    'get:auth/reenviar-verificacion'   => ['AuthController', 'showReenviarVerificacion', 'GET', ['guest']],
    'post:auth/reenviar-verificacion'  => ['AuthController', 'postReenviarVerificacion', 'POST', ['guest']],

    // Logout
    'post:auth/logout' => ['AuthController', 'logout', 'POST', ['auth']],

    // ================================================================
    // NOTIFICACIONES IN-APP (Notification Platform)
    // ================================================================

    'get:notificaciones/ir'      => ['NotificacionesController', 'ir', 'GET', ['auth']],
    'post:notificaciones/leidas' => ['NotificacionesController', 'marcarTodas', 'POST', ['auth', 'csrf']],

    // Preferencias de notificación por categoría/canal (N-2)
    'get:notificaciones/preferencias'          => ['NotificacionesController', 'preferencias', 'GET', ['auth', 'can:notifications.configure_own']],
    'post:notificaciones/preferencias/guardar' => ['NotificacionesController', 'guardarPreferencias', 'POST', ['auth', 'can:notifications.configure_own', 'csrf']],

    // Nómina consolidada + notas de ajuste + certificado (F-3)
    'get:contabilidad/lotes'           => ['ContabilidadController', 'lotes', 'GET', ['auth', 'can:settlements.view']],
    'post:contabilidad/lotes/crear'    => ['ContabilidadController', 'postCrearLote', 'POST', ['auth', 'can:settlements.batch_create', 'csrf']],
    'post:contabilidad/lotes/aprobar'  => ['ContabilidadController', 'postAprobarLote', 'POST', ['auth', 'can:settlements.batch_approve', 'csrf']],
    'post:contabilidad/lotes/dispersar' => ['ContabilidadController', 'postDispersarLote', 'POST', ['auth', 'can:settlements.batch_approve', 'csrf']],
    'get:contabilidad/notas'           => ['ContabilidadController', 'notas', 'GET', ['auth', 'can:settlements.view']],
    'post:contabilidad/notas/crear'    => ['ContabilidadController', 'postCrearNota', 'POST', ['auth', 'can:adjustment_notes.create', 'csrf']],
    'post:contabilidad/notas/decidir'  => ['ContabilidadController', 'postDecidirNota', 'POST', ['auth', 'can:adjustment_notes.approve', 'csrf']],
    'get:profesional/certificado-ingresos' => ['ContabilidadController', 'certificadoIngresos', 'GET', ['auth', 'can:income_certificates.download_own']],

    // Conciliación bancaria + cierres contables (F-4)
    'get:contabilidad/conciliacion'          => ['ContabilidadController', 'conciliacion', 'GET', ['auth', 'can:reconciliation.manage']],
    'post:contabilidad/conciliacion/cargar'  => ['ContabilidadController', 'postCargarExtracto', 'POST', ['auth', 'can:reconciliation.manage', 'csrf']],
    'post:contabilidad/conciliacion/resolver' => ['ContabilidadController', 'postResolverPartida', 'POST', ['auth', 'can:reconciliation.manage', 'csrf']],
    'get:contabilidad/cierres'               => ['ContabilidadController', 'cierres', 'GET', ['auth', 'can:closings.manage']],
    'post:contabilidad/cierres/cerrar'       => ['ContabilidadController', 'postCerrarPeriodo', 'POST', ['auth', 'can:closings.manage', 'csrf']],
    'post:contabilidad/cierres/reabrir'      => ['ContabilidadController', 'postReabrirPeriodo', 'POST', ['auth', 'can:closings.reopen', 'csrf']],

    // Compliance CO-1: visores de auditoría (09 §4)
    'get:auditoria'                  => ['ComplianceController', 'auditoria', 'GET', ['auth', 'can:audit.view']],
    'get:auditoria/accesos'          => ['ComplianceController', 'accesosClinicos', 'GET', ['auth', 'can:clinical_access_log.view']],
    'get:auditoria/consentimientos'  => ['ComplianceController', 'consentimientos', 'GET', ['auth', 'can:compliance.view_consents']],
    'get:paciente/mi-historia/accesos' => ['ComplianceController', 'misAccesos', 'GET', ['auth', 'paciente']],

    // Telemedicina TM-1: sala gestionada tras feature flag (07 §4)
    'get:telemedicina/sesion'              => ['TelemedicinaController', 'sesion', 'GET', ['auth']],
    'post:telemedicina/entrar'             => ['TelemedicinaController', 'entrar', 'POST', ['auth', 'csrf']],
    'post:telemedicina/salir'              => ['TelemedicinaController', 'salir', 'POST', ['auth', 'csrf']],
    'post:telemedicina/finalizar'          => ['TelemedicinaController', 'finalizar', 'POST', ['auth', 'can:telemedicine.host', 'csrf']],
    'get:coordinador/telemedicina'         => ['TelemedicinaController', 'tablero', 'GET', ['auth', 'can:telemedicine.monitor']],
    'post:coordinador/telemedicina/crear'  => ['TelemedicinaController', 'crearSala', 'POST', ['auth', 'can:telemedicine.monitor', 'csrf']],
    'post:coordinador/telemedicina/fallida' => ['TelemedicinaController', 'marcarFallida', 'POST', ['auth', 'can:telemedicine.resolve_incidents', 'csrf']],

    // Laboratorio LB-1: ciclo manual tras feature flag (07 §3)
    'get:coordinador/laboratorio'             => ['LaboratorioController', 'tablero', 'GET', ['auth', 'can:lab.track']],
    'post:coordinador/laboratorio/abrir'      => ['LaboratorioController', 'abrir', 'POST', ['auth', 'can:lab.schedule_sample', 'csrf']],
    'post:coordinador/laboratorio/muestra'    => ['LaboratorioController', 'muestra', 'POST', ['auth', 'can:lab.track', 'csrf']],
    'post:coordinador/laboratorio/procesando' => ['LaboratorioController', 'procesando', 'POST', ['auth', 'can:lab.track', 'csrf']],
    'post:coordinador/laboratorio/resultado'  => ['LaboratorioController', 'resultado', 'POST', ['auth', 'can:lab.upload_result', 'csrf']],
    'post:coordinador/laboratorio/cancelar'   => ['LaboratorioController', 'cancelar', 'POST', ['auth', 'can:lab.resolve_incidents', 'csrf']],
    'post:profesional/laboratorio/revisar'    => ['LaboratorioController', 'revisar', 'POST', ['auth', 'can:lab.view_results', 'csrf']],

    // Farmacia PH-1: pedido y entrega tras feature flag (07 §2)
    'post:paciente/farmacia/pedir'        => ['FarmaciaController', 'pedir', 'POST', ['auth', 'can:pharmacy.order_own', 'csrf']],
    'post:paciente/farmacia/confirmar'    => ['FarmaciaController', 'confirmar', 'POST', ['auth', 'can:pharmacy.confirm_delivery_own', 'csrf']],
    'post:paciente/farmacia/cancelar'     => ['FarmaciaController', 'cancelarPropio', 'POST', ['auth', 'can:pharmacy.order_own', 'csrf']],
    'get:coordinador/farmacia'            => ['FarmaciaController', 'tablero', 'GET', ['auth', 'can:pharmacy.manage_orders']],
    'post:coordinador/farmacia/validar'   => ['FarmaciaController', 'validar', 'POST', ['auth', 'can:pharmacy.manage_orders', 'csrf']],
    'post:coordinador/farmacia/rechazar'  => ['FarmaciaController', 'rechazar', 'POST', ['auth', 'can:pharmacy.resolve_incidents', 'csrf']],
    'post:coordinador/farmacia/preparar'  => ['FarmaciaController', 'preparar', 'POST', ['auth', 'can:pharmacy.manage_orders', 'csrf']],
    'post:coordinador/farmacia/despachar' => ['FarmaciaController', 'despachar', 'POST', ['auth', 'can:pharmacy.manage_orders', 'csrf']],
    'post:coordinador/farmacia/entregar'  => ['FarmaciaController', 'entregar', 'POST', ['auth', 'can:pharmacy.manage_orders', 'csrf']],
    'post:coordinador/farmacia/cancelar'  => ['FarmaciaController', 'cancelar', 'POST', ['auth', 'can:pharmacy.resolve_incidents', 'csrf']],

    // Compliance CO-3: registro de riesgos + políticas versionadas (09 §4)
    'get:auditoria/riesgos'              => ['ComplianceController', 'riesgos', 'GET', ['auth', 'can:compliance.view_risks']],
    'post:auditoria/riesgos/crear'       => ['ComplianceController', 'postRiesgo', 'POST', ['auth', 'can:compliance.manage_risks', 'csrf']],
    'post:auditoria/riesgos/estado'      => ['ComplianceController', 'postRiesgoEstado', 'POST', ['auth', 'can:compliance.manage_risks', 'csrf']],
    'post:auditoria/riesgos/reevaluar'   => ['ComplianceController', 'postRiesgoReevaluar', 'POST', ['auth', 'can:compliance.manage_risks', 'csrf']],
    'get:auditoria/politicas'            => ['ComplianceController', 'politicas', 'GET', ['auth', 'can:compliance.view_policies']],
    'post:auditoria/politicas/crear'     => ['ComplianceController', 'postPolitica', 'POST', ['auth', 'can:compliance.manage_policies', 'csrf']],
    'post:auditoria/politicas/aprobar'   => ['ComplianceController', 'postPoliticaAprobar', 'POST', ['auth', 'can:compliance.manage_policies', 'csrf']],
    'post:auditoria/politicas/descartar' => ['ComplianceController', 'postPoliticaDescartar', 'POST', ['auth', 'can:compliance.manage_policies', 'csrf']],
    'post:auditoria/consentimientos-version' => ['ComplianceController', 'postConsentimientoVersion', 'POST', ['auth', 'can:consents.manage_versions', 'csrf']],

    // P-4: familiares autorizados + fusión de duplicados (02 §3/§7)
    'post:paciente/familiares/autorizar' => ['PerfilController', 'postFamiliarAutorizar', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/familiares/revocar'   => ['PerfilController', 'postFamiliarRevocar', 'POST', ['auth', 'paciente', 'csrf']],
    'get:coordinador/fusion'             => ['CoordinadorController', 'fusion', 'GET', ['auth', 'can:patients.merge']],
    'post:coordinador/fusion/ejecutar'   => ['CoordinadorController', 'postFusion', 'POST', ['auth', 'can:patients.merge', 'csrf']],

    // P-3: consentimientos generales versionados + estado del paciente (02 §3/§6)
    'get:consentimientos/pendientes' => ['ConsentimientoGeneralController', 'pendientes', 'GET', ['auth']],
    'post:consentimientos/aceptar'   => ['ConsentimientoGeneralController', 'aceptar', 'POST', ['auth', 'csrf']],
    'post:admin/pacientes/estado'    => ['AdminUsuariosController', 'postEstadoPaciente', 'POST', ['auth', 'can:patients.suspend', 'csrf']],

    // Compliance CO-2: motor de retención + verificador de integridad (09 §4)
    'get:auditoria/retencion'           => ['ComplianceController', 'retencion', 'GET', ['auth', 'can:compliance.view_retention']],
    'post:auditoria/retencion/guardar'  => ['ComplianceController', 'postRetencion', 'POST', ['auth', 'can:compliance.manage_retention', 'csrf']],
    'get:auditoria/integridad'          => ['ComplianceController', 'integridad', 'GET', ['auth', 'can:compliance.view_integrity']],
    'post:auditoria/verificar'          => ['ComplianceController', 'postVerificar', 'POST', ['auth', 'can:compliance.run_checks', 'csrf']],

    // Identidad I-2: accesos y seguridad (01 §9)
    'get:auditoria/seguridad'           => ['ComplianceController', 'seguridad', 'GET', ['auth', 'can:access_log.view']],

    // A-1: panel analítico desde agregados (09 §2)
    'get:analitica'            => ['AnaliticaController', 'index', 'GET', ['auth', 'can:analytics.view_operational']],
    'post:analitica/refrescar' => ['AnaliticaController', 'refrescar', 'POST', ['auth', 'can:analytics.refresh', 'csrf']],

    // OP-1: centro de incidentes (09 §3)
    'get:coordinador/incidentes'        => ['IncidentesController', 'index', 'GET', ['auth', 'can:incidents.manage']],
    'post:coordinador/incidentes/crear' => ['IncidentesController', 'crear', 'POST', ['auth', 'can:incidents.create', 'csrf']],
    'post:coordinador/incidentes/accion' => ['IncidentesController', 'accion', 'POST', ['auth', 'can:incidents.manage', 'csrf']],

    // Identidad I-2: Mi Cuenta — sesiones y contraseña (01 §5)
    'get:cuenta/sesiones'               => ['CuentaController', 'sesiones', 'GET', ['auth', 'can:sessions.view_own']],
    'post:cuenta/sesiones/revocar'      => ['CuentaController', 'revocarSesion', 'POST', ['auth', 'can:sessions.revoke_own', 'csrf']],
    'post:cuenta/sesiones/cerrar-otras' => ['CuentaController', 'cerrarOtras', 'POST', ['auth', 'can:sessions.revoke_own', 'csrf']],
    'get:cuenta/password'               => ['CuentaController', 'showPassword', 'GET', ['auth']],
    'post:cuenta/password'              => ['CuentaController', 'postPassword', 'POST', ['auth', 'csrf']],
    'post:cuenta/foto'                  => ['CuentaController', 'postFoto', 'POST', ['auth', 'csrf']],

    // Envíos manuales y campañas segmentadas (N-3)
    'get:comunicaciones'                => ['NotificacionesController', 'comunicaciones', 'GET', ['auth', 'can:notifications.send_manual']],
    'post:comunicaciones/enviar'        => ['NotificacionesController', 'enviarComunicacion', 'POST', ['auth', 'can:notifications.send_manual', 'csrf']],
    'get:comunicaciones/previsualizar'  => ['NotificacionesController', 'previsualizarSegmento', 'GET', ['auth', 'can:notifications.send_manual']],

    // ================================================================
    // SOLICITUDES (PACIENTE)
    // ================================================================

    'get:paciente/dashboard'          => ['PatientDashboardController', 'index', 'GET', ['auth', 'paciente']],
    'get:api/paciente/dashboard/status'=> ['PatientDashboardController', 'statusSync', 'GET', ['auth', 'paciente']],
    
    'get:pagos/checkout'                => ['CheckoutController', 'checkout', 'GET', ['auth', 'paciente']],
    'post:pagos/checkout'               => ['CheckoutController', 'processPayment', 'POST', ['auth', 'paciente', 'csrf']],
    'get:pagos/comprobante'             => ['CheckoutController', 'comprobante', 'GET', ['auth']],
    'get:pagos/recibo'                  => ['CheckoutController', 'recibo', 'GET', ['auth']],
    'get:paciente/solicitudes'          => ['SolicitudController', 'index', 'GET', ['auth', 'paciente']],
    'get:paciente/solicitudes/detalle'  => ['SolicitudController', 'show', 'GET', ['auth', 'paciente']],
    'get:paciente/solicitar'          => ['SolicitudController', 'showCreateForm', 'GET', ['auth', 'paciente']],
    'get:api/paciente/slots'          => ['SolicitudController', 'apiSlots', 'GET', ['auth', 'paciente']],
    'post:paciente/solicitudes/cancelar'    => ['SolicitudController', 'cancelar', 'POST', ['auth', 'paciente', 'csrf']],
    'get:paciente/solicitudes/reprogramar'  => ['SolicitudController', 'showReprogramar', 'GET', ['auth', 'paciente']],
    'post:paciente/solicitudes/reprogramar' => ['SolicitudController', 'reprogramar', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/solicitudes/crear' => ['SolicitudController', 'create', 'POST', ['auth', 'paciente', 'csrf']],

    // ================================================================
    // PERFIL DE PACIENTE Y DEPENDIENTES (ÉPICA 08)
    // ================================================================

    'get:paciente/perfil'                  => ['PerfilController', 'index', 'GET', ['auth', 'paciente']],
    'post:paciente/perfil/actualizar'      => ['PerfilController', 'postActualizar', 'POST', ['auth', 'paciente', 'csrf']],
    'get:paciente/perfil/exportar'         => ['PerfilController', 'exportar', 'GET', ['auth', 'can:patients.export_own']],

    // Aseguramiento declarativo P-2 (02 §4): declarar no implica cobertura
    'post:paciente/perfil/aseguramiento'         => ['PerfilController', 'postAseguramientoDeclarar', 'POST', ['auth', 'can:insurances.manage_own', 'csrf']],
    'post:paciente/perfil/aseguramiento/retirar' => ['PerfilController', 'postAseguramientoRetirar', 'POST', ['auth', 'can:insurances.manage_own', 'csrf']],
    'post:coordinador/aseguramiento/verificar'   => ['CoordinadorController', 'postVerificarAseguramiento', 'POST', ['auth', 'can:insurances.verify', 'csrf']],
    'post:paciente/beneficiarios/crear'    => ['PerfilController', 'postBeneficiarioCrear', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/beneficiarios/toggle'   => ['PerfilController', 'postBeneficiarioToggle', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/direcciones/crear'      => ['PerfilController', 'postDireccionCrear', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/direcciones/toggle'     => ['PerfilController', 'postDireccionToggle', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/direcciones/principal'  => ['PerfilController', 'postDireccionPrincipal', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/contactos/crear'        => ['PerfilController', 'postContactoCrear', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/contactos/eliminar'     => ['PerfilController', 'postContactoEliminar', 'POST', ['auth', 'paciente', 'csrf']],
    'post:paciente/contactos/principal'    => ['PerfilController', 'postContactoPrincipal', 'POST', ['auth', 'paciente', 'csrf']],

    // ================================================================
    // COORDINADOR
    // ================================================================

    'get:coordinador/dashboard'      => ['CoordinadorController', 'dashboard', 'GET', ['auth', 'coordinador']],
    'get:coordinador/bandeja'        => ['CoordinadorController', 'bandeja', 'GET', ['auth', 'coordinador']],
    'get:coordinador/alertas'        => ['CoordinadorController', 'alertas', 'GET', ['auth', 'coordinador']],
    'get:coordinador/asignar'        => ['CoordinadorController', 'showAsignar', 'GET', ['auth', 'coordinador']],
    'post:coordinador/pagos/validar' => ['CoordinadorController', 'validarPago', 'POST', ['auth', 'coordinador', 'csrf']],
    'post:coordinador/solicitudes/prioridad' => ['CoordinadorController', 'setPrioridad', 'POST', ['auth', 'coordinador', 'csrf']],
    'get:coordinador/documentos'           => ['CoordinadorController', 'documentos', 'GET', ['auth', 'coordinador']],
    'post:coordinador/documentos/decidir'  => ['CoordinadorController', 'decidirDocumento', 'POST', ['auth', 'coordinador', 'csrf']],
    'get:coordinador/novedades'            => ['CoordinadorController', 'novedades', 'GET', ['auth', 'coordinador']],
    'post:coordinador/novedades/resolver'  => ['CoordinadorController', 'resolverNovedad', 'POST', ['auth', 'coordinador', 'csrf']],
    'get:coordinador/novedades/evidencia'  => ['CoordinadorController', 'evidenciaNovedad', 'GET', ['auth', 'coordinador']],
    'post:coordinador/asignar'       => ['CoordinadorController', 'asignar', 'POST', ['auth', 'coordinador', 'csrf']],
    'post:coordinador/reasignar'     => ['CoordinadorController', 'reasignar', 'POST', ['auth', 'coordinador', 'csrf']],

    // Circuito de reembolsos F-2 (06 §3.3) — el coordinador SOLICITA
    'get:coordinador/reembolsos'            => ['CoordinadorController', 'reembolsos', 'GET', ['auth', 'can:refunds.view']],
    'post:coordinador/reembolsos/solicitar' => ['CoordinadorController', 'solicitarReembolso', 'POST', ['auth', 'can:refunds.request', 'csrf']],

    // ================================================================
    // PROFESIONAL
    // ================================================================

    'get:profesional/agenda'       => ['ProfesionalController', 'agenda', 'GET', ['auth', 'profesional']],
    'get:profesional/cita/detalle' => ['ProfesionalController', 'detalleCita', 'GET', ['auth', 'profesional']],
    'post:profesional/cita/aceptar'  => ['ProfesionalController', 'postAceptar', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/cita/rechazar' => ['ProfesionalController', 'postRechazar', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/cita/iniciar'  => ['ProfesionalController', 'postIniciar', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/cita/despacho' => ['ProfesionalController', 'postDespacho', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/cita/noshow'   => ['ProfesionalController', 'postNoShow', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/cita/finalizar'=> ['ProfesionalController', 'postFinalizar', 'POST', ['auth', 'profesional', 'csrf']],

    // Historia Clínica (Slice 5.3 / 5.4)
    'get:profesional/historia_clinica'            => ['ProfesionalController', 'historiaClinica', 'GET', ['auth', 'profesional']],
    'post:profesional/historia_clinica/guardar'   => ['ProfesionalController', 'postGuardarHistoriaClinica', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/historia_clinica/finalizar' => ['ProfesionalController', 'postFinalizarHistoriaClinica', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/historia_clinica/adenda'    => ['ProfesionalController', 'postAdenda', 'POST', ['auth', 'profesional', 'csrf']],

    // C-3: antecedentes longitudinales + prescripciones con fórmula PDF
    'post:profesional/antecedentes/crear'     => ['ProfesionalController', 'postAntecedente', 'POST', ['auth', 'can:antecedents.manage', 'csrf']],
    'post:profesional/antecedentes/estado'    => ['ProfesionalController', 'postAntecedenteEstado', 'POST', ['auth', 'can:antecedents.manage', 'csrf']],
    'post:profesional/antecedentes/revision'  => ['ProfesionalController', 'postRevisionAntecedentes', 'POST', ['auth', 'can:antecedents.manage', 'csrf']],
    'post:profesional/prescripciones/crear'   => ['ProfesionalController', 'postPrescripcion', 'POST', ['auth', 'can:prescriptions.create', 'csrf']],
    'post:profesional/prescripciones/anular'  => ['ProfesionalController', 'postPrescripcionAnular', 'POST', ['auth', 'can:prescriptions.create', 'csrf']],

    // Órdenes médicas + incapacidades (C-4)
    'post:profesional/ordenes/crear'        => ['ProfesionalController', 'postOrden', 'POST', ['auth', 'can:medical_orders.create', 'csrf']],
    'post:profesional/ordenes/estado'       => ['ProfesionalController', 'postOrdenEstado', 'POST', ['auth', 'can:medical_orders.update_status', 'csrf']],
    'post:profesional/incapacidades/crear'  => ['ProfesionalController', 'postIncapacidad', 'POST', ['auth', 'can:disabilities.issue', 'csrf']],
    'post:profesional/incapacidades/anular' => ['ProfesionalController', 'postIncapacidadAnular', 'POST', ['auth', 'can:disabilities.issue', 'csrf']],
    'get:clinica/incapacidad'               => ['ProfesionalController', 'incapacidad', 'GET', ['auth']],
    'get:clinica/orden/resultado'           => ['ProfesionalController', 'ordenResultado', 'GET', ['auth']],

    // Consentimientos clínicos (C-5)
    'post:profesional/consentimientos/solicitar' => ['ProfesionalController', 'postConsentimiento', 'POST', ['auth', 'can:clinical_consents.request', 'csrf']],
    'post:profesional/consentimientos/anular'    => ['ProfesionalController', 'postConsentimientoAnular', 'POST', ['auth', 'can:clinical_consents.request', 'csrf']],
    'get:paciente/consentimientos/ver'           => ['SolicitudController', 'verConsentimiento', 'GET', ['auth']],
    'post:paciente/consentimientos/firmar'       => ['SolicitudController', 'firmarConsentimiento', 'POST', ['auth', 'can:clinical_consents.sign_own', 'csrf']],
    'get:clinica/consentimiento'                 => ['ProfesionalController', 'consentimientoPdf', 'GET', ['auth']],
    'get:clinica/consentimiento/firma'           => ['ProfesionalController', 'consentimientoFirma', 'GET', ['auth']],
    'get:coordinador/ordenes'               => ['CoordinadorController', 'ordenes', 'GET', ['auth', 'can:medical_orders.update_status']],
    'post:coordinador/ordenes/estado'       => ['CoordinadorController', 'postOrdenEstado', 'POST', ['auth', 'can:medical_orders.update_status', 'csrf']],

    // Reprogramación de citas asignadas (O-4)
    'get:coordinador/reprogramaciones'          => ['CoordinadorController', 'reprogramaciones', 'GET', ['auth', 'can:appointments.reassign']],
    'post:coordinador/reprogramaciones/resolver' => ['CoordinadorController', 'postResolverReprogramacion', 'POST', ['auth', 'can:appointments.reassign', 'csrf']],
    'get:clinica/formula'                     => ['ProfesionalController', 'formula', 'GET', ['auth']],

    // Ciclo de documentos del profesional (PR-2)
    // Portal Mi Perfil del profesional (PR-1)
    'get:profesional/perfil'          => ['PerfilProfesionalController', 'index', 'GET', ['auth', 'can:professionals.view_own']],
    'post:profesional/perfil/datos'   => ['PerfilProfesionalController', 'postDatos', 'POST', ['auth', 'can:professionals.edit_own', 'csrf']],
    'post:profesional/perfil/idiomas' => ['PerfilProfesionalController', 'postIdiomas', 'POST', ['auth', 'can:professionals.edit_own', 'csrf']],
    'post:profesional/perfil/vehiculo'=> ['PerfilProfesionalController', 'postVehiculo', 'POST', ['auth', 'can:professionals.edit_own', 'csrf']],
    'post:profesional/perfil/foto'    => ['PerfilProfesionalController', 'postFoto', 'POST', ['auth', 'can:professionals.edit_own', 'csrf']],
    'get:perfil/foto'                 => ['PerfilProfesionalController', 'foto', 'GET', ['auth']],

    'get:profesional/documentos'          => ['ProfesionalController', 'documentos', 'GET', ['auth', 'profesional']],
    'post:profesional/documentos/subir'   => ['ProfesionalController', 'postDocumentoSubir', 'POST', ['auth', 'profesional', 'csrf']],
    'get:profesional/documentos/archivo'  => ['ProfesionalController', 'documentoArchivo', 'GET', ['auth']],

    'get:profesional/disponibilidad'           => ['AvailabilityController', 'disponibilidad', 'GET', ['auth', 'profesional']],
    'post:profesional/disponibilidad/guardar'  => ['AvailabilityController', 'guardarDisponibilidad', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/bloqueos/guardar'        => ['AvailabilityController', 'guardarBloqueo', 'POST', ['auth', 'profesional', 'csrf']],
    'post:profesional/bloqueos/eliminar'       => ['AvailabilityController', 'eliminarBloqueo', 'POST', ['auth', 'profesional', 'csrf']],

    // ================================================================
    // CALIDAD E ICV (EPIC 07)
    // ================================================================

    'get:paciente/calidad/preguntas'     => ['CalidadController', 'getPreguntas', 'GET', ['auth', 'paciente']],
    'get:paciente/calidad/pendientes'    => ['CalidadController', 'getPendientes', 'GET', ['auth', 'paciente']],
    'post:paciente/calidad/encuesta'     => ['CalidadController', 'postResponder', 'POST', ['auth', 'paciente', 'csrf']],
    
    // Vista Frontend Encuestas
    'get:paciente/encuestas'             => ['CalidadController', 'indexPaciente', 'GET', ['auth', 'paciente']],
    'post:paciente/encuestas/responder'  => ['CalidadController', 'postResponderForm', 'POST', ['auth', 'paciente', 'csrf']],

    'get:api/profesional/cie10'          => ['ProfesionalController', 'apiCie10', 'GET', ['auth', 'profesional']],
    'get:profesional/calidad/preguntas'  => ['CalidadController', 'getPreguntas', 'GET', ['auth', 'profesional']],
    'get:profesional/calidad/pendientes' => ['CalidadController', 'getPendientes', 'GET', ['auth', 'profesional']],
    'post:profesional/calidad/encuesta'  => ['CalidadController', 'postResponder', 'POST', ['auth', 'profesional', 'csrf']],

    // ================================================================
    // ADMIN (ÉPICA 06)
    // ================================================================

    'get:admin/dashboard'            => ['AdminController', 'dashboard', 'GET', ['auth', 'admin']],
    'get:admin/finanzas'             => ['AdminController', 'finanzas', 'GET', ['auth', 'admin']],
    'post:admin/finanzas/liquidacion/pagar' => ['AdminController', 'pagarLiquidacion', 'POST', ['auth', 'admin', 'csrf']],

    // Feature Flags + estado del cron (Dominio 10 §4.1-4.2) — permiso crítico
    'get:admin/flags'         => ['AdminController', 'flags', 'GET', ['auth', 'can:feature_flags.manage']],
    'post:admin/flags/toggle' => ['AdminController', 'flagsToggle', 'POST', ['auth', 'can:feature_flags.manage', 'csrf']],
    
    // Slice 6.2 - Gestión de Usuarios
    // Módulo PILOTO del RBAC (Fase I-1): rutas gobernadas por permiso, no por rol.
    // Efecto por diseño (01-identidad.md §6.3): el coordinador puede consultar
    // usuarios, activar/suspender y restablecer contraseñas; crear sigue siendo
    // exclusivo de admin/superadmin.
    'get:admin/usuarios'             => ['AdminUsuariosController', 'index', 'GET', ['auth', 'can:users.view']],
    'get:admin/usuarios/crear'       => ['AdminUsuariosController', 'showCrear', 'GET', ['auth', 'can:users.create']],
    'post:admin/usuarios/crear'      => ['AdminUsuariosController', 'crear', 'POST', ['auth', 'can:users.create', 'csrf']],
    'get:admin/usuarios/ver'         => ['AdminUsuariosController', 'ver', 'GET', ['auth', 'can:users.view']],
    'post:admin/usuarios/toggle'     => ['AdminUsuariosController', 'toggleStatus', 'POST', ['auth', 'can:users.suspend', 'csrf']],
    'post:admin/usuarios/reset'      => ['AdminUsuariosController', 'resetPassword', 'POST', ['auth', 'can:users.reset_password', 'csrf']],
    // I-2: máquina de estados de la cuenta + revocación de sesiones
    'post:admin/usuarios/estado-cuenta'    => ['AdminUsuariosController', 'postEstadoCuenta', 'POST', ['auth', 'can:users.view', 'csrf']],
    'post:admin/usuarios/revocar-sesiones' => ['AdminUsuariosController', 'postRevocarSesiones', 'POST', ['auth', 'can:sessions.revoke_any', 'csrf']],
    // P-5: export administrativo + observaciones internas
    'get:admin/pacientes/exportar'         => ['AdminUsuariosController', 'exportarPaciente', 'GET', ['auth', 'can:patients.export']],
    'post:admin/pacientes/observaciones'   => ['AdminUsuariosController', 'postObservaciones', 'POST', ['auth', 'can:patients.edit_admin_notes', 'csrf']],

    // Slice 6.3 - Gestión de Solicitudes Operativas
    'get:admin/solicitudes'          => ['AdminSolicitudesController', 'index', 'GET', ['auth', 'admin']],
    'get:admin/solicitudes/ver'      => ['AdminSolicitudesController', 'show', 'GET', ['auth', 'admin']],

    // F-2: doble control del reembolso — el admin AUTORIZA y EJECUTA
    'get:admin/reembolsos'            => ['AdminController', 'reembolsos', 'GET', ['auth', 'can:refunds.authorize']],
    'post:admin/reembolsos/decidir'   => ['AdminController', 'decidirReembolso', 'POST', ['auth', 'can:refunds.authorize', 'csrf']],
    'post:admin/reembolsos/ejecutar'  => ['AdminController', 'ejecutarReembolso', 'POST', ['auth', 'can:refunds.execute', 'csrf']],
    'get:admin/reembolsos/evidencia'  => ['AdminController', 'evidenciaReembolso', 'GET', ['auth', 'can:refunds.view']],

    // F-1: reversa administrativa y anulación — permisos críticos, solo Admin
    'post:admin/pagos/revertir'       => ['AdminController', 'revertirPago', 'POST', ['auth', 'can:payments.revert', 'csrf']],
    'post:admin/pagos/anular'         => ['AdminController', 'anularPago', 'POST', ['auth', 'can:payments.void', 'csrf']],

];
