# FINANCIAL RISK REGISTER

Este registro identifica los riesgos financieros y de liquidez que enfrenta VitaHome operando con el MVP actual (sin las capabilities recomendadas).

## 1. Fraude por Cobros Manuales (Riesgo Alto)
- **Origen:** Dependencia de WhatsApp y comprobantes de transferencia bancaria falsificables.
- **Impacto Financiero:** Despacho de profesionales (generando una obligación de pago o pasivo laboral) sin que el ingreso real haya entrado a caja. Pérdida del 100% del margen más el costo del servicio.
- **Mitigación requerida:** `C-COO-003` (Integración de API Bancaria / Pasarela de Pagos In-App).

## 2. Inflación de OPEX Logístico (Riesgo Crítico)
- **Origen:** Escalabilidad humana lineal. Por cada "N" pacientes diarios, se requiere contratar un nuevo Coordinador Clínico para realizar las asignaciones manuales en el sistema y cruzar llamadas.
- **Impacto Financiero:** Destrucción de la economía de escala. Los costos fijos crecerán al mismo ritmo que los ingresos, impidiendo alcanzar el punto de equilibrio (Break-even).
- **Mitigación requerida:** `C-COO-xxx` (Auto-Dispatch Algorítmico).

## 3. Sangrado por Costos Hundidos (No-Shows) (Riesgo Medio)
- **Origen:** El paciente no está en el domicilio al llegar el médico. Actualmente no existe una política ni flujo automatizado de penalidad.
- **Impacto Financiero:** VitaHome debe asumir el costo de transporte y tiempo del médico, sin poder facturar el servicio. Sangría silenciosa de capital de trabajo.
- **Mitigación requerida:** `C-PRO-xxx` (Protocolo Automatizado de Visita Fallida con cobro parcial garantizado).

## 4. Multas y Errores de Dispersión (Riesgo Medio)
- **Origen:** Tesorería realizando la dispersión manual masiva a cuentas de terceros a través de archivos Excel.
- **Impacto Financiero:** Pagos duplicados ("Overpayments"), pagos a cuentas erróneas, o retrasos que desincentivan la retención de la oferta médica (Churn de Profesionales), lo cual obliga a subir las tarifas de reclutamiento.
- **Mitigación requerida:** `C-FIN-xxx` (Dispersión de Pagos Automática B2B).
