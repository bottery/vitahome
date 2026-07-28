# 🚧 Quality Gates (VitaHome MVP)

Los *Quality Gates* son puntos de control inquebrantables. Un requerimiento no puede avanzar a la siguiente etapa de gobierno si no supera su Gate correspondiente.

## Gate 1: Discovery Aprobado
- **Objetivo:** Certificar que el problema y el alcance del requerimiento han sido perfectamente comprendidos.
- **Responsable:** CTO / Arquitecto.
- **Criterio de Aprobación:** Documento de Discovery generado respondiendo a todos los casos de uso esperados y riesgos funcionales.
- **Criterio de Rechazo:** Discovery ambiguo que altera el alcance original del MVP.

## Gate 2: Business Policy Aprobada
- **Objetivo:** Asegurar que las reglas de dominio están solidificadas.
- **Responsable:** CTO.
- **Criterio de Aprobación:** Documento oficial de política de negocio congelado.
- **Criterio de Rechazo:** Contradicciones lógicas con otras políticas (ej. Single Encounter vs Concurrencia).

## Gate 3: Architecture Aprobada
- **Objetivo:** Garantizar que los modelos de BD y la UX no entran en conflicto.
- **Responsable:** Arquitecto.
- **Criterio de Aprobación:** Tablas, UX y endpoints estructurados en documentación.
- **Criterio de Rechazo:** Alteración injustificada de la arquitectura MVC.

## Gate 4: Implementation Plan Aprobado
- **Objetivo:** Alinear al equipo sobre CÓMO se va a construir el requerimiento.
- **Responsable:** CTO.
- **Criterio de Aprobación:** Tareas estructuradas explícitas, mitigaciones a los riesgos planteados, directivas de seguridad incorporadas.
- **Criterio de Rechazo:** Omisión de directrices críticas o falta de detalle arquitectónico.

## Gate 5: Backend Terminado
- **Objetivo:** Validar la escritura de código.
- **Responsable:** Desarrollador Backend.
- **Criterio de Aprobación:** Código en rama principal, cumplimiento total de los tickets descritos en el Task Plan.
- **Criterio de Rechazo:** Código que arroja errores fatales o no sigue las especificaciones.

## Gate 6: Architecture Review Aprobada
- **Objetivo:** Asegurar la higiene del código y el uso obligatorio del Framework Core.
- **Responsable:** Arquitecto.
- **Criterio de Aprobación:** Cero lógica de negocio en controladores, uso de Modelos y Middlewares correctos.
- **Criterio de Rechazo:** Violación del patrón MVC o inyecciones XSS descubiertas en código.

## Gate 7: QA Funcional Aprobado
- **Objetivo:** Validar la experiencia y comportamiento del sistema.
- **Responsable:** QA Funcional.
- **Criterio de Aprobación:** Los casos de uso positivos y negativos están conformes al Discovery.
- **Criterio de Rechazo:** Fallos en la interfaz o comportamientos erráticos ante el input del usuario.

## Gate 8: QA Arquitectura Aprobado
- **Objetivo:** Blindar la solución.
- **Responsable:** QA / Arquitecto.
- **Criterio de Aprobación:** Controles de concurrencia (`FOR UPDATE`) operando, intentos de escalada de roles bloqueados.
- **Criterio de Rechazo:** Brechas IDOR o fallos críticos de sesión.

## Gate 9: PMO Sincronizado
- **Objetivo:** Actualizar los repositorios de información administrativa oficial.
- **Responsable:** PMO.
- **Criterio de Aprobación:** Documentación maestra actualizada.
- **Criterio de Rechazo:** Desfase entre la documentación y la realidad funcional del repositorio.

## Gate 10: Release Aprobado por CTO
- **Objetivo:** Luz verde a la producción.
- **Responsable:** CTO.
- **Criterio de Aprobación:** Todos los gates anteriores marcados como resueltos y firmados en changelogs.
- **Criterio de Rechazo:** Bugs bloqueantes no resueltos.
