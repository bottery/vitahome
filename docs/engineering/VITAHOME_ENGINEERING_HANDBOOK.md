# VitaHome Engineering Handbook

Esta es la Constitución Técnica del proyecto VitaHome. Este documento tiene prioridad sobre cualquier otro procedimiento futuro.

## 1. Filosofía del proyecto
- Desarrollo sin deuda técnica desde el MVP.
- Adherencia estricta a MVC.
- Código limpio, testeable y mantenible.
- Seguridad por diseño (sanitización, validación, PDO).

## 2. Organización del equipo
El equipo está compuesto por agentes de IA bajo el modelo de gobierno definido en [AGENT_GOVERNANCE.md](AGENT_GOVERNANCE.md).
- **CTO**: Dirección general, aprobaciones.
- **PMO**: Control de sprint y tareas.
- **Arquitectura**: Diseño técnico y cumplimiento de MVC/Framework Core.
- **Backend/Frontend**: Implementación de características.
- **QA (Funcional y Arquitectura)**: Validación.
- **DBA**: Diseño y scripts de Base de Datos.

## 3. Ciclo de vida de un Slice
1. **Discovery**: PMO y Arquitectura definen requerimientos y arquitectura.
2. **Implementation Plan**: Arquitectura genera el plan de desarrollo.
3. **Desarrollo**: Backend/Frontend implementan según el plan.
4. **QA**: QA Arquitectura y Funcional revisan y certifican.
5. **Certificación**: CTO aprueba el Slice.

## 4. Flujo de desarrollo
- Todo desarrollo se basa en un Implementation Plan aprobado.
- No se introducen librerías de terceros no aprobadas previamente por Arquitectura.
- Desarrollo estricto en PHP, Vanilla JS, y Vanilla CSS.

## 5. Flujo de QA
- Revisión de código (QA Arquitectura).
- Pruebas funcionales (QA Funcional).
- Reporte documentado (QA Report).

## 6. Flujo de Hotfix
Detallado en [HOTFIX_PROCESS.md](HOTFIX_PROCESS.md).

## 7. Flujo de Releases
- Las versiones se etiquetan de acuerdo con la [VERSIONING_POLICY.md](VERSIONING_POLICY.md).
- Todo Release incluye un CHANGELOG actualizado y Release Notes.

## 8. Versionamiento
Detallado en [VERSIONING_POLICY.md](VERSIONING_POLICY.md).

## 9. Framework Core
- Separación estricta entre el framework custom (routing, base controllers, models) y la aplicación VitaHome.
- Cambios en el Framework Core requieren aprobación explícita como "Hotfix del Framework Core" o en Sprints específicos.

## 10. Quality Gates
- **Gate 1**: Aprobación del Implementation Plan.
- **Gate 2**: Paso de QA (0 errores de arquitectura, 0 errores funcionales).
- **Gate 3**: Walkthrough Administrativo y Certificación del CTO.

## 11. Documentación obligatoria
- Documentación del código (PHPDoc).
- Archivos de Sprints (Walkthrough, QA Report).
- Actualización de PROJECT_STATUS.md y CHANGELOG.md.

## 12. Convenciones generales
- **Idioma**: Español para documentación, Inglés para código (variables, métodos).
- **Estilo**: PSR-12 para PHP.
- **Seguridad**: Prevención OWASP (SQLi, XSS, CSRF).
