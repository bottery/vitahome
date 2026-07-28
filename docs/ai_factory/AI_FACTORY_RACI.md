# 📊 Matriz RACI de la AI Factory

**Estado:** 🟢 AUTORIZADO POR CTO

Matriz de responsabilidades oficial para el flujo de vida del desarrollo.
*(R: Responsible / A: Accountable / C: Consulted / I: Informed)*

| Proceso / Gate | PMO | Arquitecto | Dev Backend | Dev Frontend | DBA | QA Arq | QA Func | CTO (Humano) |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **Ideación / Roadmap** | R | C | I | I | I | I | I | A |
| **Gate 1: Discovery** | R | C | I | I | I | I | C | A |
| **Gate 2: Architecture** | C | R | I | I | C | C | I | A |
| **Estructura DB** | I | A | I | I | R | I | I | I |
| **Desarrollo Lógica** | I | A | R | C | I | I | I | I |
| **Desarrollo Interfaz** | I | A | C | R | I | I | I | I |
| **Gate 3: Integration** | I | A | C | C | I | R | I | I |
| **Gate 4: Functional QA** | C | I | I | I | I | C | R | A |
| **Manejo de Hotfixes** | C | A | R | R | C | R | R | I |
| **Gate 5: Release** | R | A | I | I | I | I | I | A |
| **Documentación Core** | A | R | C | C | C | I | I | I |

---
**Notas de la Matriz:**
- **CTO:** Es siempre el Accountable (A) final en los puntos críticos de salto hacia producción o diseño de arquitectura.
- **Arquitecto:** Es el Accountable (A) durante toda la fase de desarrollo e integración, asegurando que los developers respeten su diseño.
- **PMO:** Es el Accountable (A) de que el alcance no se desvíe en el Discovery y de consolidar el Release final.
