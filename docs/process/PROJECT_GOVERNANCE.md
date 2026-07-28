# 🏛️ Gobierno del Proyecto (VitaHome)

## Flujo Oficial de Desarrollo
El siguiente flujo describe el ciclo de vida inamovible de cualquier nueva funcionalidad (Vertical Slice) dentro del MVP de VitaHome. Ninguna etapa puede saltarse ni ejecutarse en paralelo sin la finalización explícita de la etapa anterior.

1. **Discovery:**
   - **Objetivo:** Definir el alcance funcional de la nueva épica o slice.
   - **Responsable:** Arquitecto / PMO.
   - **Entregable:** Documento `*_DISCOVERY.md`.

2. **Business Policy:**
   - **Objetivo:** Establecer reglas de negocio, modelos de datos transaccionales, fórmulas (ej. BIFM, ICV).
   - **Responsable:** PMO / Stakeholders.
   - **Entregable:** Políticas oficiales (`*_POLICY.md`).

3. **Architecture Policy:**
   - **Objetivo:** Validar y estructurar modelos de datos y esquemas UX.
   - **Responsable:** Arquitecto de Software.
   - **Entregable:** Documentación técnica (ej. `EPIC_*_DATA_MODEL.md`).

4. **Implementation Plan:**
   - **Objetivo:** Desglosar las directivas en pasos de ejecución técnica.
   - **Responsable:** Arquitecto / Líder Técnico.
   - **Entregable:** `*_IMPLEMENTATION_PLAN.md` y un `task.md`.

5. **CTO Approval:**
   - **Objetivo:** Aprobar o rechazar el plan de implementación, inyectando decisiones arquitectónicas inamovibles.
   - **Responsable:** CTO.
   - **Entregable:** Aprobación explícita.

6. **Backend:**
   - **Objetivo:** Codificar controladores, servicios, modelos y migraciones según el plan.
   - **Responsable:** Desarrollador Backend.
   - **Entregable:** Código.

7. **Architecture Review:**
   - **Objetivo:** Asegurar que el código se alinea con la política del framework core y reglas de negocio.
   - **Responsable:** Arquitecto.
   - **Entregable:** Reporte de revisión de código.

8. **Functional QA:**
   - **Objetivo:** Probar caminos felices, alternativos y flujos de usuario.
   - **Responsable:** Equipo QA Funcional.
   - **Entregable:** Certificación de flujos.

9. **Architecture QA:**
   - **Objetivo:** Validar seguridad (roles, CSRF, locks), concurrencia e inmutabilidad de logs/auditoría.
   - **Responsable:** QA / Arquitecto.
   - **Entregable:** Certificación de seguridad.

10. **PMO Closure:**
    - **Objetivo:** Consolidar la entrega, generar documentación de cierre y alinear tableros.
    - **Responsable:** PMO.
    - **Entregable:** Actualización de repositorios de control.

11. **Release:**
    - **Objetivo:** Congelar la versión y preparar el despliegue a producción.
    - **Responsable:** PMO / DevOps.
    - **Entregable:** Tag de versión.

12. **CTO Final Approval:**
    - **Objetivo:** Ratificación final para cierre oficial de la épica.
    - **Responsable:** CTO.
    - **Entregable:** Ok Final de versión.
