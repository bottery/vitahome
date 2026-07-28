# FEATURE ACTIVATION BACKLOG - VitaHome

Este backlog documenta todas las funcionalidades y módulos identificados en la plataforma (front-end) que actualmente presentan un estado bloqueado, oculto, o etiquetado como "Próximamente" (Placeholders).

## Módulos Bloqueados en el Front-End (Próximamente)

### 1. Panel de Coordinador - Pagos Pendientes (`C-COO-003`)
- **Descripción:** Módulo de conciliación y validación de pagos en `views/components/sidebar.php` y dashboards.
- **Estado Técnico:** Placeholder visual (Badge: Próximamente). Backend no implementado.
- **Motivo del Bloqueo:** Falta definir e integrar la pasarela de pagos.
- **Acción Requerida:** Iniciar Epic de Integración Financiera.

### 2. Panel de Administrador - Reportes Gerenciales (`C-ADM-002`)
- **Descripción:** Visualización de analítica avanzada.
- **Estado Técnico:** Etiquetado visualmente como `Próximamente`. Consultas OLAP no existentes.
- **Motivo del Bloqueo:** Se priorizó transaccionalidad (OLTP) en el MVP.
- **Acción Requerida:** Iniciar fase de BI/Data Analytics en v1.2.

### 3. Panel de Administrador - Configuración del Sistema (`C-ADM-003`)
- **Descripción:** Ajuste dinámico de variables (tiempos de SLA, radio de km, etc.).
- **Estado Técnico:** Etiquetado como `Próximamente`.
- **Motivo del Bloqueo:** Variables estáticas o hardcoded actualmente.
- **Acción Requerida:** Crear módulo KV en base de datos.

### 4. Soporte y Tickets (`C-PAC-004` / `C-ADM-004`)
- **Descripción:** Centro de ayuda y PQRS.
- **Estado Técnico:** Oculto/Deshabilitado.
- **Motivo del Bloqueo:** Ausencia de equipo humano de soporte N1 para el lanzamiento.
- **Acción Requerida:** Integrar con Zendesk u operar internamente en v1.1.

### 5. Agenda y Disponibilidad Compleja (`C-PRO-002`)
- **Descripción:** El profesional configura bloqueos recurrentes o vacaciones.
- **Estado Técnico:** Semi-implementado. Hay validación de cruces de cita, pero falta el front-end de autogestión de calendario.
- **Motivo del Bloqueo:** UI/UX complejo postergado.
- **Acción Requerida:** Desarrollar Calendario Interactivo Profesional.

---

## Capacidades Duplicadas / Huérfanas
- **Duplicadas:** No se encontraron capacidades de negocio duplicadas. La modularidad MVP (MCAI, BIFM, CQTP) garantizó separación de responsabilidades (SoC).
- **Huérfanas:** `C-PRO-002` (Agenda Extendida) está parcialmente huérfana de front-end. El modelo la valida pasivamente (conflictos) pero no permite gestión activa por el médico.
