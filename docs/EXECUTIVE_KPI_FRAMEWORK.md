# EXECUTIVE KPI FRAMEWORK

Marco de indicadores clave de rendimiento (KPIs) para medir el éxito objetivo de la ejecución de los programas de la PMO una vez lanzados a producción.

## 1. KPIs Operativos (COO)
- **Time-to-Assign (TTA):** Tiempo transcurrido desde que el paciente paga hasta que un médico acepta.
  - *Meta actual (Humana):* < 15 min.
  - *Meta tras Auto-Dispatch (`C-COO-xxx`):* < 2 min.
- **Ratio Pacientes / Coordinador:** Eficiencia del Headcount.
  - *Meta actual:* 50 a 1.
  - *Meta tras Auto-Dispatch:* 500 a 1.
- **No-Show Rate:** Porcentaje de atenciones abortadas por ausencia del paciente.
  - *Meta tras `C-PRO-010`:* < 5%.

## 2. KPIs Clínicos (CMO)
- **Tasa de Redirección por Triage:** % de solicitudes bloqueadas y redirigidas a urgencias (123).
  - *Impacto esperado de `C-CLI-010`:* Identificar el 100% de Códigos Rojos antes del cobro.
- **Tasa de Alertas de Iatrogenia:** % de formulaciones bloqueadas por cruce de alergias o interacciones.
  - *Medición del éxito de `C-CLI-011`.*
- **Cumplimiento de Cierre Clínico (Compliance):** % de Historias Clínicas firmadas antes de 12 horas.

## 3. KPIs Financieros (CFO)
- **Time-to-Cash (TTC):** Tiempo desde la solicitud hasta el dinero disponible en tesorería.
  - *Meta tras `C-COO-003`:* T+0 (Instantáneo).
- **Fraud Rate:** % de dinero perdido por servicios prestados con comprobantes falsos.
  - *Meta tras `C-COO-003`:* 0%.
- **Revenue Recovery Rate (No-Show):** % de dinero recuperado por penalidades de cancelación.
  - *Impacto esperado de `C-PRO-010`:* Recuperar el 30% del ticket en visitas fallidas.

## 4. KPIs Tecnológicos (CTO)
- **Uptime de Aplicación:** Disponibilidad del servicio. Meta: 99.9%.
- **Offline Sync Success Rate:** % de historias clínicas cacheadas en `localStorage` que llegan exitosamente al servidor.
- **SLA de Recuperación (DRP):** Tiempo real en restaurar la base de datos tras un evento catastrófico. Meta: < 1 hora.
