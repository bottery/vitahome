# GO LIVE WAR ROOM PLAN — ROOT CAUSE CONSOLIDATION

**Fecha:** 2026-07-02
**Rol Ejecutor:** Architecture Master
**Contexto:** Consolidación táctica de 5 *Go Live Blockers*, 2 *Operational Risks* y 1 *Improvement*.

---

## 1. Análisis de Causa Raíz (Root Cause Consolidation)

Tras cruzar los vectores de falla de los 5 bloqueadores, se diagnostica:
- **Causas Raíz Comunes:** 
  1. **Asimetría de Capas:** El Backend ha sido altamente arquitectado (Modelos, Contratos, Servicios CQTP/BIFM), pero existe un déficit del 100% en la capa de Interfaz (Vistas UI, Vanilla JS, PWA) que ocasiona los **Blockers 1 y 3**. 
  2. **Ausencia de Entorno Base:** El desarrollo está frenado operacionalmente (Riesgo 6) por falta de instanciación del esquema SQL local, bloqueando la codificación del **Blocker 2** y **Blocker 4**.

- **¿Puede un único Hotfix resolver varios bloqueadores?:**
  No un Hotfix de código aislado, pero sí **Sprints Fundacionales Comunes**: 
  - Correr la Base de Datos (`schema.sql`) desbloquea simultáneamente a los desarrolladores de Pagos (Blocker 2) y Cierre Clínico (Blocker 4).
  - Desarrollar el *Core Vanilla JS Boilerplate* (Riesgo 7) destraba la UI del Paciente (Blocker 1) y el Panel Administrativo (Blocker 3).

---

## 2. Mapa de Dependencias Arquitectónicas

- **Blocker 1 (PWA B2C)** -> *Depende de:* **Blocker 5** (Textos legales para *Términos y Condiciones*) y **Riesgo 7** (JS Base).
- **Blocker 3 (Operations Hub)** -> *Depende de:* **Blocker 2** (Motor Financiero) y **Blocker 4** (Historia Clínica) para que existan datos que auditar y paneles que renderizar.
- **Blocker 4 (Cierre Clínico)** -> *Depende de:* **Improvement 8** (Crear estructura `storage/` e inmutabilidad de PDFs).
- **Todos los desarrollos técnicos** -> *Dependen de:* **Riesgo 6** (Despliegue local de Base de Datos `schema.sql`).

---

## 3. Matriz de Impacto y Priorización Estratégica

| Bloqueador / Riesgo | Dominio Afectado | Riesgo Financiero/Legal | Prioridad Transaccional |
| :--- | :--- | :--- | :--- |
| **Risk 6 (DB Local)** | Infraestructura Dev | Ninguno (Impide avance) | **Inmediata (0)** |
| **Blocker 5 (Textos Legales)** | Comercial / Legal | Sanciones del regulador | **Extrema (1)** |
| **Blocker 2 (Retención Pagos)**| Core Financiero | Pérdida de dinero (Fraude) | **Extrema (1)** |
| **Blocker 4 (Cierre Clínico)** | Core Clínico | Mala Praxis Médica | **Alta (2)** |
| **Blocker 1 (Frontends PWA)** | Cliente / Médico | Cero tracción operativa | **Alta (2)** |
| **Blocker 3 (Admin Hub)** | Logística Interna | Ceguera Operativa | **Media (3)** |

---

## 4. Orden Oficial de Resolución (Action Pipeline)

Para erradicar los cuellos de botella mediante flujos paralelos, el equipo ejecutará en el siguiente orden:

1. **FASE 0: Fundaciones (Sprint Enablement)**
   - Ejecutar `schema.sql` y Semillas (DBA).
   - Crear directorios `storage/` seguros (Backend).
   - *Desbloquea el trabajo paralelo de todo el equipo IT.*

2. **FASE 1: Invariantes Críticos (Core Backend & Legal)**
   - **Legal/PMO:** Redactar e introducir Textos Legales y Reclutamiento (Blocker 5).
   - **Backend:** Codificar e integrar el Motor BIFM-01 y Pasarela de Pagos (Blocker 2).
   - **Backend:** Desarrollar Motor SOAP PDF Clínico inmutable (Blocker 4).

3. **FASE 2: Capa Cliente (Frontend B2C)**
   - **Frontend:** Construir PWA de Pacientes y Profesionales (Blocker 1), consumiendo los servicios backend recién creados e inyectando los checkboxes legales.

4. **FASE 3: Capa Administrativa (Operaciones)**
   - **Fullstack:** Construir el *Operations Dispatch Hub* (Blocker 3) para brindar visibilidad a la Mesa de Ayuda.

---

## 5. Riesgo Residual post-resolución
- Una vez implementado este plan, el riesgo residual será exclusivamente **Tecnológico Operativo** (Micro-Bugs funcionales en producción temprana), mitigable mediante *Hypercare* de 15 días post Go-Live. No existirán riesgos legales (resueltos en Blocker 4/5) ni de fuga financiera (Blocker 2).

---

## 6. Estrategia de Certificación
Ningún bloqueador se considerará resuelto a menos que pase por un *Quality Gate* dual:
1. **Architecture Review:** Verificación estática de inmutabilidad y transacciones (No *Double Spending*, Zero IDOR).
2. **End-to-End Simulation:** El QA simulará el viaje de un paciente ficticio: Solicitar Cita (PWA) -> Bloquear Fondos (BIFM) -> Atención -> Cierre Clínico (PDF) -> Desbloqueo Pago. Si este flujo E2E fluye ininterrumpido en el Admin Hub, el *GO LIVE* será aprobado oficialmente.
