# R0.1 — Implementation Report

**Documento:** R01_IMPLEMENTATION.md  
**Estado:** 🟢 Completado y Aplicado en Código  

Este documento certifica la ejecución del *Operational Refactor R0.1* ordenado por el CTO, donde se ha extirpado completamente la selección de profesional del Journey de creación de solicitud del paciente.

## Cambios Aplicados en Código

### 1. Backend (Modelos y Servicios)
- **`app/Models/Tarifa.php`**: Se añadió el nuevo método `getTarifaEstandar(int $especialidadId, int $modalidadId)` que resuelve el valor del servicio cruzando la especialidad y la modalidad contra los profesionales base sin alterar el esquema de Base de Datos.
- **`app/Services/SolicitudService.php`**: 
  - Se modificó `createSolicitud` para forzar la inyección de `profesional_id => null` al registrar el servicio inicial.
  - El motor ahora invoca `getTarifaEstandar` utilizando `especialidad_id`, garantizando que la intencionalidad de pago y la tarifa funcionen perfectamente, incluso sin un profesional preconcebido.

### 2. Validaciones (Reglas de Negocio)
- **`app/Services/SolicitudService.php` (validateInput)**: Se purgó la regla `'profesional_id' => 'required|integer'` del validador. El sistema ya no exige, ni espera, este parámetro por parte del paciente.

### 3. Frontend y Controllers
- **`app/Controllers/SolicitudController.php`**: Se eliminó la inyección del catálogo de `profesionales` a la vista. El controlador ahora sirve los datos estrictamente necesarios (especialidades, modalidades, direcciones, etc.).
- **`views/paciente/solicitar.php`**: Se erradicó a nivel de HTML (Dumb UI) todo el bloque de selección de profesional. El paciente selecciona ahora únicamente Especialidad, Modalidad, Fechas y Motivo.

### 4. Estados y Compatibilidad
- **Coordinador y Asignación:** La capa de `CoordinadorService` ya estaba preparada (vía su método de asignación manual) para sobreescribir un `profesional_id` nulo.
- **BIFM / CQTP / Historia Clínica:** Operan sin impacto, puesto que todos estos procesos (liquidación de pagos y encuestas) se disparan **después** del Cierre Clínico, momento en el cual el servicio indiscutiblemente ya cuenta con un profesional asignado por el Coordinador. La compatibilidad está 100% garantizada.
