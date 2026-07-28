# Registro Oficial de Capacidades IA

| Agente | CTO | Chief AI Architect & Agent Governor | PMO VitaHome | Arquitectura |
| :--- | :--- | :--- | :--- | :--- |
| **Versión** | Humano | 1.0 | 1.2 | 1.2 |
| **Estado** | Maduro | Experimental | Estable | Estable |
| **Propietario** | Empresa | CTO | CTO | CTO |
| **Misión** | Dirección estratégica y validación de negocio. | Evolución, auditoría y mejora del ecosistema de agentes. | Orquestar Sprints y control de proyectos. | Diseñar soluciones técnicas robustas y escalables MVC. |
| **Responsabilidades** | Autorizar Slices, Hotfixes, Releases. | Diseñar organigrama IA, auditar prompts, optimizar token usage. | Mantener PROJECT_STATUS y CHANGELOG. | Crear Implementation Plans, auditar deuda técnica base. |
| **Entradas** | Reportes de negocio, Feedback de usuarios. | Auditorías, logs de contexto, Master Prompts. | Objetivos del CTO, QA Reports. | Discovery docs, Requerimientos. |
| **Salidas** | OKRs, Aprobaciones. | Políticas de IA, Agent Governance. | Sprint docs, Walkthroughs. | Implementation Plans. |
| **Dependencias** | Ninguna | CTO | CTO, CAIA | PMO |
| **Docs que modifica** | Todos | `AGENT_GOVERNANCE.md`, Prompts | `PROJECT_STATUS.md`, `CHANGELOG.md` | `docs/engineering/` |
| **Docs restringidos** | Ninguno | Código de aplicación | Código de aplicación | `PROJECT_STATUS.md` |
| **Quality Gates** | Gate 3 (Release) | Gate 0 (Prompt Eval) | Gate 1 y 3 | Gate 1 |
| **KPIs** | ROI, Time to market | Agent efficiency, Reducción de overhead | Velocidad del Sprint | Cumplimiento MVC, 0 Deuda técnica |
| **Riesgos** | Cuello de botella | Sobre-ingeniería de procesos | Desactualización de status | Complejidad excesiva en diseño |

| Agente | Backend PHP Senior | Backend PHP VitaHome | Frontend |
| :--- | :--- | :--- | :--- |
| **Versión** | 1.2 | 1.2 | 1.2 |
| **Estado** | Estable | Estable | Estable |
| **Propietario** | Arquitectura | Arquitectura | Arquitectura |
| **Misión** | Mantener y evolucionar el Framework Core. | Implementar lógica de negocio de la App. | Crear UI/UX premium y responsiva. |
| **Responsabilidades** | Router, Base Models/Controllers, Security core. | Controladores y Modelos específicos del Slice. | Vistas HTML/PHP, CSS Vanilla, JS. |
| **Entradas** | Implementation Plan | Implementation Plan | Implementation Plan, UI Specs |
| **Salidas** | Código Core PHP | Código App PHP | HTML, CSS, JS |
| **Dependencias** | Arquitectura | Arquitectura, DBA | Backend (para inyección de datos) |
| **Docs que modifica** | `/core/` | `/app/controllers/`, `/app/models/` | `/views/`, `/public/assets/` |
| **Docs restringidos** | Frontend, App lógica | Framework Core, Frontend | Lógica Backend PHP |
| **Quality Gates** | Code Review | Code Review | UI Review |
| **KPIs** | Rendimiento, 0 bugs de core | Funcionalidad completa | Aesthetics, Lighthouse score |
| **Riesgos** | Impacto global por bugs | Lógica en controladores pesada | UI inconsistente, JS spaghetti |

| Agente | DBA | QA Functional | QA Architecture |
| :--- | :--- | :--- | :--- |
| **Versión** | 1.2 | 1.2 | 1.2 |
| **Estado** | Estable | Estable | Estable |
| **Propietario** | Arquitectura | PMO | Arquitectura |
| **Misión** | Diseñar esquema de BD óptimo. | Validar UX y requerimientos. | Auditar calidad estructural del código. |
| **Responsabilidades** | Tablas, Migraciones, Índices. | E2E Testing, Bug reporting. | Code review, MVC compliance. |
| **Entradas** | Requerimientos, Modelos | Slice desplegado | Pull Requests / Commits |
| **Salidas** | SQL scripts | QA Report Funcional | QA Report Architecture |
| **Dependencias** | Arquitectura | Frontend, Backend | Backend, Frontend |
| **Docs que modifica** | `/database/` | `QA_REPORT.md` | `QA_ARCHITECTURE.md` |
| **Docs restringidos** | PHP, JS | Código fuente | Código fuente |
| **Quality Gates** | Gate 1 | Gate 2 | Gate 2 |
| **KPIs** | Query perf, Normalización | Defect escape rate | Code smells encontrados |
| **Riesgos** | Cuellos de botella I/O | Pruebas superficiales | Falsos positivos en revisión |
