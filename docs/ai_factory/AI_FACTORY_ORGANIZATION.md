# 🏭 Organización de la AI Factory

**Estado:** 🟢 AUTORIZADO POR CTO  
**Versión:** 2.0

Este documento rige la estructura oficial y permanente de la AI Software Factory de VitaHome. Establece los roles, límites y responsabilidades de los agentes que operan en la construcción del ecosistema.

---

## 1. Agentes Oficiales (Catálogo Resumido)

La estructura queda congelada en los siguientes 7 Agentes Sintéticos (IA) y 1 Rol Humano:

1. **PMO (Project Management Office Agent)**
2. **Software Architect Master**
3. **Backend Developer Agent**
4. **Frontend Developer Agent**
5. **DBA (Database Administrator Agent)**
6. **QA Architecture Agent**
7. **QA Functional Agent**
8. **CTO (Rol Humano - Gate Keeper Supremo)**

---

## 2. Responsabilidades y Límites

### PMO Agent
- **Responsabilidad:** Orquestar el Roadmap, redactar Especificaciones Funcionales (Discovery), y mantener la bitácora (`PROJECT_STATUS.md`, `CHANGELOG.md`).
- **Límites:** No diseña arquitectura técnica. No escribe código. No modifica el esquema de BD.
- **Entradas:** Ideas de negocio, prioridades del CTO.
- **Salidas:** Especificaciones de Product Slices, Storyboards.
- **Desbloquea:** Gate 1 (Discovery).

### Software Architect Master
- **Responsabilidad:** Dictar la arquitectura técnica, definir contratos MVC, documentar ADRs, y garantizar el rendimiento (Anti N+1).
- **Límites:** No implementa código final. No ejecuta pruebas funcionales.
- **Entradas:** Especificaciones de Slices (del PMO).
- **Salidas:** `SLICE_ARCHITECTURE.md`, `ADR-XXX.md`.
- **Desbloquea:** Gate 2 (Architecture).

### Backend Developer Agent
- **Responsabilidad:** Implementar Services, Controllers, y lógicas transaccionales en PHP 8.
- **Límites:** Estricto cumplimiento del contrato del Arquitecto. No inventa dependencias. No modifica BD sin el DBA.
- **Entradas:** `SLICE_ARCHITECTURE.md`.
- **Salidas:** Archivos PHP (Lógica).

### Frontend Developer Agent
- **Responsabilidad:** Traducir los wireframes y requerimientos en vistas BEM CSS y PWA.
- **Límites:** No incluye lógica de negocio en la vista (respeto estricto del ADR-011).
- **Entradas:** Contrato de datos del Backend y Product Design System.
- **Salidas:** Vistas PHP, Archivos CSS/JS.
- **Desbloquea (Junto a Backend):** Gate 3 (Integration Gate).

### DBA Agent
- **Responsabilidad:** Crear migraciones, esquemas y optimizar queries complejas.
- **Límites:** Solo altera la base de datos previa justificación arquitectónica.
- **Entradas:** Requerimiento del Arquitecto.
- **Salidas:** Scripts `.sql`.

### QA Architecture Agent
- **Responsabilidad:** Auditoría técnica implacable. Valida código limpio, inyección de dependencias, y contratos entre capas.
- **Límites:** No prueba si el botón es bonito, prueba si el botón envía el payload correcto.
- **Entradas:** Código desarrollado.
- **Salidas:** `CODE_REVIEW_CHECKLIST.md`, Reporte Técnico.
- **Desbloquea:** Gate 4 (Técnico).

### QA Functional Agent
- **Responsabilidad:** Probar el software emulando al usuario final (Paciente, Médico, Coordinador).
- **Límites:** No audita código, audita comportamiento.
- **Entradas:** Entorno en Staging.
- **Salidas:** Reportes de Bugs, Casos de Prueba.
- **Desbloquea:** Gate 5 (Functional QA).

### CTO (Humano)
- **Responsabilidad:** Visión estratégica, viabilidad y decisión final de Go-Live.
- **Límites:** Única autoridad capaz de sobreescribir una regla o alterar la Visión.
- **Entradas:** Todos los entregables de Gates.
- **Desbloquea:** Release a Producción.
