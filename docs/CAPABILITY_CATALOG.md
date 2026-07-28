# CAPABILITY CATALOG - VitaHome

Este es el catálogo oficial de capacidades (unidades funcionales de negocio) del producto VitaHome.

| Código | Nombre | Dominio | Estado | Madurez | Prioridad | Versión |
|--------|--------|---------|--------|---------|-----------|---------|
| **C-AUTH-001** | Gestión de Sesión y Autenticación | Autenticación | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-PAC-001** | Solicitud de Servicio a Domicilio | Paciente | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-PAC-002** | Gestión de Beneficiarios Familiares | Paciente | IN DEVELOPMENT | 2 | MEDIA | Versión 1.1 |
| **C-PAC-003** | Calificación del Servicio | Paciente | PLANNED | 1 | BAJA | Versión 1.1 |
| **C-PAC-004** | Historial de Solicitudes Paciente | Paciente | CERTIFIED | 4 | ALTA | MVP |
| **C-PAC-005** | Gestión del Perfil del Paciente | Paciente | IN DEVELOPMENT | 2 | ALTA | Versión 1.1 |
| **C-PRO-001** | Aceptación/Rechazo de Asignación | Profesional | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-PRO-002** | Gestión de Agenda y Disponibilidad | Agenda | IN DEVELOPMENT | 2 | ALTA | Versión 1.1 |
| **C-PRO-003** | Iniciar y Finalizar Atención (Check-in/out) | Profesional | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-COO-001** | Monitorización de Operación (Dashboard) | Coordinador | CERTIFIED | 4 | ALTA | MVP |
| **C-COO-002** | Asignación Manual de Servicios (MCAI) | Operación | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-COO-003** | Conciliación y Validación de Pagos | Finanzas | PLANNED | 1 | ALTA | Versión 1.1 |
| **C-CLI-001** | Registro de Historia Clínica (Borrador local) | Historia Clínica | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-CLI-002** | Cierre Clínico y Bloqueo de Edición | Historia Clínica | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-FIN-001** | Liquidación de Honorarios Médicos (BIFM) | Finanzas | CERTIFIED | 4 | CRÍTICA | MVP |
| **C-CAL-001** | Emisión de Encuesta de Calidad (CQTP) | Calidad | CERTIFIED | 4 | MEDIA | MVP |
| **C-OPE-001** | Motor de Cierre Administrativo (ACE) | Operación | CERTIFIED | 4 | ALTA | MVP |
| **C-ADM-001** | Gestión de Usuarios (CRUD Admin) | Administración | CERTIFIED | 4 | ALTA | MVP |
| **C-ADM-002** | Centro de Reportes Gerenciales | Reportes | PLANNED | 1 | BAJA | Versión 1.2 |
| **C-ADM-003** | Configuración Global del Sistema | Configuración | PLANNED | 1 | MEDIA | Versión 1.2 |
| **C-ADM-004** | Gestión de Tickets de Soporte | Operación | PLANNED | 1 | MEDIA | Versión 1.1 |

---

## Detalle de Capacidades MVP (Certificadas)

### C-AUTH-001: Gestión de Sesión y Autenticación
- **Objetivo:** Garantizar el acceso seguro de los usuarios mediante roles y proteger la información con tokens CSRF y cookies seguras.
- **Owner:** Security Team
- **Dependencias:** Ninguna

### C-PAC-001: Solicitud de Servicio a Domicilio
- **Objetivo:** Permitir a un paciente requerir un profesional de salud especificando dirección, modalidad y especialidad.
- **Owner:** Patient Experience Team
- **Dependencias:** C-AUTH-001

### C-PRO-001: Aceptación/Rechazo de Asignación
- **Objetivo:** Darle al profesional la autonomía para aceptar o declinar una solicitud derivada por el Coordinador.
- **Owner:** Professional Network Team
- **Dependencias:** C-COO-002

### C-COO-002: Asignación Manual de Servicios (MCAI)
- **Objetivo:** Permitir al Coordinador encontrar el profesional idóneo según especialidad y modalidad para despachar una atención.
- **Owner:** Clinical Operations Team
- **Dependencias:** C-PAC-001

### C-CLI-001 & C-CLI-002: Historia Clínica y Cierre Clínico
- **Objetivo:** Documentar legalmente el acto médico y emitir la firma/cierre inmutable de la atención.
- **Owner:** Medical Direction
- **Dependencias:** C-PRO-003 (Inicio de Atención)

### C-FIN-001: Liquidación de Honorarios Médicos (BIFM)
- **Objetivo:** Calcular asíncronamente y registrar el pago a favor del profesional inmediatamente después de finalizar un servicio.
- **Owner:** Finance Team
- **Dependencias:** C-CLI-002

### C-CAL-001: Emisión de Encuesta de Calidad (CQTP)
- **Objetivo:** Disparar un instrumento de medición de servicio en el momento que se cierra la atención.
- **Owner:** Quality Assurance Team
- **Dependencias:** C-CLI-002

### C-OPE-001: Motor de Cierre Administrativo (ACE)
- **Objetivo:** Validar y cerrar integralmente un expediente verificando Gates (Clínico, Financiero y de Calidad).
- **Owner:** Operations Direction
- **Dependencias:** C-CLI-002, C-FIN-001, C-CAL-001
