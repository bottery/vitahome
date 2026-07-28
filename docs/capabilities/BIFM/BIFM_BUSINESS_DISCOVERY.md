# BIFM: Business Discovery (Business & Financial Management)

Este documento fundacional detalla la arquitectura de negocio financiera de VitaHome, rigiendo el comportamiento económico de la plataforma sin intervenir en la arquitectura de software.

---

## 1. ¿Cuál es el objetivo de BIFM?
Garantizar la exactitud, trazabilidad y transparencia en el cálculo, retención y dispersión de fondos. Su fin último es asegurar que VitaHome recaude su margen de ganancia (take-rate) y que los profesionales reciban la liquidación justa por sus servicios prestados, en los tiempos establecidos.

## 2. ¿Qué problemas resuelve?
- Fugas de capital por atenciones no cobradas o mal reportadas.
- Errores humanos en el cálculo manual de comisiones, bonos y penalizaciones.
- Falta de confianza y disputas recurrentes con la red de profesionales por opacidad en sus pagos.
- Riesgo de quiebra operativa por falta de visibilidad del "Accounts Payable" (lo que se adeuda) vs el "Cash Flow" real.
- Bloqueo en el cierre clínico debido a incertidumbres administrativas.

## 3. ¿Quiénes participan?
- **Paciente:** Origen de los fondos (realiza el pago inicial).
- **Coordinador:** Valida operativamente que el servicio justifique el cobro.
- **Profesional:** Destinatario de los fondos tras el descuento de comisiones.
- **Administración / Finanzas:** Ejecutores del cierre de cajas, conciliaciones y transferencias masivas.
- **SuperAdministrador:** Auditor del margen de rentabilidad global (KPIs ejecutivos).

## 4. Flujo financiero E2E (Del cierre clínico al desembolso)
1. **Atención Finalizada:** El médico guarda la HC.
2. **Activación BIFM:** El sistema congela el valor nominal del servicio.
3. **Espera de CQTP:** El sistema aguarda la finalización de las encuestas para capturar penalidades o premios.
4. **Cálculo de Liquidación (Split):** El motor separa la comisión de VitaHome y el neto a pagar al Profesional.
5. **Acumulación de Deuda:** El saldo a favor del médico pasa a un estado de "Pendiente de Desembolso" (Billetera Virtual Interna).
6. **Corte y Aprobación:** En el ciclo establecido (ej. quincenal), Finanzas genera un lote de pagos.
7. **Transferencia / Dispersión:** Finanzas emite el pago bancario.
8. **Cierre Administrativo:** El servicio y el lote cambian a estado pagado, finalizando el ciclo vital del caso.

## 5. ¿Qué estados financieros existen?
*Estados a nivel de Servicio individual:*
- `Pendiente de Validación` (Paciente reportó pago, pendiente verificar comprobante).
- `Recaudo Confirmado` (VitaHome tiene el dinero).
- `Liquidado` (El sistema ya calculó cuánto le toca al médico y cuánto a la plataforma).
- `Cerrado Financieramente` (El médico ya recibió la transferencia en su banco).

*Estados a nivel de Corte (Billetera del Profesional):*
- `Saldo Retenido` (Por investigaciones o disputas).
- `Aprobado para Pago` (Listo para el corte contable).
- `Desembolsado` (Dinero en el banco del médico).

## 6. ¿Qué reglas de negocio deben ser parametrizables?
Ninguna regla financiera puede estar "hardcodeada" (fija) en el código.
- **Porcentaje de Comisión Base:** El "Take-rate" de VitaHome (ej. 20%).
- **Tarifas Planas por Especialidad:** Valor nominal que el paciente paga según la rama (Medicina General vs Especialidad).
- **Factores de Ajuste ICV:** 
  - Bonos porcentuales por ICV excelente (Premio CQTP).
  - Deducciones porcentuales por ICV deficiente o SLAs vencidos (Penalidad CQTP).
- **Ciclo de Corte:** Semanal, quincenal o umbral de monto mínimo para transferir.

## 7. ¿Qué excepciones deben contemplarse?
- El banco rechaza la transferencia al profesional (datos erróneos).
- Paciente realiza *Chargeback* (desconoce el pago en tarjeta) luego de que el médico atendió.
- Profesional reporta que el pago es incorrecto (Disputa formal).
- Un servicio se cancela *después* de haber recaudado el dinero (requiere proceso de reembolso al paciente).
- Compensación a un médico ("VitaCredits") por un viaje en el que el paciente no estaba (No-Show).

## 8. Visibilidad por Roles
- **Profesional:** Ve un "Estado de Cuenta" transparente: servicios realizados, valor total, deducciones, saldo actual y comprobantes de transferencias pasadas.
- **Coordinador:** Ve si un servicio está pagado por el paciente para poder asignar, y ve si el médico está bloqueado por temas de pago.
- **Administración:** Ve listados de "Cuentas por Pagar" agrupados por profesional, botones de "Aprobar Lote" y reportes de conciliación bancaria.
- **SuperAdmin:** Ve el GMV (Dinero total transaccionado), Revenue (Ganancia neta de VitaHome), CAC (Costo de adquisición financiero) y salud de la caja.

## 9. Indicadores financieros (KPIs a producir)
- **GMV (Gross Merchandise Value):** Volumen total de dinero movido.
- **Net Revenue:** La porción que se queda VitaHome tras comisiones.
- **Accounts Payable (Cuentas por Pagar):** Deuda latente con la red de profesionales.
- **Margen de retención por penalidades:** Ingresos extra por fallas operativas de los médicos.

## 10. Riesgos operativos
- **Corrupción Interna:** Alteración manual de comisiones en la base de datos para beneficiar a un médico.
- **Riesgo de Liquidez:** Que VitaHome gaste el dinero recaudado antes de pagarle a los profesionales.
- **Acumulación de Deuda Técnicamente Invisible:** Errores de cálculo donde el sistema reporta que ya se pagó pero el banco rebotó el dinero.

## 11. Dependencias Críticas
- **Con CQTP (Calidad):** BIFM no puede liquidar un servicio instantáneamente tras el cierre clínico; *debe* esperar una ventana de tiempo (ej. 24h) para que el paciente califique, ya que el ICV inyecta factores financieros matemáticos (premios/castigos).
- **Con Cierre Administrativo:** El "Cierre Administrativo" es la última etapa del *VitaHome Operating System* (VOS-001). Ese cierre solo puede ser gatillado exitosamente por BIFM cuando certifica que las obligaciones financieras con el proveedor médico están extintas en un 100%.
