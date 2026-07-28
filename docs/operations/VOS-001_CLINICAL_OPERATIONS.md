# VitaHome Operating System (VOS)
## VOS-001: Operación Clínica VitaHome

**Versión:** 1.0  
**Estado:** 🟢 AUTORIZADO POR CTO  
**Área:** Operaciones Médicas  

---

## 1. Objetivo
El presente documento constituye la piedra angular del **VitaHome Operating System (VOS)**. Su propósito es definir, regular y estandarizar cómo opera VitaHome como empresa prestadora de servicios de salud domiciliaria. Este documento **no describe software ni código**; establece las reglas de negocio, los procesos humanos y los flujos operativos que toda futura arquitectura tecnológica, módulo o interfaz deberá obedecer y facilitar.

## 2. Filosofía Operativa
1. **La tecnología como facilitador:** La tecnología existe única y exclusivamente para apoyar y optimizar la operación, **nunca para reemplazar el criterio humano**.
2. **Autoridad Operativa:** Toda decisión operativa final pertenece al **Coordinador**.
3. **Autoridad Clínica:** Toda decisión médica y de salud pertenece al **Profesional**.
4. **El Rol del Sistema:** El sistema informático es un ente pasivo que **facilita la coordinación**, provee información, alerta anomalías y audita, pero no asume la responsabilidad de las decisiones.

## 3. Principios Operativos
- **Continuidad de Cuidado:** El paciente nunca queda sin seguimiento.
- **Responsabilidad Directa:** Toda atención tiene un único responsable en cada momento del tiempo.
- **Trazabilidad Absoluta:** Toda acción (clínica o administrativa) queda auditada.
- **Inmutabilidad Clínica:** Nunca se elimina información clínica.
- **Cadena de Mando:** El Coordinador tiene la autoridad operativa final sobre la asignación de recursos.
- **Supremacía de la Vida:** La seguridad y salud del paciente prevalecen sobre cualquier indicador operativo, SLA o regla de facturación.

---

## 4. SLA Operativos (Service Level Agreements)
Los tiempos de servicio no son fijos (hardcoded). El sistema considerará que los siguientes SLA serán **paramétricos y configurables por ciudad/zona**:
- **TMA (Tiempo Máximo de Aceptación):** Tiempo límite para que el Profesional acepte la solicitud asignada.
- **TMD (Tiempo Máximo de Desplazamiento):** Tiempo límite para que el Profesional inicie su viaje hacia el domicilio.
- **TML (Tiempo Máximo de Llegada):** Tiempo esperado desde que inicia el viaje hasta llegar al paciente.
- **TME (Tiempo Máximo de Espera):** Tiempo límite que el Profesional debe esperar en la puerta del paciente si este no responde.
- **TMC (Tiempo Máximo de Cierre Clínico):** Límite para que el Profesional complete la HC tras finalizar la atención.
- **TMA (Tiempo Máximo de Cierre Administrativo):** Tiempo límite para que Finanzas liquide el servicio post-encuesta.

---

## 5. Matriz RACI
*(R = Responsable de la ejecución, A = Aprueba / Autoridad final, C = Consultado, I = Informado)*

| Etapa | Paciente | Profesional | Coordinador | SuperAdmin | Sistema |
|---|---|---|---|---|---|
| **Solicitud** | R | I | I | I | C/A |
| **Validación y Pago** | I | I | R/A | C | C |
| **Asignación** | I | I | R/A | I | C (MCAI) |
| **Aceptación** | I | R/A | I | I | C |
| **Desplazamiento y Llegada** | I | R | C | I | I |
| **Atención Clínica** | C | R/A | I | I | I |
| **Historia Clínica** | I | R/A | I | I | C |
| **Encuesta (Calidad)** | R | R | I | I | C (Motor ICV) |
| **Liquidación y Cierre** | I | I | R | A | C (BIFM) |

---

## 6. Estados Operativos (Catálogo Oficial)

