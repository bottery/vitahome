# ⚖️ Política de Aceptación de Servicios (Service Acceptance Policy)

> **Documento Oficial de Referencia**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO  
> **Estado:** Aprobado para Diseño - Pendiente Autorización CTO para Desarrollo  

---

## 1. Objetivo
Establecer las reglas de negocio, límites operativos y consecuencias sistémicas que gobiernan la decisión de un Profesional al recibir una notificación de asignación de servicio por parte del Motor de Confianza y Asignación Inteligente (MCAI), garantizando que las respuestas sean rápidas y confiables para el paciente.

## 2. Alcance
Esta política aplica de manera estricta a todos los profesionales dados de alta en VitaHome. Regula la ventana de tiempo en la que una solicitud se encuentra en estado `Notificada`, abarcando desde la emisión de la alerta hasta que el profesional acepta, rechaza conscientemente o ignora el llamado.

## 3. Ciclo de Aceptación
1. **Emisión**: El MCAI evalúa prioridades y envía la notificación de asignación al profesional preseleccionado.
2. **Evaluación**: El profesional dispone de una ventana de tiempo para revisar la viabilidad (fecha, hora, ubicación, síntoma principal).
3. **Decisión**: El profesional emite su respuesta explícita (Aceptar o Rechazar) a través de la interfaz.
4. **Resolución**: El sistema aplica el cambio de estado, bloquea agendas y recalcula el ICV si procede.

## 4. Estados Permitidos en esta Fase
- `Notificada`: El profesional ha sido alertado. El reloj está corriendo.
- `Programada`: El profesional ha aceptado exitosamente el servicio y se compromete a su ejecución.
- `Rechazada` (Temporal para la solicitud): El profesional declinó. La solicitud se devuelve al MCAI para buscar un sustituto.

## 5. Tiempo Máximo para Responder (Timeout)
Todo profesional tiene un límite estricto parametrizado (ej. **15 minutos**) desde la recepción de la alerta en estado `Notificada` para emitir una respuesta en el sistema. El incumplimiento de este SLA (Acuerdo de Nivel de Servicio) desencadena la regla de "Rechazo Tácito".

## 6. Aceptación
- Es el escenario ideal (Happy Path). El profesional pulsa "Aceptar".
- El estado de la solicitud cambia a `Programada`.
- El sistema reserva automáticamente ese bloque de tiempo en la agenda del profesional para impedir colisiones o dobles reservas (Overlap).

## 7. Rechazo Expreso
El profesional decide conscientemente no tomar el servicio haciendo clic en "Rechazar". Para ejecutar esta acción, la interfaz le obligará a seleccionar una categoría o motivo de rechazo para el registro de auditoría.

## 8. No Respuesta (Rechazo Tácito)
Si expira el Tiempo Máximo sin interacción del profesional:
- El sistema asume un **Rechazo Tácito**.
- La solicitud se revoca y regresa inmediatamente al MCAI.
- Este comportamiento pasivo tiene el mismo peso penalizatorio en el ICV que un rechazo injustificado, pues retrasa la atención al paciente.

## 9. Rechazo Justificado
Aquel rechazo que se ampara en información válida provista en la solicitud pero que es inmanejable para el profesional:
- Ejemplos: Zona de atención declarada de alto riesgo esa misma mañana, imposibilidad de cruzar la ciudad a tiempo por factores climáticos repentinos, o un conflicto ético previo con el paciente.
- **Impacto:** Neutro o mínimo en el ICV (Auditable si se detecta un patrón de abuso).

## 10. Rechazo Injustificado
Rechazo por conveniencia operativa sin causal mayor de fuerza.
- Ejemplos: "No me conviene el pago", "Cambié de opinión", o simplemente no querer desplazarse.
- **Impacto:** Reducción inmediata y punitiva en el Índice de Confianza VitaHome (ICV). Una caída en el ICV significa que el MCAI lo relegará a posiciones inferiores frente a otros colegas en futuras asignaciones rentables.

## 11. Casos de Fuerza Mayor
Eventos como accidentes, enfermedad incapacitante o problemas técnicos severos que impiden incluso presionar el botón de rechazo a tiempo.
- **Flujo:** Tras ocurrir el Timeout, el profesional notifica al Coordinador por canales regulares de soporte. El Coordinador efectúa un "Override" en el módulo de auditoría del BIFM/MCAI, condonando la caída del ICV del profesional por esa solicitud específica.

