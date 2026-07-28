# CTA_FINDING_004_VERIFICATION

## Dictamen
DESCARTADO

---

## Evidencia Técnica

### 1. Dashboard del Paciente (`views/paciente/dashboard/index.php`)
- **Implementación:** Contiene un script con `setInterval` que invoca `fetch('api/paciente/dashboard/status')`.
- **Frecuencia Condicional:** El polling de fondo opera cada 15 segundos (15000ms) únicamente si el estado de atención es `en_camino`. Para el resto de estados activos, opera cada 60 segundos. Si no hay atención activa, PHP no renderiza el script (0 solicitudes).
- **Prevención de Recarga:** Implementa "Smart Polling". El frontend captura un `hash` de estado desde el JSON del backend. `window.location.reload()` se dispara **únicamente** si detecta que el `hash` ha mutado (`if (data.hash !== lastHash)`). No hay recargas ciegas.

### 2. Dashboard del Coordinador (`views/coordinador/dashboard.php`)
- **Implementación:** Renderizado Server-Side Rendering (SSR) puro mediante la variable inyectada `$metrics`.
- **Comportamiento:** Ausencia absoluta de `setInterval`, `setTimeout`, llamadas AJAX de fondo o etiquetas `<meta http-equiv="refresh">`. La vista es estática.

### 3. Dashboard del Profesional (`views/profesional/agenda.php`)
- **Implementación:** Renderizado SSR estático que itera sobre la variable `$agenda` separando citas de 'Hoy' y 'Próximos'.
- **Comportamiento:** Ausencia de scripts de recarga en background o polling de agenda.

---

## Respuestas a las Validaciones

**¿Existe un abuso de recargas?**
No. El único dashboard con re-cargas es el del Paciente y está protegido por un comparador criptográfico/hash de estado. 

**¿Cuántas solicitudes genera?**
* **Paciente:** Máximo 4 peticiones `fetch` (silenciosas) por minuto exclusivamente durante el estado crítico de viaje (`en_camino`). 1 petición por minuto en otros estados. 0 si no hay atención.
* **Coordinador y Profesional:** 0 peticiones automáticas.

**¿Cuál es el impacto real?**
El impacto en red es ínfimo (un payload JSON minúsculo). El navegador no sufre bloqueos de renderizado y el backend soporta trivialmente 4 req/min por paciente activo.

**¿Es aceptable para un MVP?**
Completamente aceptable. El patrón de "Short-Polling con verificación de Hash" es el estándar de la industria para arquitecturas MVP en PHP/Monolitos, garantizando sincronía sin la enorme sobrecarga de infraestructura requerida por WebSockets/SSE.

**¿Existe degradación perceptible?**
Ninguna. La UX móvil es fluida. El paciente no sufre parpadeos de interfaz (*flickering*) ya que el `window.location.reload()` solo es invocado en el instante exacto en que la operación cambia de estado (ej: el médico marca su llegada al domicilio), momento en el cual una recarga completa es, de hecho, la respuesta visual correcta.
