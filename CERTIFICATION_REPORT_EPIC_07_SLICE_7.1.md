# 📋 Certificación Funcional — Epic 07 (Slice 7.1)

**Módulo:** Motor de Encuestas (Calidad e ICV)  
**Fecha de Certificación:** 2026-06-23  
**Auditor:** QA VitaHome  

---

## 1. Alcance de la Certificación
El presente documento avala los resultados de la ejecución de QA correspondiente al **Vertical Slice 7.1**. Se evaluaron las capacidades de Creación Automática, Catálogo, Registro de Respuestas, Validaciones, Seguridad, Idempotencia, Expiración y Auditoría para las encuestas bidireccionales Paciente ↔ Profesional.

## 2. Dictamen Oficial

🔴 **REQUIERE HOTFIX**

La certificación funcional ha detectado **defectos críticos bloqueantes** que impiden el paso a Staging/Producción. La funcionalidad base de creación y respuesta de encuestas se encuentra comprometida y afecta directamente la integridad del Vertical Slice 5.4 (Historia Clínica) al compartir el flujo transaccional.

## 3. Resumen de Hallazgos Críticos

1. **BUG-032 (Crítico):** Excepción `PDOException: There is already an active transaction`. La creación automática de encuestas utiliza un `beginTransaction` interno que entra en conflicto con la transacción envolvente de `ProfesionalService::finalizarAtencion`. Al abortar con excepción, la atención médica completa hace Rollback.
2. **BUG-033 (Crítico):** `Fatal Error: Call to undefined method App\Models\Auditoria::registrarEvento()`. El intento de responder una encuesta falla al final del flujo porque se llama a un método inexistente en el modelo de auditoría, impidiendo que la respuesta sea confirmada al cliente.
3. **BUG-034 (Medio):** Omisión del evento `"ICV Pendiente de Recalcular"`. La lógica de `CalidadService` no detona el evento asíncrono requerido por la política `QUALITY_AND_ICV_POLICY.md` para notificar al motor ICV de la existencia de nuevas calificaciones.

## 4. Áreas con Comportamiento Exitoso
A pesar de los defectos en la capa de persistencia transaccional y auditoría, los siguientes componentes demostraron estabilidad y cumplimiento de los requerimientos:
- **Catálogo y Validaciones:** Se validan correctamente las preguntas activas por dirección. El rechazo por formato inválido, cantidad errónea o valores fuera de rango opera perfectamente.
- **Seguridad e Idempotencia:** Es imposible alterar encuestas ajenas y el sistema impide múltiples respuestas a la misma encuesta (400 Bad Request).
- **Expiración:** El job/lógica de limpieza encolada marca correctamente como `expirada` las encuestas pasadas las 72 horas.

## 5. Próximos Pasos (Workflow)
1. Escalar inmediatamente `BUG-032`, `BUG-033` y `BUG-034` al CTO para asignación y resolución.
2. Una vez aplicados los Hotfixes, ejecutar un **RETEST EXCLUSIVO** sobre la creación automática, el registro de respuestas y la tabla de auditoría.
3. Emitir el dictamen final sobre la estabilización del Slice 7.1.
