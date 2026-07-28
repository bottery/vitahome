# 🛡️ Lista de Validación QA - Contratos (QA Contract Checklist)

Este checklist es operado por el equipo de **QA Técnico** y sirve como complemento al QA Funcional tradicional. Su propósito exclusivo es auditar que la relación entre capas se mantenga prístina.

## Criterios de Evaluación

### 1. Auditoría de Variables en Vista
- [ ] **Verificación de ADR-011:** Inspeccionar los arreglos de datos enviados a `View::render()`. Garantizar la total ausencia de variables reservadas (`data`, `layout`, `session`, etc.).
- [ ] **Nomenclatura Semántica:** Confirmar que la convención `VIEW_NAMING_CONVENTION.md` se aplique (colecciones en plural, entidades únicas en singular).

### 2. Integridad del Controlador
- [ ] **Pasarela Pura:** Confirmar que el controlador únicamente transfiere los objetos/arrays devueltos por el `Service` sin inyectarles propiedades nuevas (`$item->badge = 'red'`).
- [ ] **Atrapar Errores:** Validar que los errores de validación de negocio sean reportados por el Service (vía Excepciones) y el Controlador los presente amigablemente.

### 3. Evaluación de Retornos del Servicio
- [ ] **Paginación DA-13:** Todo listado administrativo retorna la estructura exacta exigida (`['data' => [], 'pagination' => []]`).
- [ ] **Evitar Mutaciones Parciales:** Comprobar que en operaciones fallidas (simulando una falla de BD) el Controller no intente parcializar el error armando arrays sucios como `['status' => 'error']`.

## Acción ante Incumplimientos
Cualquier desviación en estos puntos constituye una **Deuda Técnica Crítica** que invalida la funcionalidad (incluso si visualmente en el navegador aparenta funcionar). El ticket debe ser reasignado a desarrollo indicando el fallo de contrato.
