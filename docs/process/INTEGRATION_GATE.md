# Puerta de Integración (Integration Gate)

El **Integration Gate** es una compuerta de calidad técnica obligatoria que se ejecuta **antes** de que cualquier Vertical Slice sea entregado al equipo de QA Funcional.

## Objetivo
Asegurar que el código cumple con las políticas de ingeniería, contratos de datos y arquitectura del Framework antes de ser probado funcionalmente, evitando que QA invierta tiempo en artefactos estructuralmente defectuosos.

## Responsables
- **Ejecución:** Tech Lead o Arquitecto de Software.
- **Aprobación:** CTO (o delegado oficial).

## Entradas Requeridas (Inputs)
1. Código fuente del Slice completado.
2. `CONTROLLER_CHECKLIST.md` diligenciado por el desarrollador.
3. `ARCHITECTURE_CHECKLIST.md` diligenciado.
4. Pruebas de integración locales superadas.

## Salidas (Outputs)
- **Aprobado:** El código avanza al entorno de Staging/Testing y se notifica a QA.
- **Rechazado:** Se devuelve al desarrollador con el registro de las violaciones al contrato o arquitectura.

## Checklist de Integración

- [ ] **Validación de Contratos:** El flujo `Service -> Controller -> View` respeta la Política de Validación de Contratos.
- [ ] **Convención de Nombres:** Ninguna variable reservada (`data`, `layout`, etc.) ha sido enviada a las vistas (ADR-011).
- [ ] **Estándares de Retorno:** Todos los métodos de los Services cumplen con el `SERVICE_RETURN_STANDARD.md` (e.g., Paginación estandarizada).
- [ ] **Controladores Delgados:** Los controladores no contienen lógicas de negocio, cálculos o accesos directos a BD.
- [ ] **Manejo de Errores:** Las excepciones son lanzadas por los Services y capturadas/manejadas limpiamente en los Controllers.
- [ ] **Seguridad e Inyecciones:** No se detectan accesos directos a `$_POST`/`$_GET` evadiendo la clase `Request`.
