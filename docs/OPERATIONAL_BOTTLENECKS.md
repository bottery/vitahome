# OPERATIONAL BOTTLENECKS - Análisis de Escalabilidad

¿Qué actividades impedirán que VitaHome opere ante aumentos drásticos de volumen?

### Escenario A: 100 pacientes diarios
- **Estado:** Operable (Tensión Baja).
- **Cuello de Botella Principal:** **Validación de Pagos.**
- **Análisis:** Recibir 100 comprobantes de transferencia por WhatsApp implica ~500 minutos (8 horas hombre) solo en conciliación bancaria. Un coordinador a tiempo completo dedicará su jornada completa a mirar la aplicación de su banco en lugar de gestionar operaciones clínicas.

### Escenario B: 500 pacientes diarios
- **Estado:** Riesgo Inminente (Tensión Alta).
- **Cuello de Botella Principal:** **Asignación Manual de Citas.**
- **Análisis:** El Coordinador no podrá hacer 500 "matchmakings" mentales al día. Filtrar por especialidad, localidad y llamar a los médicos para rogarles que acepten el turno saturará el Call Center interno. Las solicitudes empezarán a quedarse estancadas en estado `PENDIENTE_ASIGNACION`.

### Escenario C: 1.000 pacientes diarios
- **Estado:** Colapso Operativo (Rotura de Sistema).
- **Cuello de Botella Principal:** **Soporte / WhatsApp.**
- **Análisis:** Asumiendo una tasa del 20% de consultas, reagendamientos, dudas sobre llegada del médico o problemas en domicilio, el equipo de soporte recibirá 200 interacciones de alta fricción. Sin un sistema in-app de PQRS o notificaciones automáticas ("Su médico está en camino"), el canal de WhatsApp explotará, dejando a pacientes de urgencia sin línea de contacto. Además, conciliar 1.000 pagos diarios manualmente es humanamente imposible sin fraude o errores.

### Escenario D: 5.000 pacientes diarios
- **Estado:** Imposible bajo el modelo actual.
- **Cuello de Botella Principal:** **Dispersión de Pagos (Tesorería) y Asignación.**
- **Análisis:** Pagarle a 500+ médicos sus liquidaciones sumando 5.000 atenciones requeriría automatización total. El sistema necesitará imperativamente "Despacho Algorítmico" (Uber-like), donde la solicitud se transmita por radiodifusión a los médicos cercanos, eliminando al Coordinador como intermediario.
