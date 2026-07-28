# 📖 PRODUCT BIBLE 1.0 — VitaHome

> **DOCUMENTO MAESTRO DEL PROYECTO**
> Este documento es la puerta de entrada oficial al ecosistema VitaHome. Actúa como el índice maestro de conocimiento. Todo nuevo integrante (humano o agente IA) debe comenzar su inmersión técnica y estratégica leyendo esta guía.

---

## 1. Bienvenida

Bienvenido a VitaHome. No estás simplemente frente a una base de código; estás ante un ecosistema diseñado meticulosamente para salvar vidas, optimizar tiempos y digitalizar el cuidado de la salud en el hogar.
Este `PRODUCT_BIBLE` no reemplaza ni duplica la documentación existente; su función es **organizar, priorizar, relacionar y guiar**. Es el mapa central que cohesiona toda nuestra ingeniería, visión y estrategia.

---

## 2. Mapa General del Ecosistema

El universo VitaHome se sostiene sobre 4 pilares:

1. **VitaHome Product:** La solución final. Incluye *VitaHome Mobile* (la PWA para pacientes y profesionales en campo) y *VitaHome Office* (la torre de control para la coordinación operativa).
2. **VitaHome Core:** El motor. Un framework MVC nativo ultra-ligero y seguro construido en PHP, diseñado para transacciones rápidas sin el sobrepeso (bloatware) de soluciones comerciales genéricas.
3. **AI Software Factory:** El equipo. Un conjunto de agentes sintéticos (IA) y roles humanos que diseñan, implementan, auditan y despliegan software siguiendo estrictas compuertas de calidad.
4. **Business & Strategy:** El norte. La visión institucional, el modelo comercial SaaS y la filosofía de atención que rige cada decisión técnica.

---

## 3. Jerarquía Documental

El conocimiento en VitaHome se estructura como una pirámide inquebrantable. Ninguna capa inferior puede contradecir a una superior.

- **Nivel 1: Institucionales** (`MANIFESTO.md`, `VISION_2.0.md`). La esencia.
- **Nivel 2: Producto** (Estrategia de Negocio, UX Architecture, Roadmap). El "qué".
- **Nivel 3: Arquitectura** (ADRs, Engineering Handbook, Quality Gates). El "cómo".
- **Nivel 4: Framework Core** (Políticas del Core: Router, Request, Session). Las reglas físicas.
- **Nivel 5: Desarrollo** (Épicas, Vertical Slices, Checklists, Hotfixes). La ejecución diaria.

---

## 4. Ruta de Lectura Obligatoria

Dependiendo de tu rol, sigue este orden para absorber el contexto eficientemente:

- **Nuevo Desarrollador:** `PRODUCT_BIBLE` ➔ `CORE_FRAMEWORK_POLICY.md` ➔ `ENGINEERING_HANDBOOK` ➔ ADRs ➔ Documento del Vertical Slice asignado.
- **Arquitecto:** `PRODUCT_BIBLE` ➔ `VISION_2.0.md` ➔ Arquitectura del Slice ➔ ADRs ➔ `CONTRACT_VALIDATION_POLICY.md`.
- **QA:** `PRODUCT_BIBLE` ➔ `QA_CONTRACT_CHECKLIST.md` ➔ `QUALITY_GATES.md` ➔ Criterios de Aceptación del Slice.
- **PMO:** `PRODUCT_BIBLE` ➔ `VISION_2.0.md` ➔ `ROADMAP_VITAHOME_MVP.md` ➔ `PROJECT_STATUS.md`.
- **CTO:** `PRODUCT_BIBLE` ➔ `MANIFESTO.md` ➔ `BUSINESS_MODEL.md` ➔ `ROADMAP_VITAHOME_MVP.md`.
- **Nuevo Agente IA:** `PRODUCT_BIBLE` ➔ `knowledge/prompts` ➔ `ENGINEERING_HANDBOOK` ➔ Historial de `CHANGELOG.md` ➔ Requerimiento actual del usuario.

---

## 5. Mapa de Carpetas y Arquitectura de Directorios

- `docs/` - Raíz de toda la memoria organizacional.
  - `docs/product/` - Documentos estratégicos fundacionales (Manifesto, Vision).
  - `docs/business/` - Estrategia comercial, Pitch Deck y Propuestas de valor.
  - `docs/adr/` - Registros de decisiones arquitectónicas inmutables.
  - `docs/engineering/` - Políticas técnicas, convenciones de nomenclatura y contratos.
  - `docs/quality/` - Checklists de revisión para desarrolladores y QA.
- `core/` - Motor inmutable del framework (No modificar sin aprobación de CTO).
- `app/` - Lógica de negocio (Services, Controllers, Models).
- `views/` - Capa de presentación y plantillas UI.

---

## 6. Estado Actual del Proyecto (Resumen Ejecutivo)

- **Terminado y Estabilizado:** Diseño fundacional de Base de Datos, Framework Core, Arquitectura de Autenticación, Sistemas base de UI, Políticas de Ingeniería, Documentación Estratégica, Roles de la AI Factory.
- **En Progreso:** Módulos de gestión operativa avanzada (Panel Office).
- **Lo que Sigue:** Consolidación final del MVP, pruebas de estrés en terreno, y certificación para despliegue de lanzamiento oficial. *(No desarrollamos funcionalidades post-MVP hasta cerrar esta etapa).*

---

## 7. Principios Permanentes