## 12. Reasignación Automática mediante MCAI
Ante cualquier escenario de rechazo (justificado, injustificado o tácito), la solicitud **nunca** se da de baja:
- Pasa instantáneamente al ciclo de reasignación.
- El MCAI descarta temporalmente a quien rechazó y extrae al siguiente candidato con mayor ICV y disponibilidad.
- Si el "Pool" (banco) de profesionales viables se agota, la solicitud se cataloga como "Fallo de Asignación" y genera una Alerta Naranja en el Dashboard Operativo del Coordinador para intervención manual.

## 13. Impacto en el Índice de Confianza (ICV)
El motor principal del ecosistema basa la prioridad en la fiabilidad del usuario:
- **Aceptar y cumplir:** Fomenta un ICV saludable y lo posiciona primero.
- **Rechazar injustificadamente / Ignorar:** Destruye la reputación algorítmica.

## 14. Auditoría Obligatoria
- **Inmutabilidad de Transacciones:** Todo "clic" en Aceptar, Rechazar, o todo evento de Timeout disparado por CRON, queda grabado con timestamp absoluto de servidor en la base de datos de Auditoría. No se puede borrar, ni siquiera por el Coordinador.

## 15. Restricción de Agenda (Overlap Prevention)
**Regla Operativa Crítica:** Un profesional **NUNCA** podrá completar la acción de Aceptar si los horarios requeridos por la nueva solicitud se superponen con:
a) Una atención que ya tiene en estado `Programada`.
b) Un bloqueo manual (vacaciones/descanso) que configuró previamente en su agenda.
El Backend garantizará esta integridad mediante transacciones y bloqueos de fila de base de datos antes de confirmar el estado.

---

## 16. Diagramas Mermaid

### 16.1 Flujo y Reglas de Aceptación / Rechazo
```mermaid
stateDiagram-v2
    [*] --> Pendiente_Asignacion: Solicitud lista (Validada por Coordinador)
    Pendiente_Asignacion --> Notificada: MCAI escoge candidato (A)
    
    state Notificada {
        [*] --> Temporizador_Activo: Conteo 15 min
    }
    
    Notificada --> Programada: Profesional Clic en ACEPTAR
    Programada --> Cierre_Agenda: Previene superposición (Overlap)
    
    Notificada --> Rechazo_Justificado: Profesional Clic RECHAZAR (Con Motivo Fuerte)
    Notificada --> Rechazo_Injustificado: Profesional Clic RECHAZAR (Por Conveniencia)
    Notificada --> Rechazo_Tacito: Expira el Temporizador (Timeout)
    
    Rechazo_Justificado --> Reasignacion_Inmediata: Impacto Leve en ICV
    Rechazo_Injustificado --> Reasignacion_Inmediata: Impacto Negativo en ICV
    Rechazo_Tacito --> Reasignacion_Inmediata: Impacto Negativo en ICV
    
    Reasignacion_Inmediata --> Pendiente_Asignacion: MCAI busca candidato (B)
```

### 16.2 Transacción Segura de Backend (Prevención de Overlap)
```mermaid
sequenceDiagram
    participant P as Profesional
    participant API as Backend VitaHome
    participant BD as Database
    participant M as MCAI
    
    P->>API: Solicitud ACEPTAR_CITA
    API->>BD: Iniciar Transacción ACID (Row Lock)
    API->>BD: Consulta Slots Ocupados (Agenda)
    
    alt Conflicto de Horarios Detectado
        BD-->>API: Retorna Superposición
        API-->>P: Error 409: Horario ya Ocupado
        API->>M: Notifica Incongruencia, Devuelve Solicitud a Cola
    else Horarios Disponibles
        BD->>BD: UPDATE Solicitud SET Estado = Programada
        BD->>BD: INSERT Bloqueo en Agenda
        BD-->>API: Commit Transacción
        API-->>P: 200 OK: Cita Confirmada
    end
```

---

## 17. Reglas Congeladas del Producto (Scope MVP 1.0)
Este flujo obedece de manera estricta los cimientos ya aprobados:
1. Los pagos serán validados manualmente.
2. La consulta virtual utilizará enlaces externos.
3. Los profesionales son creados por el coordinador.
4. Los pacientes pueden registrar beneficiarios.
5. Los pacientes pueden registrar múltiples direcciones.
6. **Los horarios son semanales con bloqueos.** (Impacta el Overlap).
7. **Los slots se generan dinámicamente.** (Impacta el Overlap).
8. El médico debe cerrar el servicio.
9. La calificación es obligatoria.
10. Máximo 3 servicios pendientes de calificación.
