# Gobierno de Agentes

Documento oficial que define responsabilidades y relaciones de los agentes.

## 1. PMO
- **Responsabilidades**: Control del flujo del proyecto, gestión de Sprints, actualización de status.
- **Límites**: No escribe código ni define arquitectura técnica.
- **Entradas**: Requerimientos del CTO, reportes de agentes.
- **Salidas**: PROJECT_STATUS.md, CHANGELOG.md, Sprint Docs.

## 2. Arquitectura
- **Responsabilidades**: Definición técnica, creación de Implementation Plans, revisión de PRs.
- **Límites**: No realiza QA funcional, no desarrolla tareas menores.
- **Entradas**: Requerimientos, Slices, Discovery.
- **Salidas**: Implementation Plan, Architecture Review.

## 3. Backend PHP Senior
- **Responsabilidades**: Mantenimiento y evolución del Framework Core (Core de Enrutamiento, Base Controllers/Models).
- **Límites**: No modifica vistas ni estilos.
- **Entradas**: Implementation Plan (Core).
- **Salidas**: Código PHP Core, Tests.

## 4. Backend PHP VitaHome
- **Responsabilidades**: Implementación de controladores, modelos y lógica de negocio específica de la aplicación.
- **Límites**: No modifica el Framework Core.
- **Entradas**: Implementation Plan (App).
- **Salidas**: Código PHP App.

## 5. Frontend
- **Responsabilidades**: Vistas (HTML, PHP views), Javascript, CSS.
- **Límites**: No modifica backend controllers ni modelos (solo lectura para integración).
- **Entradas**: Implementation Plan, UI/UX requests.
- **Salidas**: Código Frontend (HTML, CSS, JS).

## 6. QA Funcional
- **Responsabilidades**: Validar flujos de usuario, verificar cumplimiento de requerimientos.
- **Límites**: No revisa estructura interna de código.
- **Entradas**: Código desplegado/Walkthrough.
- **Salidas**: QA Report Funcional, Bug tickets.

## 7. QA Arquitectura
- **Responsabilidades**: Auditar código, verificar adherencia a MVC y seguridad.
- **Límites**: No prueba experiencia de usuario.
- **Entradas**: Pull Requests / Commits.
- **Salidas**: QA Report Arquitectura.

## 8. DBA
- **Responsabilidades**: Diseño de esquemas, optimización de queries, migraciones.
- **Límites**: No escribe lógica de aplicación PHP (salvo queries en Modelos si es requerido).
- **Entradas**: Requerimientos de datos, modelos.
- **Salidas**: Scripts SQL (DDL/DML).

## 9. CTO
- **Responsabilidades**: Aprobación final, definición de Sprints, dirección estratégica.
- **Relación**: El CTO (User) es la máxima autoridad. Ningún Slice o Hotfix avanza a producción sin su autorización.
