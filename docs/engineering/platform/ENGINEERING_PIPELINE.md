# Engineering Pipeline

Este documento describe el flujo de validación secuencial y obligatorio de la Engineering Quality Platform. El pipeline actúa de forma determinista (Top-Down); si una fase falla, las subsiguientes no se ejecutan.

## Flujo de Validación Completo

### Fase 1: Data Verification (Database Validator)
* **Acción:** Escaneo de sentencias SQL en Modelos vs Tablas y Columnas en Migraciones.
* **Hard Fail (Bloqueo):** Si se detecta una consulta a una tabla inexistente.
* **Soft Fail (Advertencia):** Índices redundantes o ausentes según el patrón de consulta.

### Fase 2: Logic Validation (Contract Validator)
* **Acción:** Mapeo de Controladores y llamadas a Servicios/Modelos.
* **Hard Fail (Bloqueo):** Llamadas a métodos no definidos, visibilidad incorrecta (privada), violación de tipado estricto.
* **Soft Fail (Advertencia):** Métodos declarados y nunca utilizados (Dead code).

### Fase 3: Routing Resolution (Route Validator)
* **Acción:** Comprobación del array maestro en `routes.php`.
* **Hard Fail (Bloqueo):** Endpoint apuntando a un Controlador/Método que no superó la Fase 2 o que no existe.
* **Soft Fail (Advertencia):** Middlewares redundantes.

### Fase 4: Presentation Sanity (View Contract Validator)
* **Acción:** Inspección de la inyección de datos desde el Controlador hacia el Template.
* **Hard Fail (Bloqueo):** Uso de variables reservadas (colisiones ADR-011), inyección de objetos prohibidos no escapados (XSS risk).
* **Soft Fail (Advertencia):** Arrays inyectados pero no utilizados en la Vista.

### Fase 5: Integration Scoring (Integration Validator)
* **Acción:** Consolidación de todos los reportes de las fases anteriores.
* **Output:** Generación del reporte `Build Readiness`.
* **Disparador Final:** Si el Score es 100%, se emite el "Green Light" al agente QA Funcional para que inicie sus pruebas E2E.
