# 🏥 Política de Inicio de Atención (Clinical Encounter Policy)

> **Documento Oficial de Referencia**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO  
> **Estado:** Aprobado para Diseño - Pendiente Autorización CTO para Desarrollo

---

## 1. Objetivo
Establecer las reglas sistémicas, condiciones operativas y restricciones que rigen el momento exacto en el que un Profesional inicia formalmente la prestación del servicio médico (acto clínico) hacia un paciente dentro de la plataforma VitaHome.

## 2. Alcance
Esta política regula exclusivamente la transición de estado desde que una cita está `Programada` (o `En_Camino`) hasta que ingresa al estado `En_Curso`. Abarca las validaciones de modalidad (Virtual, Presencial), el comportamiento ante ausencias y los registros de auditoría asociados al tiempo.

## 3. Condiciones para iniciar una atención
Para que el sistema permita al Profesional presionar el botón "Iniciar Atención", deben cumplirse estas validaciones concurrentes:
- La solicitud debe estar en estado `Programada` o `En_Camino`.
- La hora actual del servidor debe coincidir con la ventana de tolerancia de la cita (ej. desde 15 minutos antes hasta el fin de la franja horaria original).
- El pago de la solicitud debió haber sido validado previamente por el Coordinador (ya asegurado por el flujo del MCAI).
- El profesional no puede tener otra atención simultánea en estado `En_Curso`.

## 4. Estados Permitidos en esta fase
- `Programada`: La cita fue aceptada y espera su hora de ejecución.
- `En_Camino`: (Opcional/Exclusivo Presencial) El profesional ha notificado su desplazamiento.
- `En_Curso`: El acto clínico ha iniciado y el reloj de la consulta está corriendo.
- `Paciente_Ausente`: Terminación anómala generada por el profesional.
- `Cancelada`: Terminación anómala por inasistencia del profesional o cancelación de última hora.

## 5. Restricciones Previas
- **Bloqueo Prematuro:** El sistema deshabilitará el botón "Iniciar Atención" si el profesional intenta pulsarlo horas o días antes de la fecha pautada.
- **Multitarea Prohibida:** Un profesional solo puede tener una (1) solicitud en estado `En_Curso` a la vez.

## 6. Inicio Oficial del Acto Clínico
El inicio formal se materializa cuando el profesional hace clic en "Iniciar Atención".
En ese milisegundo:
1. El estado muta a `En_Curso`.
2. Se libera el acceso a la toma de notas / evolución clínica básica de esa sesión.
3. Se notifica al paciente (visualmente en su portal) que su atención ha comenzado oficialmente.

## 7. Registro Obligatorio de Timestamps
El servidor (no el dispositivo del usuario) debe registrar de forma inmutable:
- `timestamp_llegada` (Si se usó "En Camino").
- `timestamp_inicio`: El momento exacto de transición a `En_Curso`.
Estos valores son críticos para resolver disputas de facturación, penalizaciones y cálculos del ICV (puntualidad).

## 8. Diferencias por Modalidad
- **Presencial (Domicilio/Consultorio)**:
  - Tiene disponible el estado intermedio opcional `En_Camino`.
  - El inicio de atención requiere que ambas partes estén físicamente presentes en la dirección o consultorio registrados.
- **Virtual**:
  - No existe el estado `En_Camino`.
  - El profesional debe proporcionar o utilizar el enlace externo acordado (Zoom, Meet) y pulsar "Iniciar Atención" cuando el paciente se conecta.

## 9. Paciente Ausente (No-Show)
Si en el momento pautado el paciente no se presenta (o no abre la puerta/enlace) tras un tiempo de gracia estipulado:
- El profesional pulsa "Marcar Paciente Ausente".
- La solicitud se cierra y pasa directo al ciclo de Liquidación (el profesional cobra el servicio por haber acudido).
- El ICV del paciente recibe una penalidad severa.

## 10. Profesional Ausente (No-Show)
Si llega la hora de la cita y expira el tiempo total de la franja sin que el profesional cambie el estado a `En_Curso`:
- El sistema alerta al Coordinador (Alerta Naranja).
- Si se confirma el abandono, la solicitud se marca `Cancelada` por el Coordinador.
- El ICV del profesional sufre impacto crítico.
- El paciente recibe compensación completa en VitaCredits o reasignación de emergencia (BIFM / MCAI).

