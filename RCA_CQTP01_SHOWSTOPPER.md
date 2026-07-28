# ROOT CAUSE ANALYSIS — CQTP-01 SHOWSTOPPER

## 1. Evidencia Objetiva y Causa Raíz

**Causa Raíz Principal:** 
Fallo crítico de integración por desalineación de contratos (Contract Breach) entre las capas de Base de Datos, Modelo, Servicio, Controlador y Rutas. El desarrollo del Backend se ejecutó completamente desconectado del esquema SQL oficial del DBA, y existen dos versiones de controladores que colisionan en el enrutamiento.

## 2. Análisis por Capas

### A. Base de Datos vs Modelo
- **Tabla Oficial (DBA):** La migración `004_epic07_calidad_icv.sql` crea tres tablas normalizadas: `encuestas`, `preguntas_encuesta`, `respuestas_encuesta`.
- **Tabla Implementada (Backend):** El modelo `EncuestaCalidadModel.php` apunta a una única tabla inexistente llamada `encuestas_satisfaccion`.
- **Veredicto:** El modelo fallará inmediatamente (SQL Error: Table not found). Falta de acatamiento al diagrama Entidad-Relación oficial definido por el DBA.

### B. Controller vs Service
- **Servicio (`CalidadService.php`):** Define los métodos `generarEncuestaPendiente()`, `registrarRespuesta()`, `getPendientesPorPaciente()`.
- **Controlador Enrutado (`CalidadController.php`):** Invoca métodos que **NO EXISTEN** en el servicio (`getPreguntas()`, `getEncuestasPendientes()`, `responderEncuesta()`).
- **Controlador Fantasma (`EncuestaCalidadController.php`):** Este controlador sí invoca los métodos correctos del servicio (`registrarRespuesta()`), pero ha quedado huérfano.
- **Veredicto:** Violación de la firma de contratos. `CalidadController` generará un *Fatal Error* de PHP (Call to undefined method) al ser invocado.

### C. Routes
- **Rutas (`routes.php`):** Se enrutaron los endpoints de Calidad (`/paciente/calidad/*`) hacia el controlador roto (`CalidadController`).
- **Consistencia de Idioma:** Las rutas y los redireccionamientos en los controladores usan el prefijo en español `paciente/` de forma consistente. No hay colisión semántica con un supuesto prefijo `patient/`.
- **Veredicto:** Mala vinculación del Router. Se conectó el controlador equivocado.

## 3. Impacto y Componentes Afectados
- **Impacto:** Sistema inoperable (Showstopper 100%). Genera Error 500 por múltiples vías: métodos no encontrados en la capa de lógica y tablas inexistentes en la capa de datos.
- **Componentes Afectados:**
  - `config/routes.php`
  - `app/controllers/CalidadController.php`
  - `app/controllers/EncuestaCalidadController.php`
  - `app/models/EncuestaCalidadModel.php`
  - `app/services/CalidadService.php`

## 4. Análisis Documental y de Integration Gate
- **Desviación de Documentación:** El Backend implementó un flujo simplificado (tabla única) apartándose unilateralmente del diseño arquitectónico relacional (3 tablas) aprobado en el *Implementation Plan* y el *Discovery*.
- **Falla en el Integration Gate:** El agente *QA Architecture* falló en validar (cross-check) las dependencias de los nombres de métodos entre *Service* y *Controller*, y de los nombres de tablas entre *SQL* y *Models*. El sistema avanzó a *QA Funcional* asumiendo que el código compilaba, revelando la necesidad crítica de añadir análisis estático (ej. PHPStan) o *Smoke Tests* automatizados en los Quality Gates.

## 5. Plan de Corrección (Recommended Hotfix Order)
Se requiere una refactorización estructural. El orden obligatorio de ejecución para solucionar el bloqueo es:

1. **Refactorización del Modelo (`HOTFIX_CQTP_01`):** Reescribir `EncuestaCalidadModel.php` para que realice los `INSERT`, `UPDATE` y `SELECT` sobre las tablas correctas (`encuestas`, `preguntas_encuesta`, `respuestas_encuesta`) como dicta la migración `004_epic07_calidad_icv.sql`.
2. **Alineación del Servicio (`HOTFIX_CQTP_02`):** Ajustar `CalidadService.php` para que consuma el modelo actualizado y soporte la lógica de múltiples preguntas/respuestas.
3. **Consolidación de Controladores (`HOTFIX_CQTP_03`):** 
   - Eliminar el controlador redundante `EncuestaCalidadController.php`. 
   - Unificar la lógica en `CalidadController.php` asegurando que invoque exclusivamente los métodos públicos expuestos por el Servicio.
4. **Enrutamiento (`HOTFIX_CQTP_04`):** Verificar que `routes.php` apunte a los métodos finales validados de `CalidadController`.