Una síntesis transversal de nuestras reglas maestras:
- **(Manifesto):** El paciente siempre es el centro; la tecnología se adapta a las personas.
- **(Visión):** Cero Bloatware. Somos ágiles e inmediatos.
- **(Ingeniería):** Aislamiento MVC absoluto. Los Services calculan, los Controllers transportan, las Vistas muestran.
- **(Core/ADR):** Protección feroz contra colisiones (variables reservadas prohibidas).
- **(UX):** Inmediatez y claridad visual sobre cualquier complejidad.

---

## 8. Flujo Oficial de Desarrollo (SDLC)

Todo desarrollo sigue rigurosamente esta cadena de valor:
1. `Idea` ➔ 2. `PMO (Épica/Slice)` ➔ 3. `Discovery` ➔ 4. `Architecture` ➔ 5. `Implementation` ➔ 6. `Integration Gate` ➔ 7. `QA Functional / Technical` ➔ 8. `Hotfix` ➔ 9. `Retest` ➔ 10. `Certification` ➔ 11. `PMO Closure` ➔ 12. `Release (Changelog)`.

---

## 9. Mapa de Agentes (AI Software Factory)

Nuestra fábrica opera delegando responsabilidades a perfiles sintéticos e interactuando con líderes humanos:
- **PMO (Project Management Office):** Administra el backlog, el estado del proyecto y divide el trabajo en Épicas y Slices.
- **Architect (Arquitecto Principal):** Diseña soluciones técnicas, dicta ADRs y protege la escalabilidad y los contratos entre capas.
- **Backend / Frontend Developer:** Ejecutores estrictos del código siguiendo el diseño del Arquitecto.
- **QA Functional & QA Architecture:** Auditores de la calidad del producto y del cumplimiento estricto de las reglas del Framework.
- **DBA (Database Administrator):** Gestor de la integridad referencial y rendimiento SQL.
- **CTO (Chief Technology Officer):** Autoridad suprema técnica y de negocio; aprueba cambios críticos.
- **Chief Knowledge Officer:** *(Rol Reservado para evolución futura)* Encargado de compilar y optimizar la memoria institucional.

---

## 10. Estado de Madurez de la Organización

| Área | Nivel de Madurez | Descripción Breve |
|---|---|---|
| **Estrategia (Producto / Negocio)** | 🟢 Muy Alto | Manifesto, Visión y Modelos Comerciales institucionalizados. |
| **Arquitectura** | 🟢 Muy Alto | Patrones MVC estrictos, ADRs respetados y framework protegido. |
| **Framework Core** | 🟢 Alto | Transaccional, ligero y seguro (CSRF, Tipado). |
| **Documentación** | 🟢 Muy Alto | Memoria organizacional indexada y jerarquizada. |
| **Calidad (QA)** | 🟡 Medio-Alto | Gates operativos implementados, checklists en uso. |
| **AI Software Factory** | 🟢 Avanzado | Roles delegados exitosamente a agentes IA independientes. |
| **UX / UI** | 🟢 Alto | BEM CSS escalable, directrices de usabilidad claras. |

---

## 11. Glosario Fundamental

- **Épica:** Agrupador macro de funcionalidades (Ej. Épica 05: Atención en Terreno).
- **Slice (Vertical Slice):** La porción más pequeña, completa y entregable de código funcional (Desde BD hasta Vista).
- **ADR (Architecture Decision Record):** Documento inmutable que explica el "por qué" de una decisión técnica crítica.
- **Core:** El núcleo de carpetas (`/core`) que orquesta el HTTP, Router y Sesiones.
- **MVP (Minimum Viable Product):** El alcance mínimo pactado para lanzar VitaHome al mercado sin deuda técnica.
- **Office / Mobile:** Office = Panel Administrativo Web; Mobile = App de Pacientes/Doctores.
- **Snapshot Operativo:** Captura estática y eficiente del estado actual de una entidad (evitando cálculos pesados en frontend).

---

## 12. Referencias Cruzadas Maestras

| Documento Core | Ubicación | Responsabilidad | Nivel |
|---|---|---|---|
| **Manifesto Institucional** | `docs/product/MANIFESTO.md` | ADN de la Organización | 1 (Máximo) |
| **Visión Estratégica** | `docs/product/VISION_2.0.md` | Brújula del Producto | 1 |
| **Pitch Deck Comercial** | `docs/business/PITCH_DECK_MASTER.md` | Estrategia Comercial | 2 |
| **Estado del Proyecto** | `PROJECT_STATUS.md` | Seguimiento SDLC (PMO) | 2 |
| **Bitácora de Cambios** | `CHANGELOG.md` | Trazabilidad de Versiones | 2 |
| **Integration Gate** | `docs/process/INTEGRATION_GATE.md` | Aseguramiento Técnico QA | 3 |
| **Políticas del Core** | `docs/core/CORE_FRAMEWORK_POLICY.md`| Reglas de Framework | 4 |

---

## 13. Declaración Final

> El **PRODUCT_BIBLE** representa la piedra angular del conocimiento de VitaHome. Toda nueva documentación, regla técnica, decisión comercial o requerimiento de código **deberá obligatoriamente someterse, alinearse y referenciarse** dentro de esta jerarquía maestra. Su existencia garantiza que, sin importar quién entre al equipo o qué agente IA procese el código, la visión y calidad de VitaHome permanecerán inalterables.