| ID | Estado Actual | Estado Anterior Permitido | Estado Siguiente Permitido | Transición Por | Trigger (Disparador) |
|---|---|---|---|---|---|
| 01 | **Solicitado** | N/A (Creación) | Validando, Cancelado | Paciente | Creación de Solicitud |
| 02 | **Validando** | Solicitado | Asignando, Cancelado | Coordinador | Recepción de Solicitud |
| 03 | **Asignando** | Validando | Asignado, Cancelado | Coordinador | Validación de Pago exitosa |
| 04 | **Asignado** | Asignando | En Camino, Rechazado | Coordinador | Match MCAI y Asignación manual |
| 05 | **Rechazado** | Asignado | Asignando, Cancelado | Profesional | Profesional declina el servicio |
| 06 | **En Camino** | Asignado | En Sitio, Cancelado | Profesional | Confirmación de inicio de viaje |
| 07 | **En Sitio** | En Camino | En Atención, Cancelado | Profesional | Confirmación GPS de llegada |
| 08 | **En Atención**| En Sitio | Finalizando, Cancelado | Profesional | Confirmación de contacto y triaje |
| 09 | **Finalizando**| En Atención | Encuesta | Profesional | Cierre de encuentro clínico (HC guardada) |
| 10 | **Encuesta** | Finalizando | Liquidando | Sistema | HC enviada, Trigger de Encuesta |
| 11 | **Liquidando** | Encuesta | Cerrado | Coordinador | Encuestas completadas (o SLA vencido) |
| 12 | **Cerrado** | Liquidando | N/A | Coordinador | BIFM ejecutado. Pago al profesional listado. |
| 99 | **Cancelado** | Cualquiera < 08 | N/A | Pac./Coord./Prof. | Disparador de anomalía/incidente. |

---

## 7. Ciclo Operativo Completo (Golden Path)

### 7.1. Solicitud
- **Objetivo:** Recolectar la necesidad del paciente.
- **Responsable:** Paciente.
- **Entradas:** Síntomas, Dirección, Especialidad requerida.
- **Salidas:** Solicitud en estado `Solicitado`.
- **Reglas:** No se procesa sin dirección y síntomas.
- **Eventos:** Creación exitosa. Alertas: Solicitud duplicada. Escalamiento: Soporte técnico si falla.

### 7.2. Validación
- **Objetivo:** Verificar viabilidad clínica básica y zona de cobertura.
- **Responsable:** Coordinador.
- **Entradas:** Solicitud cruda.
- **Salidas:** Confirmación de viabilidad (`Validando`).
- **Reglas:** Filtro inicial (No emergencias vitales rojas).
- **Alertas:** Síntomas de urgencia vital. Escalamientos: 123 (Ambulancia).

### 7.3. Pago
- **Objetivo:** Asegurar el recaudo.
- **Responsable:** Coordinador.
- **Entradas:** Comprobante del paciente.
- **Salidas:** Estado `Asignando`.
- **Reglas:** Todo servicio debe estar pago (MVP).
- **Eventos:** Comprobante ilegible. Alertas: Fraude detectado. Escalamientos: Rechazo definitivo.

### 7.4. Asignación
- **Objetivo:** Encontrar al profesional idóneo.
- **Responsable:** Coordinador (Apoyado por MCAI).
- **Entradas:** Solicitud pagada.
- **Salidas:** Estado `Asignado`.
- **Reglas:** Solo asignar a profesionales activos y con la especialidad correcta.
- **Eventos:** Asignación enviada. Alertas: No hay profesionales. Escalamientos: Reembolso temporal.

### 7.5. Aceptación
- **Objetivo:** Confirmar disponibilidad real del médico.
- **Responsable:** Profesional.
- **Entradas:** Notificación de Asignación.
- **Salidas:** Confirmación explícita (Mantiene `Asignado` e inicia SLA de viaje).
- **Reglas:** Debe aceptar dentro del SLA.
- **Eventos:** Acepta / Rechaza. Alertas: Vencimiento de SLA. Escalamientos: Reasignación por Coordinador.

