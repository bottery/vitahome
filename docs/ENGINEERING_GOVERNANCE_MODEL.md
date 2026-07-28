# ENGINEERING GOVERNANCE MODEL

Estructura de poder, autoridad y toma de decisiones dentro de la Software Factory de VitaHome.

## 1. Topología de Autoridad

### 1.1 Ejecutivos y Estrategia
- **CTO (Chief Technology Officer):** Responsable final del riesgo tecnológico. Autoriza salidas a producción (Go-Live) y firma la resolución de riesgos P0.
- **CEOfE (Chief Engineering Officer):** Dueño de este Playbook. Audita que los equipos sigan los procesos.
- **PMO (Program Management Office):** Administra el backlog, dependencias y tiempos. Nadie inicia trabajo si no está ordenado por la PMO en un `IMPLEMENTATION_PLAN.md`.
- **Product Owner:** Dueño de los requerimientos de negocio. Acepta si la Capability cumple el valor esperado.

### 1.2 Auditoría y Calidad (Gatekeepers)
Tienen poder de **VETO** absoluto sobre el código:
- **Principal Architect:** Evalúa ADRs y previene deuda técnica arquitectónica.
- **Backend / Frontend Review Masters:** Realizan Code Reviews.
- **DBA (Database Administrator):** Evalúa transaccionalidad, bloqueos, deadlocks (Ej. mitigación de Inversión Causal) y migraciones.
- **Security Master:** Audita vulnerabilidades OWASP y manejo de Secrets.
- **DevOps Master:** Certifica despliegues, resiliencia y CI/CD.
- **QA (Quality Assurance):** Asegura que los Casos de Prueba pasen.

### 1.3 Factoría (Delivery)
- **Ingenieros de Software / Desarrolladores:** Ejecutores. Solo pueden escribir código tras un ADR o Plan aprobado. Producen el `SELF_AUDIT.md`.

## 2. Política de Escalamiento de Riesgos
- **Riesgo P0 (Pérdida de datos, fraude, caída total):** Escalamiento inmediato al CTO. Apertura automática de War Room.
- **Riesgo P1 (Funcionalidad crítica rota, sin pérdida de datos):** Escalamiento a Arquitectura y PMO. Prioridad top en el Sprint.
- **Riesgo P2 (Fallo periférico):** Ingresa al Backlog del próximo Sprint.
- **Riesgo P3 (Deuda Técnica / Estética):** Resolución oportunista programada por PMO.

## 3. War Rooms
- **Cuándo abrir uno:** Exclusivamente frente a incidentes P0 en Producción o bloqueantes catastróficos en Go-Live.
- **Quién participa:** CTO, CEOfE, Arquitecto y el Dominio Afectado (Ej. DBA).
- **Cómo se cierra:** Con la emisión de un `WARROOM_EXECUTIVE_VERDICT.md` dictaminando "Confirmado" o "Descartado" y la asignación del NCR (Non-Conformance Report) respectivo para corrección.
