# 🔄 Flujo de Trabajo de la AI Factory (SDLC)

**Estado:** 🟢 AUTORIZADO POR CTO

Este es el ciclo de vida oficial (Software Development Life Cycle) para cualquier iniciativa dentro de VitaHome, desde una gran Épica hasta un Product Slice minúsculo.

---

## Fases del Ciclo de Vida

### 1. Fase de Ideación y Discovery
- **Actor:** Negocio / CTO / PMO
- **Acción:** Se identifica una necesidad. El PMO levanta requerimientos, define el alcance estricto del MVP y redacta los documentos de negocio o funcionales (`STORYBOARD`, `PS-XXX.md`).
- **Compuerta:** **[Gate 1]** El CTO aprueba el Discovery. Si se rechaza, vuelve al PMO.

### 2. Fase de Diseño Arquitectónico
- **Actor:** Software Architect Master / DBA
- **Acción:** El Arquitecto recibe el Discovery. Diseña el `SLICE_ARCHITECTURE.md`, define los contratos de datos y la separación MVC. Si requiere cambios de base de datos, el DBA asiste con los scripts `.sql`.
- **Compuerta:** **[Gate 2]** El CTO revisa la arquitectura propuesta. Si viola principios (ej. introduce N+1 o frameworks no permitidos), se rechaza.

### 3. Fase de Construcción (Implementación)
- **Actores:** Backend Developer Agent & Frontend Developer Agent
- **Acción:** Backend crea Services, Models y Controllers. Frontend crea Vistas y JS/CSS respetando el contrato de datos.
- **Compuerta:** **[Punto de Sincronización]** Ambos desarrolladores deben alinear sus entregables.

### 4. Fase de Integración (QA Técnico)
- **Actor:** QA Architecture Agent
- **Acción:** Revisa el código de los developers. Evalúa cumplimiento del `ADR-011`, revisa que no haya lógica en la vista, y audita las consultas SQL para prevenir cuellos de botella.
- **Compuerta:** **[Gate 3: Integration]** Si el código introduce deuda técnica, se rechaza y vuelve a la fase 3. Si es limpio, el Arquitecto lo aprueba.

### 5. Fase de QA Funcional
- **Actor:** QA Functional Agent
- **Acción:** Se despliega en Staging. El QA funcional emula los flujos del usuario final y verifica el cumplimiento del Storyboard original (Fase 1).
- **Compuerta:** **[Gate 4: QA Review]** Si hay bugs (BIFM, BUG, ECI), se levantan Hotfixes que vuelven a la fase 3 o 4 según gravedad. Si está perfecto, PMO cierra el Slice.

### 6. Fase de Release
- **Actor:** PMO / CTO
- **Acción:** Actualización del `CHANGELOG.md` y `PROJECT_STATUS.md`. Despliegue en producción.
- **Compuerta:** **[Gate 5: Go-Live]** El CTO autoriza el paso a producción.
