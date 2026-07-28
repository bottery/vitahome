# 📊 Business Intelligence & Financial Management (BIFM)

> **Documento Oficial de Referencia**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO  
> **Estado:** Aprobado - Arquitectura MVP 1.0  

---

## 1. Objetivo del Módulo BIFM
El módulo Business Intelligence & Financial Management (BIFM) tiene como propósito centralizar la gestión financiera, el flujo de caja, las liquidaciones a profesionales y la visualización analítica del rendimiento de VitaHome. Provee a la administración (Coordinador y SuperAdministrador) las herramientas necesarias para la toma de decisiones, garantizando trazabilidad, auditoría y cuadre perfecto en las operaciones económicas.

## 2. Principios Financieros del Negocio
- **Transparencia Absoluta**: Cada ingreso, egreso o compensación debe tener una trazabilidad exacta hacia la solicitud de origen o al usuario.
- **Validación Humana (MVP)**: El dinero se considera un ingreso solo tras la revisión y validación manual del comprobante de pago por parte del Coordinador.
- **Integridad Inmutable**: El flujo de caja histórico no puede ser alterado o borrado. Cualquier rectificación exige un movimiento de ajuste que quedará auditado.
- **Visibilidad en Tiempo Real**: Los tableros (dashboards) reflejan las transacciones con la información disponible hasta el último milisegundo en la base de datos.

## 3. Dashboard Ejecutivo del SuperAdministrador
Pantalla principal enfocada en la visión estratégica de la compañía.
**Indicadores (KPIs) Diarios/Mensuales:**
- **Ingresos Brutos Totales**: Suma de pagos validados en el periodo.
- **Utilidad Bruta**: Ingresos Totales - Liquidaciones adeudadas/pagadas a profesionales.
- **Ticket Promedio**: Ingreso promedio por atención completada.
- **Tasa de Crecimiento**: Variación porcentual de ventas e ingresos versus el ciclo anterior.
- **ICV Promedio Global**: Salud general de la confianza en la plataforma (Pacientes y Profesionales).
- **Volumen de Solicitudes**: Tasa de conversión (Atenciones Completadas vs Canceladas).

## 4. Dashboard Operativo del Coordinador
Pantalla táctica enfocada en destrabar cuellos de botella de la operación diaria.
**Indicadores de Operación Diaria:**
- **Pagos Pendientes de Validación**: Alerta roja para comprobantes en cola.
- **Solicitudes en Curso**: Atenciones que se están ejecutando el día de hoy.
- **Liquidaciones Pendientes**: Pagos que deben procesarse hacia los profesionales.
- **Servicios por Calificar**: Alerta de usuarios al borde del bloqueo por encuestas pendientes (límite de 3).
- **Incidentes / Alarmas**: Picos de cancelaciones de última hora o rechazos múltiples en el MCAI.

## 5. Módulo de Liquidaciones
Sistema para gestionar y certificar las cuentas por pagar a la base médica.
- **Liquidación por Profesional**: Agrupación automática de todas las atenciones finalizadas y evaluadas que aún no han sido pagadas al médico, menos la comisión de VitaHome.
- **Estado de Pago**: `Por Liquidar`, `En Proceso` (en revisión), `Pagado`.
- **Historial**: Bóveda de consulta de todas las liquidaciones históricas.
- **Confirmación de Pago**: El Coordinador marca el bloque de liquidación como "Pagado" tras certificar que la transferencia bancaria (acción externa al sistema) fue realizada con éxito.
- **Auditoría**: Registro exacto de qué administrador confirmó el pago y en qué fecha/hora.

## 6. Caja
Libro mayor del efectivo y balances bancarios.
- **Ingresos**: Entrada de capital al momento en que un Coordinador valida el pago de un paciente.
- **Egresos**: Salidas de capital por liquidaciones marcadas como pagadas a profesionales, o por reembolsos externos.
- **Utilidad**: Diferencia operativa a favor de VitaHome.
- **Flujo Diario**: Consolidado cronológico de las transacciones procesadas en las últimas 24 horas laborables.

## 7. Cortes Diarios
Proceso contable para aislar la operación por bloques de tiempo.
- **Apertura y Cierre**: Al finalizar su turno comercial, el Coordinador ejecuta un "Cierre de Caja" (Corte Z).
- **El Proceso**: El sistema consolida los pagos validados, las transferencias confirmadas y guarda una "foto" o snapshot de los saldos.
- **Inmutabilidad**: Una vez generado el corte, ninguna transacción pasada de ese día puede alterarse; si el administrador cometió un error, el sistema le obliga a aplicar un movimiento correctivo el día siguiente.

## 8. Reportes
Módulos de extracción tabular para exportación.
- **Ventas**: Desglose de ingresos por fecha, tipo e importe.
- **Profesionales**: Atenciones ejecutadas, ingresos generados, ICV actual.
- **Especialidades**: Volumen de uso y facturación por rama médica.
- **Modalidades**: Proporción y rentabilidad de servicios Presenciales vs Virtuales.
- **Pacientes**: Actividad, gasto histórico y retención.
- **Solicitudes**: Volumen en estado Creada, Asignada, Completada, Cancelada.
- **Pagos**: Detalle crudo de comprobantes subidos, validados y rechazados.
- **VitaCredits**: Emisiones otorgadas (como compensaciones), redenciones y saldos flotantes de los pacientes.
- **ICV**: Trazabilidad del índice de confianza (subidas, bajadas y penalizaciones).

