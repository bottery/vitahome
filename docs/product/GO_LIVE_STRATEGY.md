# GO-LIVE STRATEGY

## 1. Estado Actual del Proyecto

*   **Porcentaje real de avance:** 75% hacia el MVP operativo mínimo viable.
*   **Capacidades Completas (Backend & Core):** 
    *   Arquitectura Core MVC estable y libre de frameworks pesados (AI Factory v2.0).
    *   Modelo de datos robusto.
    *   Manejo de estados, sesiones, auditorías y reglas de negocio backend certificadas.
*   **Capacidades Parciales (UX & Producto):**
    *   Arquitectura de la Experiencia del Paciente (15 etapas documentadas).
    *   Product Slices definidos (PS-001 Patient Dashboard, Storyboards).
    *   Operaciones Clínicas estructuradas (VOS-001).
*   **Capacidades Inexistentes (Pendientes para Go-Live):**
    *   Frontend desarrollado (UI/UX aplicadas a código) para Pacientes, Profesionales y Coordinadores.
    *   Integración productiva de Pasarela de Pagos (Retención/Captura de fondos).
    *   Sistemas de comunicación en tiempo real (Push Notifications, Tracking geográfico).

---

## 2. Requerimientos para el Go-Live (Primer Paciente Real)

¿Qué falta exactamente para operar con el primer paciente real y cobrar por el servicio?

### Obligatorio (Must Have - Blocker)
*   **Patient App (PWA):** Flujo de solicitud fluido, ingreso de tarjeta de crédito, visualización del estado (Dashboard PS-001) y recepción de receta médica final.
*   **Professional App:** Recepción de alertas de servicio, botón de aceptación, navegación hacia el paciente (Google Maps intnet), módulo de redacción de Historia Clínica SOAP y emisión de firma de receta.
*   **Operations Hub (Consola):** Capacidad de un Coordinador (humano) de ver solicitudes entrantes, intervenir el triage, despachar médicos y cancelar atenciones problemáticas.
*   **Payments Integration:** Capacidad real de hacer retención de fondos (Hold) en la tarjeta del paciente antes de despachar, y captura del dinero al finalizar.
*   **Legal Compliance:** Aceptación irrefutable del consentimiento informado por parte del paciente antes de la atención.

### Recomendable (Should Have - Fast Follows)
*   Seguimiento en tiempo real con mapa dentro de la app (estilo Uber) para reducir ansiedad.
*   Módulo de encuestas de satisfacción automatizadas post-atención para calibrar el MVP.
*   Mensajería in-app entre Paciente y Profesional/Coordinador.

### Opcional (Nice to Have - Post MVP)
*   Soporte para múltiples pacientes/dependientes bajo la misma cuenta familiar.
*   Facturación electrónica automatizada en tiempo real (al principio puede emitirse en batch manual).
*   Algoritmos dinámicos de pricing según demanda.

---

## 3. Riesgos del Go-Live y Mitigaciones

| Tipo de Riesgo | Identificación | Acción de Mitigación (Producto/Estrategia) |
| :--- | :--- | :--- |
| **Operativo** | Oferta insuficiente de médicos dispuestos a ir a domicilio en horas pico o zonas alejadas. | Subsidio temporal de tarifas (Garantías por hora) para asegurar disponibilidad inicial. Delimitación geográfica estricta en el lanzamiento. |
| **Legal / Médico** | Responsabilidad por error de diagnóstico, negligencia o receta incorrecta. | Validación obligatoria de credenciales médicas en el onboarding de profesionales. Seguros de Responsabilidad Civil. Alerta estricta de "Llamar a Emergencias" en el Triage para excluir casos críticos. |
| **Financiero** | Fraudes transaccionales, tarjetas robadas o contracargos masivos por pacientes insatisfechos. | Uso de tokenización segura con reglas anti-fraude (ej. Stripe Radar). Autorización de fondos *antes* del desplazamiento, pero captura solo *después* del éxito. |
| **Técnico** | Caída de los WebSockets/GPS, dejando al paciente sin información sobre la llegada del médico. | Diseño asíncrono y resiliente: Fallback automático a Polling cada 15 segs. Envío redundante de ETA vía SMS automático. |
| **Comercial** | Alto Costo de Adquisición de Clientes (CAC); el mercado no adopta el servicio por falta de confianza. | Promesa de marca audaz ("Médico en menos de 60 min"). Campañas de branding enfocadas en la humanización ("Conoce a quién entrará a tu casa"). |

---

## 4. Recomendación Final

**Pregunta:** *"Si hoy fueras el Product Manager de VitaHome, ¿qué construirías durante los próximos seis meses y en qué orden?"*

**Respuesta:** Detendría completamente toda exploración tecnológica y me obsesionaría exclusivamente con el **flujo del dinero y la seguridad del servicio**.

**El Orden (Próximos 6 meses):**
1.  **Mes 1: Frontend Transaccional (B2C MVP).** Construiría solo la pantalla de pago y el formulario de síntomas para el paciente, junto con la interfaz del médico para redactar recetas. Sin lujos gráficos, solo robustez técnica.
2.  **Mes 2: Operations Dispatch Hub.** Las inteligencias artificiales y algoritmos de routing pueden fallar. Construiría un panel de control poderoso para que un Coordinador humano pueda manejar cualquier caso a mano. Esto asegura que ningún paciente sufra por un error del algoritmo en la fase temprana.
3.  **Mes 3: Dry-Run (Piloto Cerrado).** No programaría nada nuevo. Ejecutaríamos atenciones reales con médicos contratados y pacientes amigos (Friends & Family). Ajustaría los umbrales de tiempos (ETAs) y la fricción de la pasarela de pagos.
4.  **Mes 4: Soft Launch Barranquilla (Zonas Premium).** Lanzamiento público pero restringido geográficamente (ej. Estratos 4, 5, 6). Validaríamos si la promesa "Premium Home Healthcare" tiene Product-Market Fit.
5.  **Mes 5: Fidelización y Feedback.** Construcción rápida de módulos de retención: Encuestas automatizadas, recordatorios para controles médicos, y cupones de referidos.
6.  **Mes 6: Optimización de Dispatch.** Habiendo acumulado datos reales, recién aquí integraría enrutamiento predictivo y algoritmos para reducir el costo logístico de los médicos y mejorar el margen de ganancia.

**Justificación:** En HealthTech B2C, la confianza se destruye en el primer error operativo. Si el mapa en la app falla, el paciente se frustra; si el médico no llega, el paciente se asusta; si el pago se duplica, el paciente demanda. Los primeros 6 meses no son para construir un "Ecosistema 2027", son para demostrar irrevocablemente que VitaHome puede mandar a un excelente médico a una casa y generar un pago de forma transparente y legal. Todo lo demás (Expansión, IA clínica avanzada, B2B) depende de que este núcleo sea infalible.