## 11. Llegadas Tardías
- **Profesional Tarde**: Si el profesional inicia la atención fuera de los primeros X minutos (tolerancia), el sistema lo permite, pero registra el `timestamp_inicio` para auditoría. Esta impuntualidad impactará algorítmicamente su ICV tras el cierre, sin impedir la prestación de salud del paciente.

## 12. Reglas para habilitar la Historia Clínica (Notas de Evolución)
- La interfaz que permite al profesional escribir las notas o cierre clínico del servicio **sólo** se habilita si la solicitud está en estado `En_Curso`.
- Durante los estados previos (`Programada`, `Notificada`), el profesional sólo puede "Leer" el síntoma original, pero no escribir o adjuntar reportes.

## 13. Restricciones posteriores al inicio
Una vez que la solicitud entra en estado `En_Curso`:
- No puede devolverse a `Programada` o `Pendiente_Asignacion`.
- La única salida posible es presionar el botón "Cerrar Servicio" (Regla Congelada #8) o la terminación anómala por fuerza mayor documentada por el Coordinador.

## 14. Auditoría Obligatoria
- **Base de Datos:** El cambio a `En_Curso` registra el IP, Usuario y Timestamp del Servidor.
- En caso de reclamo del paciente ("El médico nunca llegó"), el equipo de QA/Coordinación verificará estos registros inmutables.

## 15. Integraciones Futuras (Post-MVP)
> **Advertencia de Alcance:** Las siguientes herramientas quedan fuera del MVP 1.0. No se debe programar ninguna infraestructura para ellas en esta iteración.
- **Validación por Biometría/Firma:** El inicio requerirá una firma digital del paciente en el dispositivo del médico o lectura de huella.
- **Validación por GPS (Geocerca):** El botón "Iniciar Atención" sólo se habilitará si el GPS del profesional coincide con las coordenadas de la dirección del paciente (Validación Anti-Fraude Domiciliaria).

---

## 16. Diagramas Mermaid

### 16.1 Flujo Lógico del Inicio de Atención
```mermaid
stateDiagram-v2
    [*] --> Programada: Fecha de cita en progreso
    
    Programada --> Verificacion_Temporal: Profesional Clic Iniciar
    
    state Verificacion_Temporal {
        Hora_Correcta --> Validacion_Concurrencia
        Hora_Prematura --> Denegado: "Aún no es hora"
    }
    
    Validacion_Concurrencia --> En_Curso: Sin citas activas
    Validacion_Concurrencia --> Denegado_Concurrente: "Tiene otra cita abierta"
    
    En_Curso --> Habilitacion_Notas: Desbloquea Evolución Clínica
    En_Curso --> Finalizada: Profesional Cierra Cita
    
    Programada --> Paciente_Ausente: Reporte tras tiempo de gracia
    Programada --> Cancelada_Falta_Medico: Timeout sin Iniciar
```

### 16.2 Transacción de Seguridad Backend
```mermaid
sequenceDiagram
    participant P as Profesional
    participant B as Backend VitaHome
    participant BD as Base de Datos (Auditoría)
    
    P->>B: POST /atencion/{id}/iniciar
    B->>BD: Validar estado == 'Programada'
    B->>BD: Validar Count(En_Curso) == 0
    
    alt Fuera de ventana de tiempo
        B-->>P: Error 403: Fuera de horario permitido
    else Validaciones Correctas
        BD->>BD: UPDATE Estado = 'En_Curso'
        BD->>BD: INSERT Log_Timestamp(Inicio_Real)
        B-->>P: 200 OK: Interfaz Clínica Desbloqueada
    end
```

---

## 17. Reglas Congeladas del Producto (Scope MVP 1.0)
El inicio y transcurso de la atención respeta el modelo original:
1. Los pagos serán validados manualmente.
2. La consulta virtual utilizará enlaces externos (El profesional es libre de pegar su link al iniciar).
3. Los profesionales son creados por el coordinador.
4. Los pacientes pueden registrar beneficiarios.
5. Los pacientes pueden registrar múltiples direcciones.
6. Los horarios son semanales con bloqueos.
7. Los slots se generan dinámicamente.
8. **El médico debe cerrar el servicio.** (La única forma de salir del estado En_Curso establecido en este documento).
9. La calificación es obligatoria.
10. Máximo 3 servicios pendientes de calificación.