## 9. Rankings
Herramienta de motivación interna para la toma de decisiones estratégicas.
- **Profesionales**: Top ranking por ICV, volumen de servicios o fidelización.
- **Especialidades**: Lista de las más rentables y más solicitadas.
- **Ciudades/Zonas**: Mayor concentración de servicios presenciales.
- **Pacientes Recurrentes**: Perfiles con mayor ticket histórico.
- **Ingresos**: Franjas horarias o días de la semana con mayor facturación.

## 10. Analítica
Procesamiento visual de datos para la PMO y Dirección.
- Gráficos evolutivos (líneas/barras) de crecimiento de ventas a nivel mensual/trimestral.
- Análisis comparativos del ICV promedio mes a mes.
- Visualización de la participación de Modalidades (gráfico de torta).

## 11. Auditoría Financiera
Capa de seguridad que protege las finanzas. Registra cada clic que altere saldos. Si un comprobante es rechazado, la base de datos sella permanentemente qué coordinador tomó la acción y el motivo indicado. Si se confirma una liquidación, se graba el timestamp del servidor de forma indeleble para auditorías cruzadas futuras.

---

## 12. Diagramas Mermaid

### 12.1 Flujo del Dinero
```mermaid
flowchart TD
    A[Paciente Reporta Pago] --> B{Validación de\nCoordinador}
    B -- Rechaza --> C[Pide nuevo comprobante]
    B -- Valida --> D[Ingreso Efectivo a Caja]
    D --> E[Ejecución de Atención Médica]
    E --> F[Retención Comisión VitaHome]
    E --> G[Monto pasa a Saldo a Favor del Médico]
```

### 12.2 Flujo de Liquidaciones
```mermaid
stateDiagram-v2
    [*] --> PendientePorLiquidar: Cierre y Calificación de Atención
    PendientePorLiquidar --> EnRevision: Coordinador consolida monto semanal
    EnRevision --> EjecucionExterna: Transferencia Bancaria (Manual)
    EjecucionExterna --> ConfirmadoPagado: Coordinador sella pago en BIFM
    ConfirmadoPagado --> [*]
```

### 12.3 Flujo de Cierre Diario
```mermaid
sequenceDiagram
    participant S as Motor BIFM
    participant C as Coordinador
    participant A as Módulo Auditoría
    
    C->>S: Solicita Iniciar Cierre de Caja
    S->>S: Congela ingresos/egresos de la fecha
    S->>S: Calcula Total Ingresos Validados
    S->>S: Resta Egresos por Liquidaciones
    S->>C: Muestra Snapshot de Cuadre
    C->>S: Confirma y Cierra Día
    S->>A: Sella registro inmutable del día
    S->>S: Apertura saldos para fecha siguiente
```

### 12.4 Flujo de Reportes
```mermaid
flowchart LR
    BD[(DB Operacional)] --> Motor[Procesador BIFM]
    Motor --> Dash[Dashboards en Tiempo Real]
    Motor --> Rankings[Cálculo de Rankings]
    Motor --> Export[Módulo de Exportación CSV/Excel]
    Export --> Fin[Análisis Externo]
```

---

## 13. Glosario Financiero
- **Liquidación**: Pago adeudado por VitaHome al profesional tras haber cobrado el 100% del servicio al paciente.
- **Utilidad Bruta**: El diferencial operativo; el monto que queda tras descontar la liquidación del profesional al ingreso bruto de la solicitud.
- **Corte Z (Cierre Diario)**: El registro contable final del día, inalterable, que consolida la caja.
- **Comprobante (MVP)**: Archivo digital que el paciente sube como evidencia de su transferencia o depósito manual.
- **Snapshot Financiero**: Captura temporal exacta de los saldos para evitar discrepancias posteriores por anulaciones.

## 14. Reglas Congeladas del Módulo (Scope MVP 1.0)
El BIFM debe operar respetando incondicionalmente las 10 reglas fundacionales:
1. Los pagos serán validados manualmente.
2. La consulta virtual utilizará enlaces externos.
3. Los profesionales son creados por el coordinador.
4. Los pacientes pueden registrar beneficiarios.
5. Los pacientes pueden registrar múltiples direcciones.
6. Los horarios son semanales con bloqueos.
7. Los slots se generan dinámicamente.
8. El médico debe cerrar el servicio.
9. La calificación es obligatoria.
10. Máximo 3 servicios pendientes de calificación.

## 15. Evolución Futura (Post-MVP)
> **Advertencia de Alcance:** Estos elementos NO se incluyen en el MVP 1.0 y quedan documentados solo para escalabilidad de la arquitectura de datos.
- **Pasarelas de Pago Automáticas**: Integración nativa con Stripe o PayU para validación sin intervención humana.
- **Split de Pagos (Dispersión)**: División automática de fondos (Comisión vs Liquidación Médico) al momento de autorizar la tarjeta de crédito.
- **Facturación Electrónica Automática**: Envío de facturas tributarias vinculadas al ente fiscal directamente desde el BIFM.
