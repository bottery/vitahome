# ✅ Checklist del Controlador (Obligatorio previo a QA)

Este checklist debe ser completado por el desarrollador para cada Controlador nuevo o modificado antes de enviarlo al Integration Gate y posteriormente a QA.

## Responsabilidad Estructural
- [ ] El Controlador **no** contiene consultas SQL (ni `PDO` ni query builders).
- [ ] El Controlador **no** tiene lógica de negocio compleja (`if/else` basados en reglas de negocio).
- [ ] El Controlador **no** genera HTML ni asigna clases CSS directamente.
- [ ] El Controlador inicializa y delega las operaciones pesadas exclusivamente a uno o más `Services`.

## Manejo de Datos (I/O)
- [ ] Todo dato proveniente del cliente (POST/GET) es recuperado estrictamente usando la clase `Request`.
- [ ] La validación CSRF está implementada en todas las peticiones de mutación de datos.
- [ ] La redirección o renderizado se hace estrictamente usando los métodos heredados del `BaseController` o la clase `Response`.

## Cumplimiento de Contratos
- [ ] La información devuelta por el Service es pasada a la Vista sin ser alterada, formateada o desestructurada inapropiadamente.
- [ ] **Ninguna** variable reservada del Framework (`data`, `layout`, `view`, `request`, `response`, `session`, `content`) se está enviando a la vista (Conforme a ADR-011).
- [ ] Las claves del array pasado a la Vista siguen la Convención de Nomenclatura (snake_case, descriptivas, plural/singular correcto).

## Manejo de Errores
- [ ] Las llamadas a los Services que mutan datos están envueltas en un bloque `try/catch`.
- [ ] Las Excepciones capturadas se gestionan limpiamente enviando un mensaje Flash (e.g., `Session::setFlash('error', $e->getMessage())`) y redirigiendo, en lugar de mostrar un error 500 fatal al usuario.

---
**Firma del Desarrollador:** _______________________
**Fecha:** _______________________
