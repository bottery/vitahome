# BIFM Execution Roadmap

El orden de implementación técnica y liberación funcional debe priorizar la protección de caja y el cumplimiento legal con la red médica.

---

## FASE 1: Supervivencia Financiera (MVP Indispensable)
No hay negocio si no hay ingreso, y no hay negocio si los proveedores (médicos) se van por falta de pago preciso.
* **BIFM-01:** Motor de Conciliación de Recaudos (Asegura el ingreso manual).
* **BIFM-02:** Motor de Liquidación y Split (Asegura el cálculo contable sin factor humano de error).

*Justificación Estratégica:* Esta fase garantiza que el dinero entre y que las calculadoras internas sepan exactamente a quién le pertenece qué porcentaje.

---

## FASE 2: Transparencia y Desahogo Operativo
El modelo de confianza se sostiene comunicando con claridad.
* **BIFM-03:** Tableros de Transparencia (Billetera Virtual).

*Justificación Estratégica:* El Coordinador y Finanzas no pueden procesar liquidaciones en Excel a mano si se escala a más de 50 atenciones diarias. Este Slice debe salir rápido a producción para que Finanzas presione "Aprobar Pago" masivamente, y para que el médico revise su celular sin tener que llamar a quejarse.

---

## FASE 3: Escalabilidad del Conflicto
Para volumen masivo, los edge-cases se vuelven el cuello de botella.
* **BIFM-04:** Compensaciones y Sistema de Disputas.

*Justificación Estratégica:* Al principio (MVP), si un paciente cancela cuando el médico ya llegó, Finanzas puede arreglarlo con un acuerdo manual o transferencia directa. Cuando la plataforma procese 500 atenciones/día, se requieren billeteras transaccionales ("VitaCredits") para inyectar devoluciones y castigos sin romper los estados de conciliación bancaria primarios.
