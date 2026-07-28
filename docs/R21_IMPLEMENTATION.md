# R2.1 — Implementation Report

**Documento:** R21_IMPLEMENTATION.md  
**Estado:** 🟢 Completado y Aplicado en Código  

Este documento certifica la implementación oficial del inicio de atención domiciliaria por el Profesional (SPRINT R2.1), operando bajo el rol de Product Delivery Master.

## Cambios Aplicados en Código y Arquitectura

### 1. Backend (Controllers y Services)
- **`app/Models/Atencion.php`**: Se incluyó el método `iniciarContexto($solicitudId, $profesionalId)` que inserta un registro vacío en la tabla `atenciones`, inicializando oficialmente el registro clínico con el estado *En Curso* y la fecha actual, funcionando como un "Placeholder Funcional" para futuras iteraciones de la Historia Clínica.
- **`app/Services/ProfesionalService.php`**: 
  - Se modificó `iniciarAtencion` para invocar a `AtencionModel` y persistir el ID de la atención.
  - La transacción sigue validando de forma rigurosa que la asignación pertenezca al profesional y valida la concurrencia (no tener otra atención iniciada en paralelo).
  - El estado de la solicitud cambia formalmente a *En Curso* (Estado 7) y se registra el log respectivo en auditoría.
- **`app/Controllers/ProfesionalController.php`**: 
  - Se configuró la redirección POST en `postIniciar()` apuntando a una nueva ruta de la historia clínica.
  - Se creó el método `historiaClinica()` como punto de entrada temporal.

### 2. Frontend (Dumb UI)
- **`views/profesional/detalle.php`**: El botón *placeholder* en Javascript fue sustituido por un formulario POST seguro que solicita confirmación expresa del profesional antes de arrancar el tiempo.
- **`views/profesional/historia_clinica.php`**: Creada como una vista de *Placeholder*, advirtiendo de forma prolija al usuario que el módulo clínico de la aplicación se encuentra en desarrollo para futuras verticales, ofreciendo la opción de retorno a la agenda.

### 3. Integraciones y Mantenimiento del Golden Path
- **PAM:** El proceso respeta y consume la asignación blindada en iteraciones anteriores.
- **BIFM y CQTP:** Estas entidades se encuentran completamente pasivas y no han sido disparadas por este método, protegiendo las finanzas de la plataforma. Sólo se activarán tras el **Cierre Clínico** oficial futuro.
