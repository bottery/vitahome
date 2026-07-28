# Reporte de Re-Línea Base del MVP (Rebaseline)

**War Room 001**  
**Documento:** MVP_REBASELINE_REPORT.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

Ante el diagnóstico del Architecture Master, la PMO ejecuta un *Project Rebaseline* (Recalibración de Línea Base) para reflejar la realidad operativa y funcional del MVP de VitaHome, eliminando la miopía de proyecto y reclasificando la deuda funcional.

---

## 1. Nueva Taxonomía de Clasificación de Hallazgos
Para evitar la parálisis operativa, todo reporte de QA y arquitectura será clasificado bajo las siguientes etiquetas estrictas:

1. **MVP Pending Implementation:** Funcionalidad crítica prometida en el alcance del MVP 1.0 que genuinamente aún no ha sido codificada. (No es un bug, es una ausencia).
2. **Go Live Blocker:** Fallo técnico crítico, de seguridad o infraestructura (entorno) que rompe el *Golden Path* de código que ya fue escrito. Requiere mitigación inmediata.
3. **Operational Risk:** Funcionalidad que existe y funciona, pero cuyo diseño requiere mucho esfuerzo humano (Ej. liquidaciones en Excel temporalmente). Tolera el paso a producción.
4. **Improvement (Mejora):** Ajustes cosméticos, de UX o features Post-MVP. No detienen el Go-Live.

---

## 2. Reclasificación de los 5 Bloqueadores Actuales

Al contrastar los 5 hallazgos bloqueantes reportados en los últimos simulacros contra el alcance real del producto, la PMO decreta:

- **Bloqueador 1 (Ausencia de Motor de Encuestas / ICV):** 
  - *Estado anterior:* Go Live Blocker.
  - *Nuevo Estado:* **MVP Pending Implementation** (Capability CQTP no desarrollada).
  
- **Bloqueador 2 (Incapacidad de Liquidar y Pagar a Profesionales):**
  - *Estado anterior:* Go Live Blocker.
  - *Nuevo Estado:* **MVP Pending Implementation** (Capability BIFM no desarrollada).

- **Bloqueador 3 (Incapacidad del Paciente de ver el Cierre de su Servicio):**
  - *Estado anterior:* Go Live Blocker.
  - *Nuevo Estado:* **MVP Pending Implementation** (Product Slice: Patient Dashboard no desarrollado).

- **Bloqueador 4 (Expedientes estancados en el módulo del Coordinador):**
  - *Estado anterior:* Go Live Blocker.
  - *Nuevo Estado:* **MVP Pending Implementation** (Product Slice: Admin Closure no desarrollado).

- **Bloqueador 5 (Caídas aleatorias, fallas de persistencia e inconsistencias en Base de Datos Local):**
  - *Estado anterior:* Go Live Blocker.
  - *Nuevo Estado:* **Go Live Blocker** (Causa Raíz: Entornos de desarrollo locales inconsistentes o desincronizados).

---

## 3. Diagnóstico de Hotfixes
De los 5 puntos anteriores, **SOLO EL BLOQUEADOR 5 REQUIERE UN HOTFIX INMEDIATO**. 
Los puntos 1, 2, 3 y 4 no se solucionan con "Hotfixes" porque no son código roto; son ciclos completos de desarrollo de Software que nunca han ocurrido. El equipo técnico debe dejar de intentar parchar vacíos funcionales asumiéndolos como bugs. El Hotfix urgente debe enfocarse exclusivamente en estandarizar el entorno local y asegurar la concurrencia de la BD.

---

## 4. Nuevo Porcentaje Real de Avance del MVP
El reporte anterior ostentaba un **90%** de avance. Al cruzar los Slices E2E reales (Falta Patient App UI, Falta BIFM, Falta CQTP, Falta Cierre Administrativo), el porcentaje estaba inflado por el cumplimiento documental. 

**Porcentaje Ajustado del MVP (Rebaseline): 70%**
- Core, BD y Backend Clínico: 100%
- Frontend (Coordinador y Profesional): 80%
- Frontend (Paciente): 40%
- Motores de Negocio (BIFM / CQTP): 0%
- *Promedio ponderado E2E real: 70% de código liberable.*

---

## 5. Plan para la Operación Cero
La Operación Cero (Simulacro Final) queda **formalmente suspendida** hasta que la bolsa de *MVP Pending Implementations* llegue a cero. Intentar ejecutar la Operación Cero hoy resultará invariablemente en fracaso, pues el paciente no tiene cómo llenar la encuesta y el sistema no tiene cómo generar el Ledger. La meta táctica se desplaza de "Testear" a "Construir lo que falta".
