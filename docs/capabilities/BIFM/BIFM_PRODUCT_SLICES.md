# BIFM Product Slices

La descomposición de la Capability BIFM se enfoca en entregar valor de negocio iterativo, garantizando en primera instancia el recaudo y pago, y en fases posteriores la analítica y escalabilidad automatizada.

---

## BIFM-01: Motor de Conciliación de Recaudos (Ingresos)
* **Objetivo de negocio:** Garantizar que VitaHome asegure el cobro nominal de todo servicio solicitado antes de comprometer recursos logísticos.
* **Actor principal:** Paciente (emisor), Coordinador (validador).
* **Dependencias:** Solicitud de atención médica.
* **Valor:** Blindaje contra atenciones gratuitas o fraudulentas. Flujo de caja garantizado.
* **Riesgos:** Fricción alta si el método de reporte manual de pago es torpe, llevando al paciente a abandonar la app.
* **Criterios de Aceptación:**
  - El sistema no permite cambiar a "Asignando" sin confirmación de pago (Validación).
  - El Coordinador puede rechazar o aprobar un comprobante anexado por el paciente.

---

## BIFM-02: Motor de Liquidación y Split (Egresos)
* **Objetivo de negocio:** Automatizar la división matemática (Comisión VitaHome vs. Pago al Profesional) considerando las penalidades del motor CQTP.
* **Actor principal:** Sistema (Motor BIFM), Administración.
* **Dependencias:** BIFM-01, CQTP-02 (ICV).
* **Valor:** Erradica el error humano en los cálculos. Aporta tranquilidad a la red médica, reduciendo la rotación de talento.
* **Riesgos:** Errores de redondeo o lógica que deriven en sobrepagos que quiebren el modelo de negocio.
* **Criterios de Aceptación:**
  - Tras el cierre clínico (y la ventana de CQTP), el sistema genera un "Recibo de Liquidación Interna" inmutable.
  - El recibo detalla: Tarifa Base - Comisión VitaHome +/- Ajuste por Calidad = Neto a Pagar.

---

## BIFM-03: Tableros de Transparencia (Billetera Virtual del Médico)
* **Objetivo de negocio:** Exponer la realidad financiera al profesional y dar herramientas de desembolso masivo a Finanzas.
* **Actor principal:** Profesional, Administración.
* **Dependencias:** BIFM-02.
* **Valor:** Destruye el volumen de llamadas de soporte de médicos preguntando "cuánto me deben y cuándo me pagan".
* **Riesgos:** Caídas de sistema los días de corte que causen pánico en la red médica.
* **Criterios de Aceptación:**
  - El Profesional accede a una vista consolidada de sus ganancias pendientes e históricas.
  - Administración tiene un botón de "Cerrar Ciclo de Pago" que marca un lote de servicios como "Transferidos".

---

## BIFM-04: Compensaciones y Sistema de Disputas (Escalabilidad)
* **Objetivo de negocio:** Manejar devoluciones, no-shows (pacientes ausentes) y disputas financieras de forma sistémica sin romper la BD (uso de VitaCredits).
* **Actor principal:** Soporte, Administración.
* **Dependencias:** BIFM-03.
* **Valor:** Estandariza la resolución de conflictos económicos (ej. compensar a un médico con saldo a favor por un viaje perdido).
* **Criterios de Aceptación:**
  - Capacidad de inyectar créditos positivos/negativos manualmente a un profesional con justificación obligatoria.
