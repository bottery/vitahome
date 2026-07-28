# 📅 Documento de Planificación — Épica 07 (Calidad e ICV)

## 1. Contexto y Objetivos
Habiendo certificado exitosamente el núcleo clínico transaccional (Épicas 04 y 05), el MVP avanza a la **Épica 07: Calidad e Índice de Calidad VitaHome (ICV)**. 
El objetivo de esta épica es habilitar el sistema de feedback bidireccional, permitiendo a los pacientes calificar el servicio recibido y a la plataforma calcular el ICV global del profesional para afectar su posicionamiento y asignación futura.

## 2. Alcance (Scope)

### Vertical Slices (Propuesta)
- **Slice 7.1 — Calificación del Servicio (Paciente):** Flujo para que el Paciente pueda visualizar las atenciones recientemente completadas y emitir una calificación de 1 a 5 estrellas con comentarios.
- **Slice 7.2 — Motor de ICV (Backend):** Job/Servicio interno que recalcula el Índice de Calidad del Profesional en base al histórico de calificaciones y lo actualiza en la tabla de profesionales.
- **Slice 7.3 — Visualización de Calidad (Coordinador y Profesional):** Exposición del ICV actual y el resumen de retroalimentación en los Dashboards respectivos.

## 3. Consideraciones Arquitectónicas
- **Modelo de Base de Datos:** La tabla `calificaciones` ya fue creada y migrada en la Fase 0.
- **Validaciones Críticas:**
  - Solo el paciente asociado a la `solicitud_id` puede calificar.
  - Solo se pueden calificar solicitudes en estado `8` (Finalizada).
  - Solo se puede emitir 1 calificación por atención (restricción transaccional de clave única/existencia).
- **Triggers vs Cronjobs:** Se debe definir la política de cálculo del ICV. ¿Recálculo sincrónico On-Write (inmediato tras la calificación) o Batch Asíncrono (recalculado nocturno)? Para el MVP, se propone el recálculo sincrónico directo mediante una transacción en el `CalidadService` dada la baja concurrencia inicial proyectada.

## 4. Requisitos de Seguridad
- Aislamiento total: Un profesional no puede autocalificarse.
- Sanitización estricta de los comentarios (evitar XSS en Dashboards).
- Protección CSRF estándar.

## 5. Próximos Pasos (Workflow)
1. Autorizar la ejecución del **Slice 7.1**.
2. Desplegar los modelos pertinentes (`Calificacion`).
3. Construir `CalidadController` y `CalidadService`.
4. Diseñar vistas EJS/PHP del Dashboard del Paciente.
5. Iniciar la fase de Testing E2E.
