# R2.4 — Implementation Report

**Documento:** R24_IMPLEMENTATION.md  
**Estado:** 🟢 Completado y Aplicado en Código  

Este documento certifica la integración oficial del submódulo de Liquidaciones Financieras (BIFM) utilizando una arquitectura orientada a eventos para desacoplarlo del módulo clínico (MCAI).

## Cambios Aplicados en Código y Arquitectura

### 1. `Core/EventBus.php`
- Se creó una clase estática ligera `EventBus` que implementa un patrón observador mínimo (Pub/Sub sincrónico) para cumplir con el desacoplamiento MVP sin depender de daemons externos (ej. RabbitMQ/Redis).

### 2. `Core/App.php` y `app/events.php`
- En la etapa de inicialización (`boot()`) del Core, se incluyó un cargador que mapea los *Listeners* al inicio del ciclo de vida.
- Se creó el archivo maestro `app/events.php` que registra el listener para `ClinicalClosed`.

### 3. `app/Services/ProfesionalService.php`
- Se descomentó la directiva de despacho del evento: `\Core\EventBus::dispatch('ClinicalClosed', ['atencion_id' => $atencionId]);` garantizando que la emisión siga condicionada a la supervivencia del Commit transaccional clínico.

### 4. Integración BIFM (`app/events.php`)
- El listener del evento captura el ID de la atención, lee el Snapshot Financiero inmutable alojado en la base de datos (Regla FI-007: `tarifa_publica`, `honorario_profesional`, `margen_vitahome`) y desencadena de forma aislada la clase `LiquidationService`.
- Se atrapan las excepciones para asegurar que una falla en la generación del Ledger Financiero no destruya el Front Controller (Dumb UI) ni contamine la respuesta enviada al Profesional, manteniendo la estabilidad del Journey.

### Reglas de Exclusión Respetadas
- **CQTP (Calidad):** Completamente aislado. No hay despachos de eventos para encuestas en este Sprint.
- **Transacciones Reales:** Se utilizaron únicamente los modelos locales (Ledger/Liquidacion) prescindiendo de pasarelas de pago externas (Wompi, Stripe).
