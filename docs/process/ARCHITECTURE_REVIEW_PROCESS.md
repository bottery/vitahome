# 🔍 Proceso de Revisión de Arquitectura (Gate 6)

Este documento instruye cómo evaluar la higiene arquitectónica del código desarrollado por Backend, garantizando el cumplimiento estricto del Framework Core y las directrices de negocio.

## Qué se revisará

### 1. MVC estricto
- **Vistas:** No ejecutan base de datos bajo ninguna circunstancia.
- **Controladores:** Única función es el puenteo HTTP. Reciben Request, sanitizan variables, invocan Service y envían Response.
- **Servicios:** Concentran las lógicas de negocio transaccionales.
- **Modelos:** Se dedican a interactuar exclusivamente con las consultas preparadas PDO.

### 2. Uso del Framework
- Evaluación imperativa del uso de Fachadas Core (`Request`, `Response`, `Session`, `Auth`, `CSRF`).
- **Rechazo automático:** Uso de `$_GET`, `$_POST`, `$_SESSION` de forma cruda.

### 3. Business Constants
- Prohibición del uso de *magic numbers* sin contexto. 
- Los ID de estado o identificadores transaccionales deben representarse mediante Constantes estáticas bien nombradas (Ej: `Roles::SUPER_ADMIN`).

### 4. Separación de responsabilidades
- El principio DRY y el SRP se aplican en la capa de servicios. No acoplar funciones auxiliares en controladores que otras capas del sistema pudieran necesitar reutilizar.

### 5. Transacciones Atómicas
- Verificación en código de la presencia de `DB::beginTransaction()`, invocaciones `try/catch` rigurosas, y `DB::commit()` o `DB::rollBack()` para mantener el esquema ACID.

### 6. Auditoría
- Requisito de inmutabilidad: Cualquier transacción sensible deberá invocar asíncronamente el registro en la tabla global de auditoría de seguridad del MVP.
