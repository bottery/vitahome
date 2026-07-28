# 🏗️ Guía de QA Arquitectura

Este documento define las funciones, responsabilidades y criterios para el rol de **QA Arquitectura**. Este rol no evalúa el flujo funcional de UI, sino la integridad estructural y técnica del entregable.

## 1. Qué debe revisar
El QA Arquitectura inspecciona el código fuente bajo los siguientes ejes:
- **Cumplimiento Estructural:** Que no existan atajos que salten las capas MVC.
- **Seguridad y Framework:** Que el código haga uso del Core (Session, Request, Response, Middleware) y no implemente soluciones ad-hoc.
- **Trazabilidad:** Que toda transacción crítica deje huella (Auditoría).
- **Integridad de Datos:** Uso correcto de transacciones y tipos estables.
- **Acoplamiento:** Evaluando que los componentes no estén fuertemente ligados a detalles de implementación externos no autorizados.

## 2. Qué constituye un defecto crítico
Un defecto es clasificado como **Crítico** si compromete la integridad del sistema:
- Ejecución de consultas SQL directas o concatenadas exponiendo a SQL Injection.
- Ausencia de validación de tokens CSRF en acciones de mutación.
- Lógica de negocio (como cálculos de tarifas, validaciones de reglas congeladas) escrita en el Controlador o Vista.
- Uso de `$_SESSION`, `$_GET`, `$_POST` directamente sin pasar por el Core.
- Modificación del `core/` sin aprobación previa de la Arquitectura.
- Fugas de información sensible en los logs o excepciones.

## 3. Qué constituye deuda técnica
La deuda técnica son imperfecciones que no rompen el sistema, pero degradan su mantenibilidad:
- Falta de tipado estricto en nuevos archivos.
- Clases que acumulan responsabilidades pero no presentan riesgos inminentes de seguridad.
- Métodos demasiado largos o falta de constantes de negocio formales (uso de cadenas quemadas).
- Nombres de métodos confusos o falta de comentarios en algoritmos complejos.
- Código no alineado completamente a PSR-12 (identación, llaves).

## 4. Cuándo bloquear una certificación
La certificación del Slice **SE BLOQUEA** de forma inmediata cuando:
- Existe al menos **un (1) defecto crítico**.
- La funcionalidad requerida no interactúa a través de los Middleware correspondientes.
- No se respeta la política de Base de Datos (ausencia de Prepared Statements, fallas en ACID).
- El Checklist de Arquitectura (`ARCHITECTURE_CHECKLIST.md`) no fue completado por el desarrollador.
- La cantidad de Deuda Técnica es inaceptablemente alta (más de 5 incidencias documentadas en una sola revisión).

## 5. Cuándo permitir un Hotfix
Se permite la aprobación condicional y posterior parcheo (Hotfix) en las siguientes circunstancias:
- El defecto encontrado clasifica como **Deuda Técnica** y no presenta un riesgo de seguridad o integridad de datos.
- El problema es cosmético a nivel de código (formateo, naming menor) pero el sistema opera funcional y estructurado.
- El Product Owner autoriza el paso a producción asumiendo el riesgo técnico menor, comprometiendo al equipo a resolver el Hotfix en el siguiente ciclo.
- Durante emergencias de producción donde un bloqueo arquitectónico menor detiene una función core inoperante (en este caso el Hotfix arquitectónico se realiza post-despliegue del Hotfix funcional).
