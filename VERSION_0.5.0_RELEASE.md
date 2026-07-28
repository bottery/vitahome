# 🚀 VitaHome MVP — Release Notes (v0.5.0)

**Fecha de Lanzamiento:** 2026-06-24  
**Épica Principal:** 06 — Centro de Control Administrativo  
**Alcance:** Vertical Slice 6.1 (Dashboard Ejecutivo)  

---

## 🌟 Novedades
El foco de este lanzamiento ha sido proporcionar a la alta gerencia (SuperAdministrador) visibilidad consolidada y en tiempo real de la operación de VitaHome.

- **Panel de Control Central:** Nueva vista de aterrizaje para administradores globales, desplegando los datos más críticos de la plataforma de manera unificada.
- **KPIs Operativos y Financieros:** Integración de contadores de alto nivel incluyendo Base de Usuarios (Pacientes, Profesionales, Coordinadores), Estados de Solicitudes (Totales, Pendientes, En Curso, Finalizadas), Pagos, y Servicios programados para "Hoy".
- **Accesos Rápidos Modulares:** Un sistema de navegación dinámico tipo tablero con badges de *"Próximamente"* integrados para habilitación futura (Calidad, Configuración, Observabilidad).
- **Extrema Resiliencia:** Arquitectura de *Try/Catch* por bloques para garantizar que la falla de cálculo de una métrica particular no colapse el resto del Dashboard (alta disponibilidad de lectura).

## 🛠️ Correcciones Técnicas (HOTFIX_005)
- **Cumplimiento de Contratos JSON-Like:** Se estandarizó la salida del `AdminDashboardService` para que todos los KPIs y Accesos Rápidos retornen obligatoriamente los atributos arquitectónicos formales (`id`, `label`, `order`, `coming_soon`), erradicando las dependencias estáticas ("magic strings") en la capa de presentación (BUG-035, BUG-036).

## 🔒 Seguridad
- Consolidación del middleware `admin`. Cualquier intento de acceso a rutas ejecutivas por parte de Pacientes, Coordinadores, Profesionales o Visitantes anónimos es interceptado y denegado estrictamente (`HTTP 403 / 302 Login`).

---
*Fin de Release Notes*