### 7.6. Desplazamiento
- **Objetivo:** Traslado seguro y trazable al domicilio.
- **Responsable:** Profesional.
- **Entradas:** Aceptación.
- **Salidas:** Estado `En Camino`.
- **Reglas:** Obligación de usar geolocalización.
- **Eventos:** Tráfico/Retraso. Alertas: Desviación de ruta. Escalamientos: Llamada del Coordinador.

### 7.7. Llegada
- **Objetivo:** Confirmación presencial.
- **Responsable:** Profesional.
- **Entradas:** Estado En Camino.
- **Salidas:** Estado `En Sitio`.
- **Reglas:** Solo activable a menos de X metros del domicilio.
- **Eventos:** Paciente no atiende. Alertas: Exceso de TME. Escalamientos: Coordinador autoriza retirada.

### 7.8. Atención
- **Objetivo:** Acto médico o terapéutico per se.
- **Responsable:** Profesional.
- **Entradas:** Estado En Sitio.
- **Salidas:** Estado `En Atención`.
- **Reglas:** Exclusividad del acto.
- **Eventos:** Hallazgo crítico. Alertas: Tiempo de atención excedido. Escalamientos: Apoyo médico (Interconsulta).

### 7.9. Historia Clínica
- **Objetivo:** Documentación médico-legal.
- **Responsable:** Profesional.
- **Entradas:** Datos de la atención.
- **Salidas:** RIPS / HC firmada.
- **Reglas:** No se puede cerrar sin completar campos obligatorios.
- **Alertas:** Omisión de firma. Escalamientos: Retención de pago por HC incompleta.

### 7.10. Cierre Clínico
- **Objetivo:** Finalizar el involucramiento directo del profesional.
- **Responsable:** Profesional.
- **Entradas:** HC guardada.
- **Salidas:** Estado `Finalizando`.
- **Reglas:** Inmutabilidad de la HC tras este paso.

### 7.11. Encuesta
- **Objetivo:** Medir calidad y calcular ICV.
- **Responsable:** Paciente y Profesional (Sistema acciona).
- **Entradas:** Cierre Clínico.
- **Salidas:** Estado `Liquidando`.
- **Reglas:** Obligatorias para liberar pago.
- **Alertas:** Demora en responder.

### 7.12. Liquidación
- **Objetivo:** Cálculo contable (BIFM).
- **Responsable:** Coordinador.
- **Entradas:** ICV, Costo Base.
- **Salidas:** Monto adeudado al profesional.

### 7.13. Cierre Administrativo
- **Objetivo:** Archivo definitivo.
- **Responsable:** Coordinador.
- **Entradas:** Liquidación procesada.
- **Salidas:** Estado `Cerrado`.

---

## 8. Escenarios Obligatorios (Excepciones)

A continuación se define el proceder operativo de VitaHome para incidentes, desviaciones y crisis. Para ahorrar espacio, se utiliza un formato estructurado:

1. **Profesional no responde**
   - *¿Qué ocurre?* Vence el SLA de aceptación.
   - *¿Quién decide?* Sistema (alerta) -> Coordinador.
   - *¿Qué cambia?* `Asignado` a `Reasignando`.
   - *Registro/Alertas:* Alerta roja en Coordinador. Penalización ICV por abandono.
   - *Módulos:* Agenda, MCAI, Auditoría.
   - *Prohibido:* Dejar al paciente esperando sin notificar.

2. **Profesional rechaza**
   - *¿Qué ocurre?* Profesional declina voluntariamente el servicio.
   - *¿Quién decide?* Profesional.
   - *¿Qué cambia?* `Rechazado` -> `Asignando`.
   - *Registro/Alertas:* Registro en HC administrativa. Alerta a Coordinador para reasignar.
   - *Prohibido:* Penalizar al profesional si el rechazo es fundamentado y dentro del SLA.

3. **Profesional acepta y cancela**
   - *¿Qué ocurre?* Abandono post-compromiso.
   - *¿Quién decide?* Profesional -> Coordinador ratifica.
   - *¿Qué cambia?* `Asignado/En Camino` -> `Asignando`.
   - *Registro/Alertas:* Falta grave. Fuerte impacto en ICV. Alerta máxima a Coordinación.
   - *Prohibido:* Que el profesional delegue el servicio a un tercero por fuera de VitaHome.

