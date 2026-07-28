# Operación Cero — Checklist Ejecutivo

**Documento:** OPERACION_CERO_CHECKLIST.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

Este checklist está diseñado para que el CTO y los líderes técnicos certifiquen que la data generada durante el simulacro de la Operación Cero cuadra perfectamente con las expectativas matemáticas y funcionales.

---

## 1. Verificación de Transiciones de Estado
- [ ] La base de datos registró la creación del caso en estado `01` (`Solicitado`).
- [ ] Ocurrieron al menos 8 transiciones de estado de forma secuencial sin saltos ilegales.
- [ ] El estado final de la solicitud es el estado terminal de archivo (`Cerrado Definitivo`).

## 2. Verificación de Eventos y Auditoría
- [ ] La tabla de `auditoria` contiene un registro (Timestamp y Actor) para cada cambio de estado o acción clave de la operación.
- [ ] No existen registros alterados directamente en la base de datos sin rastro aplicativo.

## 3. Verificación Clínica
- [ ] Existe un registro único de Historia Clínica en la tabla correspondiente asociado exclusivamente a esta solicitud.
- [ ] La HC cuenta con fecha, hora de cierre y el ID del profesional asignado.
- [ ] Tras el cierre, un intento de modificación vía API (POST/PUT) a la HC devolvió error de protección (Inmutabilidad).

## 4. Verificación de Movimientos Financieros (BIFM)
- [ ] Tarifa base del paciente: $100,000 COP registrada.
- [ ] Margen retenido VitaHome: $20,000 COP registrado.
- [ ] Neto a pagar (Deuda): $80,000 COP registrado.

## 5. Cuadre del Ledger (Libro Mayor)
- [ ] La sumatoria de créditos y débitos de la transacción interna de este servicio da exactamente Cero (Balance Perfecto).
- [ ] El saldo total acumulado de la billetera virtual de la Dra. Ana Rojas aumentó exactamente en $80,000 COP tras la operación.

## 6. Verificación de Calidad (CQTP)
- [ ] La tabla de encuestas registra la calificación de 5 estrellas asociada al paciente y al servicio.
- [ ] El ICV de la Dra. Ana Rojas en su perfil fue recalculado exitosamente (impactado) por esta nueva nota.

## 7. Cierre Integral
- [ ] La solicitud ya no es retornada por los endpoints (APIs) que alimentan los listados de "Trabajo Activo" del Médico ni del Coordinador.
- [ ] La solicitud figura correctamente y en estado estático (Solo Lectura) en el historial del Paciente y de la Administración.
