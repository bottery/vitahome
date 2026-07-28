# CHANGE MANAGEMENT POLICY

Política formal de administración de cambios para la plataforma VitaHome. Rige la adición, modificación, retiro o re-priorización de Capacidades de Negocio (Capabilities).

## 1. Introducción de Nuevas Capabilities
- Todo nuevo requerimiento (Ej. "Necesitamos una pantalla de cupones de descuento") nace obligatoriamente en el `CAPABILITY_CATALOG.md` en estado `IDEA` (Nivel 0).
- La PMO debe evaluar la Capability utilizando la `EXECUTIVE_PRIORITY_MATRIX.md` (Clínico, Operativo, Financiero, Riesgo, Complejidad).
- Si alcanza el puntaje, se asigna a un Release (Ej. Release 1.2). Ingeniería NO debe escribir código ni levantar ramas hasta que la Capability figure oficialmente en un `IMPLEMENTATION_PLAN.md`.

## 2. Retiro de Capabilities (Sunset / Deprecation)
- Si una capacidad existente (Ej. Asignación Manual) será reemplazada por una nueva (Auto-Dispatch), la antigua pasa a estado `DEPRECATED`.
- No se borra inmediatamente. Se mantiene activa como "Fallback" durante 1 ciclo completo de Release para garantizar continuidad en caso de Rollback.

## 3. Cambios de Prioridad (Reprioritization)
- Unidades de negocio (Médica, Operativa, Financiera) pueden solicitar acelerar una Capability justificando mediante un "Caso de Negocio de Emergencia".
- La repriorización debe ser un "Zero-Sum Game". Si la PMO sube una capacidad a la Release 1.0, obligatoriamente debe bajar otra de valor equivalente hacia la Release 1.1 para proteger la capacidad de la Software Factory.

## 4. Congelamiento de Cambios (Code Freeze)
- 48 horas antes de una Release planificada, se decreta Code Freeze.
- Todo PR o requerimiento nuevo (incluso si es un fix no crítico) será rechazado automáticamente y desplazado a la siguiente iteración. Solo se permiten mitigaciones P0 en producción.