4. **Paciente cancela antes de asignación**
   - *¿Qué ocurre?* Retracto temprano.
   - *¿Quién decide?* Paciente.
   - *¿Qué cambia?* `Validando` -> `Cancelado`.
   - *Registro/Alertas:* Motivo de cancelación registrado. Reembolso total.
   - *Prohibido:* Cobrar penalidades.

5. **Paciente cancela después de asignación**
   - *¿Qué ocurre?* Retracto tardío (Médico en camino).
   - *¿Quién decide?* Paciente.
   - *¿Qué cambia?* `En Camino` -> `Cancelado`.
   - *Registro/Alertas:* Aviso urgente a Profesional para detener trayecto.
   - *Módulos:* BIFM (Para calcular penalidad de reembolso).
   - *Prohibido:* Reembolso 100% (Se debe cubrir lucro cesante del profesional).

6. **Paciente no está presente**
   - *¿Qué ocurre?* Profesional llega y nadie abre.
   - *¿Quién decide?* Coordinador (autoriza retiro tras vencer TME).
   - *¿Qué cambia?* `En Sitio` -> `Cancelado (No Show)`.
   - *Registro/Alertas:* GPS del médico como prueba. Foto de fachada.
   - *Prohibido:* Que el profesional se retire inmediatamente sin autorización del Coordinador.

7. **Dirección incorrecta**
   - *¿Qué ocurre?* Paciente ingresó mal la nomenclatura o ciudad.
   - *¿Quién decide?* Coordinador (media entre partes).
   - *¿Qué cambia?* Modificación de metadata (No cambia estado si es cerca) o `Cancelado` si es inviable.
   - *Prohibido:* Modificar la dirección sin registrar el cambio en auditoría.

8. **Profesional llega tarde**
   - *¿Qué ocurre?* Brecha del SLA de llegada.
   - *¿Quién decide?* Sistema (automático) -> Paciente evalúa.
   - *Registro/Alertas:* Alerta amarilla a Coordinador.
   - *Módulos:* Motor ICV (Impacto negativo en encuesta).
   - *Prohibido:* Falsificar la geolocalización.

9. **Profesional nunca llega**
   - *¿Qué ocurre?* Ausencia absoluta sin reporte.
   - *¿Quién decide?* Coordinador.
   - *¿Qué cambia?* `En Camino` -> `Cancelado`.
   - *Registro/Alertas:* Falla crítica. Bloqueo preventivo del profesional en la plataforma.
   - *Prohibido:* Cobrar el servicio al paciente.

10. **Profesional solicita apoyo**
    - *¿Qué ocurre?* Duda clínica o procedimental.
    - *¿Quién decide?* Coordinador (Canaliza con Director Médico).
    - *Registro/Alertas:* Ticket interno de soporte.
    - *Prohibido:* Abandonar al paciente mientras se espera respuesta.

11. **Profesional solicita ambulancia**
    - *¿Qué ocurre?* Urgencia no reportada previamente.
    - *¿Quién decide?* Profesional (Urgencia Vital 123) / Coordinador (Logística).
    - *¿Qué cambia?* `En Atención` -> `Finalizando (Traslado)`.
    - *Prohibido:* Retrasar el llamado al 123 esperando autorización de la plataforma.

12. **Profesional solicita laboratorio / Farmacia**
    - *¿Qué ocurre?* Formulación post-atención.
    - *¿Quién decide?* Profesional prescribe.
    - *¿Qué cambia?* Generación de orden anexa a la HC.
    - *Prohibido:* Entregar medicamentos no avalados o cobrarlos en efectivo por fuera del BIFM.

14. **Profesional solicita segunda opinión**
    - *¿Qué ocurre?* Caso clínico complejo.
    - *¿Quién decide?* Profesional activa red de apoyo.
    - *Prohibido:* Dar diagnósticos definitivos graves sin seguridad clínica.

