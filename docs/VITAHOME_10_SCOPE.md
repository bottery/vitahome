# VITAHOME 1.0 SCOPE (Minimum Viable Product - Final)

El alcance estricto e innegociable para declarar la versión 1.0 y salir al mercado (Go-Live). Si no está aquí, no se hace.

## 1. Módulos Core Existentes (A preservar)
- **Historia Clínica Draft & Cierre:** Vital para el acto médico.
- **Liquidación BIFM Backend:** El cálculo es bueno. El pago se hará offline (tesorería vía portal bancario) temporalmente.
- **PAM (Máquina de Estados):** Es la columna vertebral, se queda.

## 2. Nuevas Integraciones (A construir inmediatamente)
- **Checkout Gateway:** Pantalla final del paciente integrando Stripe Elements o Wompi Widget. Incluye Tokenización (Pre-auth) de $50 USD.
- **Filtro Red Flags (Triage Liviano):** Formulario de 3 preguntas de Sí/No. Si alguna es Sí -> Modal de "Llame al 123" y abortar solicitud.
- **Auto-Dispatch Liviano:** Broadcast. En lugar de una UI donde el coordinador elige un ID de doctor, un script busca los 10 doctores en radio de 10km, estado `disponible`, y les cambia su estado de UI a "Nueva solicitud disponible". El primero que le da click al botón, se le asigna en BD y se le oculta a los demás.
- **Toggle "Disponible / Ocupado" para el Médico:** Un switch simple en el Header. Si está off, el Auto-Dispatch lo ignora.
- **Botón "Paciente No Responde":** Activable por el médico a 50 metros del destino tras 10 minutos de espera. Cierra el estado de la cita, cobra $15 USD de la tarjeta retenida, libera al médico.

## 3. Resoluciones Obligatorias
- **Seguridad y Backups:** El CTO no nos dejará salir a producción sin resolver los Hardcoded Secrets y la política de DRP. Esto debe ejecutarse.
