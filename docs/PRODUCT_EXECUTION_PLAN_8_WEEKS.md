# PRODUCT EXECUTION PLAN (8 WEEKS TO LAUNCH)

Asignación rígida de desarrollo. 5 Devs, 1 Designer, 1 QA. Nada más.

## Semana 1 y 2: El Tubo de Oxígeno (Flujo Financiero)
*El producto no existe si no cobra.*
- **Diseño (W1):** Flujo de Checkout en UI.
- **Backend (W1-W2):** Integrar SDK de Stripe (Tokenización y pre-auth). Modificar la máquina de estados (PAM) para rechazar cualquier cita sin un Token de pago válido.
- **QA (W2):** Testing con tarjetas de prueba. Escenarios de fondos insuficientes.

## Semana 3 y 4: Vida o Muerte (Triage y No-Show)
*El producto fracasa si mata a alguien o si quiebra al doctor.*
- **Frontend (W3):** Modal Intersticial de Red Flags antes del Checkout.
- **Backend (W3):** Bloqueo de creación de solicitud si falla el Red Flag (Redirección al 123). 
- **Frontend/Backend (W4):** Botón "Reportar No-Show" en el perfil del profesional. Captura el pago ($15) a través del token retenido en la Semana 2 y cierra el PAM.
- **QA (W4):** Testing de Triage y Cancelaciones.

## Semana 5 y 6: Radiodifusión (Auto-Dispatch)
*Destruyendo el cuello de botella del Coordinador.*
- **Backend (W5):** Script de geolocalización (Haversine simple sobre base de datos MySQL de ubicaciones de médicos). Endpoint para emitir la solicitud (Broadcast).
- **Frontend (W5):** Switch "Disponible/Ocupado" para el médico. 
- **Frontend (W6):** UI para que el médico reciba la notificación "Nueva Solicitud" y botón de Aceptar (First-come, first-served).
- **QA (W6):** Testing de concurrencia. (NCR0001 nos salva aquí para que 2 médicos no tomen la misma cita).

## Semana 7: Hardening de Infraestructura (CTO)
- **DevOps (W7):** Depuración de Secrets en código fuente. Script automatizado de Backups.
- **Backend (W7):** Implementación de `localStorage` fallback (offline sync HC).
- **Designer/QA (W7):** Refinamiento de copies y revisión de UX E2E.

## Semana 8: Go-Live
- **Días 1-3 (W8):** Regresión completa de sistema E2E por QA.
- **Días 4-5 (W8):** Soft-launch (Family & Friends / 10 pacientes). Despliegue oficial.
