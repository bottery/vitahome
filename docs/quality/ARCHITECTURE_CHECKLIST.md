# 📋 Checklist de Arquitectura (Obligatorio por Slice)

Este checklist debe ser completado antes de someter cualquier Slice a certificación.

| Criterio | Sí | No | N/A | Observaciones |
|----------|:---:|:---:|:---:|---------------|
| **Patrón MVC respetado** (Separación clara de responsabilidades) | [ ] | [ ] | [ ] | |
| **Controllers delgados** (Solo orquestan, sin reglas de negocio) | [ ] | [ ] | [ ] | |
| **Services obligatorios** (Lógica de negocio aislada) | [ ] | [ ] | [ ] | |
| **Models sin lógica** (Solo acceso a datos y mapeo) | [ ] | [ ] | [ ] | |
| **BusinessConstants utilizadas** (Sin "magic numbers/strings") | [ ] | [ ] | [ ] | |
| **Session oficial** (`Session::` en lugar de `$_SESSION`) | [ ] | [ ] | [ ] | |
| **Request oficial** (`Request::` en lugar de `$_POST/$_GET`) | [ ] | [ ] | [ ] | |
| **Response oficial** (`Response::` usado para salidas/redirects) | [ ] | [ ] | [ ] | |
| **CSRF oficial** (Validación obligatoria en mutaciones) | [ ] | [ ] | [ ] | |
| **Middleware oficial** (Autenticación y roles en rutas) | [ ] | [ ] | [ ] | |
| **Auditoría** (Trazabilidad en mutaciones sensibles) | [ ] | [ ] | [ ] | |
| **Transacciones** (ACID para múltiples operaciones DB dependientes) | [ ] | [ ] | [ ] | |
| **Manejo de excepciones** (Bloques try-catch adecuados) | [ ] | [ ] | [ ] | |
| **Tipado estricto** (`declare(strict_types=1);` y tipos explícitos) | [ ] | [ ] | [ ] | |
| **PSR-12** (Estándares de codificación respetados) | [ ] | [ ] | [ ] | |

**Certificación:**
- [ ] Desarrollador: ______________
- [ ] Revisor/QA: ______________
- [ ] Fecha: ______________