15. **Profesional solicita hospitalización / Detecta urgencia**
    - *¿Qué ocurre?* Remisión a urgencias.
    - *¿Quién decide?* Profesional emite orden de remisión.
    - *Registro:* Remisión médica obligatoria adjunta a HC.

17. **Profesional pierde internet / GPS**
    - *¿Qué ocurre?* Caída de conectividad.
    - *¿Quién decide?* Profesional atiende, Coordinador regulariza post-evento.
    - *¿Qué cambia?* Cierre de HC en diferido (Offline mode PWA).
    - *Prohibido:* Suspender la atención médica por falta de red.

19. **Profesional reporta accidente / Agresión**
    - *¿Qué ocurre?* Siniestro laboral o violencia de usuarios.
    - *¿Quién decide?* Profesional se retira, Coordinador bloquea cuenta del paciente.
    - *¿Qué cambia?* `En Atención` -> `Cancelado (Agresión)`.
    - *Alertas:* Alerta roja. Policía (123) y ARL.
    - *Prohibido:* Obligar al profesional a permanecer en el sitio.

21. **Paciente cambia ubicación**
    - *¿Quién decide?* Coordinador aprueba viabilidad operativa.
    - *Prohibido:* Cambiar ciudad sin generar nueva solicitud.

22. **Paciente rechaza tratamiento / firmar**
    - *¿Quién decide?* Paciente (Principio de Autonomía).
    - *Registro:* Acta de desistimiento (Consentimiento Informado negativo) firmada por testigo.
    - *Prohibido:* Forzar procedimiento.

24. **Paciente fallece**
    - *¿Qué ocurre?* Éxitus letalis en domicilio.
    - *¿Quién decide?* Profesional certifica (o levanta acta a forense).
    - *¿Qué cambia?* `En Atención` -> `Finalizado (Fallecimiento)`. Protocolo legal activo.

25. **Coordinador cambia profesional / Cancela atención**
    - *¿Quién decide?* Coordinador (Autoridad Operativa).
    - *Registro:* Auditoría estricta de la razón del cambio.
    - *Prohibido:* Cambiar arbitrariamente a un médico sin justificación que beneficie al paciente.

27. **Atención supera tiempo esperado**
    - *¿Qué ocurre?* SLA de TMC vencido.
    - *¿Quién decide?* Sistema alerta a Coordinador (posible complicación).
    - *Prohibido:* Cortar la atención abruptamente.

28. **Profesional detecta Fraude / Violencia Intrafamiliar / Abuso Infantil / Enf. Transmisible**
    - *¿Qué ocurre?* Hallazgos legales/epidemiológicos de notificación obligatoria.
    - *¿Quién decide?* Profesional escala a entes gubernamentales (SIVIGILA / ICBF / Fiscalía).
    - *Registro:* Alerta interna confidencial al Coordinador.
    - *Prohibido:* Ocultar la información por solicitud del paciente o familiares.

32. **Se requiere seguimiento / Nueva visita / Atención virtual**
    - *¿Qué ocurre?* Fin de la fase aguda, inicio de control.
    - *¿Quién decide?* Profesional lo sugiere en HC, Paciente decide si compra.
    - *Registro:* Orden médica anexa recomendando servicios.

---

## 9. Incidentes Operativos y Clasificación

| Severidad | Descripción | Ejemplos | Intervención requerida |
|---|---|---|---|
| **Bajo** | No afecta la clínica ni la finanza. | Retrasos menores (tráfico), errores de tipeo corregibles. | Profesional / Soporte Nivel 1. |
| **Medio** | Afecta tiempos o facturación pero no salud. | Fallas de pago, caídas de internet, paciente no está en casa. | Coordinador operativo. |
| **Alto** | Riesgo de deterioro de salud o pérdida financiera grave. | Profesional no llega, agresiones verbales, cancelaciones tardías masivas. | Director Médico / PMO. |
| **Crítico**| Riesgo de muerte, demanda legal, cibernética. | Urgencia vital no reportada, fallecimiento, caída de base de datos, agresión física. | CTO / CEO / Entes Estatales. |
