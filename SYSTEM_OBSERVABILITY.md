# 👁️ Observabilidad del Sistema (System Observability)

> **Documento Oficial de Referencia**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO, Arquitecto de Datos  
> **Estado:** Aprobado para Diseño - Pendiente Autorización CTO para Épica 07 (Calidad e ICV)

Este documento define la capa de Observabilidad funcional de VitaHome MVP 1.0. Congela las reglas sobre qué información produce la plataforma, cómo se clasifica y cómo se interpreta para alimentar los motores de decisión (MCAI, BIFM) y los Dashboards gerenciales.

---

## 1. Auditoría
La auditoría es la espina dorsal de la seguridad inmutable en VitaHome. 
- **Qué es:** Un registro secuencial y permanente (Append-Only) de acciones humanas o del sistema que alteren el estado de entidades críticas (Solicitudes, Finanzas, Perfiles).
- **Qué registra:** Usuario (ID), Timestamp del servidor (fecha/hora exacta), Acción ejecutada, Estado Anterior, Estado Nuevo, Motivo (si aplica, ej. en Rechazo de Pagos o Citas).
- **Propósito:** Resolución de disputas legales/operativas y prevención de fraudes internos.

## 2. Eventos del Sistema
Son los hitos funcionales que permiten trazar el ciclo de vida de la operación:
- **Transacciones de Usuario:** Creación de solicitudes, altas de perfiles.
- **Transiciones de Estado:** Mutación de una solicitud (ej. `Pago_En_Revision` -> `Pendiente_Asignacion` -> `Programada`).
- **Eventos Automáticos (CRON/MCAI):** Reasignaciones automáticas, cancelaciones por timeout (Timeouts de 24h para comprobantes o 15min para aceptación de profesionales).
- **Overrides (Excepciones):** Toda intervención manual del Coordinador saltándose el flujo normal (Validación de pagos, asignaciones a fuerza bruta).

## 3. Logging Técnico
Registro no estructurado orientado a la estabilidad de la plataforma, QA y Soporte IT.
- **Logs de Autenticación:** Intentos de acceso, recuperación de contraseñas.
- **Logs Transaccionales:** Registros de base de datos donde se aplicaron bloqueos de fila (Row-locks) para prevenir "Overlap" (Colisión de agenda).
- **Logs de Excepciones:** Errores "Fatales" o respuestas 500 del servidor.
*(Nota: Para el MVP, estos logs pueden existir en archivos planos rotativos del backend o tablas de sistema básicas; no exigen integración con ELK, Datadog o New Relic).*

## 4. KPIs Operativos
Miden la fluidez de la operación diaria (Inspeccionados en Dashboards Operativos).
- **Lead Time de Validación:** Tiempo promedio que tarda el Coordinador en validar un pago (Mide el cuello de botella manual del MVP).
- **Velocidad de Asignación MCAI:** Minutos transcurridos desde que se valida el pago hasta que el estado cambia a `Programada` (Alguien aceptó).
- **Tasa de Rechazo al MCAI:** Porcentaje de notificaciones declinadas por profesionales sobre el total notificado.
- **Tasa de Cancelación:** Porcentaje de solicitudes abortadas tras ser asignadas.

## 5. Métricas Clínicas
Datos resultantes directamente de la prestación del servicio.
- **Mix de Modalidad:** % de consultas Presenciales vs % Virtuales.
- **Top Especialidades:** Las ramas médicas de mayor y menor demanda.
- **Índice de Puntualidad:** Diferencia en minutos entre la hora pautada en la agenda y el `timestamp_inicio` real registrado por el médico.
- **Tasa de "Paciente Ausente" (No-Show):** Porcentaje de servicios que el médico cerró prematuramente porque el paciente no acudió o no abrió el domicilio.

## 6. Métricas Financieras (Insumos BIFM)
Cuantifican el flujo monetario de la empresa.
- **Ingresos Brutos Validado:** Dinero confirmado en banco.
- **Monto de Liquidaciones Adeudado:** Capital que VitaHome retiene temporalmente y debe transferir a sus profesionales (Cuentas por pagar).
- **Utilidad Bruta Operativa:** Ingresos - Costo Médico (Liquidaciones).
- **Déficit por Compensación:** Volumen de VitaCredits inyectados a pacientes como compensación por fallas de los profesionales (pérdida de margen).

## 7. Alarmas Operativas
Disparadores diseñados para captar la atención inmediata del Coordinador.
- 🔴 **ROJA (Paro de Flujo):** Fallo de Asignación del MCAI (Se agotó el pool de médicos y nadie aceptó).
- 🔴 **ROJA (Bloqueo Financiero):** Pagos pendientes en bandeja que superan el SLA de tiempo para ser revisados.
- 🟠 **NARANJA (Riesgo en Curso):** Servicio en estado `En_Curso` que excede drásticamente su duración promedio (El médico olvidó cerrar la cita).
- 🟡 **AMARILLA (Riesgo de Bloqueo):** Usuario ha acumulado 2 ó 3 servicios finalizados y aún no emite la calificación obligatoria.

## 8. Indicadores para ICV (Índice de Confianza)
Variables que el sistema procesa para recalcular la reputación de cada perfil tras cada atención.
- **Impulsos Positivos:** Calificación de 4 o 5 estrellas, finalización del servicio sin contratiempos, y designación repetida como "Profesional Preferente".
- **Penalizaciones (Castigos):** Calificaciones bajas (1-2 estrellas), cancelaciones de citas ya aceptadas, rechazos injustificados recurrentes al MCAI, y marcas de impuntualidad.

## 9. Indicadores para Dashboards Ejecutivos
Métricas condensadas para la Alta Dirección y CTO.
- Crecimiento mensual de atenciones completadas.
- Ticket Promedio General.
- Distribución porcentual de rentabilidad por Especialidad.
- Evolución histórica del ICV Promedio (Salud moral de la comunidad de VitaHome).

## 10. Retención de Información
- **Datos Inmutables y Permanentes:** Auditorías Financieras, Transacciones BIFM, Historial Clínico de las Atenciones y Logs de Auditoría Operativa. Nunca se purgan.
- **Datos Efímeros / Rotativos:** Logs Técnicos de sistema (ej. excepciones, accesos), los cuales pueden purgarse cada X tiempo según política de servidor para evitar saturación de disco.

---

## 11. Reglas Congeladas del Producto (Scope MVP 1.0)
Para garantizar la integridad, esta observabilidad respetará que:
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
