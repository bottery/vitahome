# 🧠 Motor de Confianza y Asignación Inteligente (MCAI)

> **Documento Oficial de Referencia**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO  
> **Estado:** Aprobado - Arquitectura MVP 1.0  

---

## 1. Objetivo del MCAI
El Motor de Confianza y Asignación Inteligente (MCAI) es el núcleo lógico encargado de conectar a los pacientes con los profesionales de salud ideales. Su objetivo es garantizar asignaciones seguras, eficientes y de alta calidad mediante un sistema basado en la reputación, el comportamiento histórico y la continuidad asistencial, minimizando la intervención manual y optimizando el tiempo de respuesta.

## 2. Principios del Negocio
- **Seguridad y Confianza**: Priorizar profesionales y pacientes con historiales de buen comportamiento.
- **Continuidad Asistencial**: Privilegiar la relación médico-paciente a largo plazo.
- **Meritocracia**: Los profesionales con mejor desempeño (alta calificación, puntualidad) reciben prioridad en la asignación de servicios.
- **Transparencia**: Las reglas de calificación y asignación deben ser claras para todas las partes.
- **Autonomía con Supervisión**: El sistema automatiza las asignaciones basándose en reglas, pero el Coordinador mantiene el poder de auditar y reasignar manualmente en casos críticos.

## 3. Ciclo de Vida Completo de una Solicitud
1. **Creación**: El paciente genera la solicitud especificando la especialidad, fecha, hora y ubicación.
2. **Evaluación**: El MCAI analiza la solicitud y pre-selecciona a los candidatos basándose en los criterios de asignación.
3. **Notificación**: Se alerta al profesional seleccionado o a un grupo reducido de candidatos prioritarios.
4. **Respuesta (Aceptación/Rechazo)**: El profesional acepta la solicitud o la rechaza (lo que activa la búsqueda del siguiente en prioridad).
5. **Confirmación**: La solicitud pasa al estado de asignada. Se notifican los detalles a ambas partes.
6. **Ejecución**: El profesional atiende la solicitud en el lugar y hora pactados, y registra el cierre del servicio.
7. **Calificación**: Ambas partes proceden con la encuesta obligatoria.
8. **Cierre y Actualización**: Se procesan las calificaciones, se recalcula el Índice de Confianza y la solicitud se da por finalizada.

## 4. Roles Involucrados
- **Paciente**: Actor principal que origina la solicitud, recibe el servicio, realiza el pago y evalúa al profesional.
- **Profesional**: Ejecuta el servicio de salud, acepta o rechaza asignaciones, cierra el servicio y evalúa al paciente.
- **Coordinador**: Administra el sistema, da de alta profesionales, valida pagos, interviene en reasignaciones manuales y atiende disputas.
- **SuperAdministrador**: Tiene acceso integral a las configuraciones globales, gestión de parámetros del MCAI y logs de auditoría completos.

## 5. Índice de Confianza VitaHome (ICV)
El ICV es el indicador cualitativo y cuantitativo del comportamiento de los usuarios en la plataforma.
- **Componentes Automáticos**: Miden el comportamiento operacional sin intervención humana. Incluye puntualidad, tiempos de respuesta, cancelaciones tardías, inasistencias y volumen de rechazos (en el caso de profesionales).
- **Encuestas**: Refleja la percepción de la otra parte tras la ejecución del servicio (calidad, trato, ambiente).
- **Forma de Cálculo (Conceptual)**: El ICV inicia en un estado base neutral. Se calcula mediante una fórmula ponderada donde los resultados de las encuestas incrementan o reducen gradualmente el valor, mientras que las infracciones operativas graves (ej. inasistencias sin aviso) generan penalizaciones directas y automáticas que reducen drásticamente la puntuación.

## 6. Encuestas
La encuesta es el mecanismo principal de retroalimentación cualitativa. Es un paso **obligatorio**. Un usuario no puede tener más de 3 servicios pendientes de calificación; superar este límite bloquea su operatividad en la plataforma.
- **Paciente → Profesional**: Evalúa aspectos como la puntualidad del profesional, el trato humano, la claridad en la comunicación y la calidad clínica percibida.
- **Profesional → Paciente**: Evalúa el trato recibido, la veracidad de la información clínica previa brindada en la solicitud y la idoneidad del entorno para el servicio.

## 7. Motor de Prioridad
Es el subsistema del MCAI encargado de ordenar a los profesionales candidatos. Evalúa, en el siguiente orden de jerarquía:
1. **Profesional Preferente**: Identificador explícito de continuidad asistencial.
2. **Índice de Confianza VitaHome (ICV)**: A mayor puntuación, mayor prioridad.
3. **Disponibilidad y Cumplimiento de Agenda**: Ajuste preciso de los horarios requeridos contra los bloques de disponibilidad y cercanía geográfica (para servicios presenciales).
4. **Carga de Trabajo Balanceada**: Se evita monopolizar servicios distribuyendo equitativamente entre profesionales con ICV similar para mantener la motivación de toda la base médica.

## 8. Profesional Preferente (Continuidad Asistencial)
Si un paciente quedó satisfecho con un servicio, puede marcar a ese médico/profesional como "Preferente". Para futuras solicitudes en la misma especialidad, el MCAI se saltará el Motor de Prioridad general e intentará asignar y notificar directamente a este profesional primero. Si no está disponible, el MCAI retoma el flujo de búsqueda general. Esto garantiza que se fomente la continuidad en los tratamientos.

## 9. VitaCredits
Los VitaCredits funcionan como el sistema de fidelización y compensación dentro de la plataforma.
- **Política de Cancelaciones**: Si un paciente cancela fuera de las ventanas permitidas, se aplica una penalidad.
- **Compensación y Créditos**: Si un profesional cancela de imprevisto o no se presenta, el paciente recibe VitaCredits como compensación por las molestias. Estos créditos se pueden utilizar como saldo a favor en futuros servicios, mitigando la insatisfacción y reteniendo al usuario.

## 10. Reglas de Negocio Especiales
- **Profesional rechaza**: El MCAI marca la solicitud y automáticamente pasa al siguiente profesional de la lista de prioridad. Múltiples rechazos seguidos por parte de un profesional pueden afectar su ICV.
- **Paciente cancela**: Según la cercanía a la cita, se aplican reglas de penalización en el ICV y posibles cargos financieros. La solicitud se aborta y se libera el slot del profesional.
- **Reasignaciones**: Si el profesional original cancela, la solicitud no empieza desde cero. Se etiqueta con prioridad **Urgente** y el MCAI busca asignarla al siguiente candidato con la mayor inmediatez posible.
- **Asignación manual por Coordinador**: El coordinador tiene privilegios para anular las decisiones del MCAI (override). Puede asignar un profesional específico para resolver contingencias, quedando este evento documentado permanentemente.

## 11. Auditoría
El MCAI no es una caja negra. Cada acción, cálculo de prioridad, envío de notificación, aceptación o rechazo genera un log inmutable. El sistema guarda la fecha/hora (timestamp), el actor (usuario o proceso interno), el estado anterior y el nuevo estado. Esto es fundamental para que soporte técnico y administración puedan reconstruir cualquier flujo en caso de reclamos.

## 12. Casos Futuros Previstos
La arquitectura actual debe contemplar integraciones futuras (Post-MVP), entre ellas:
- Inclusión de IA para la lectura avanzada de síntomas y pre-diagnóstico de asignación.
- Asignación dinámica basada en GPS para ruteo de profesionales en el campo.
- Cálculo de ICV incorporando formación continua y certificaciones externas.

---

## 13. Diagramas Mermaid

### 13.1 Flujo de una Solicitud
```mermaid
stateDiagram-v2
    [*] --> Pendiente: Solicitud Creada (Paciente)
    Pendiente --> EnAsignacion: MCAI Evaluando
    EnAsignacion --> Asignada: Profesional Acepta
    Asignada --> EnCurso: Inicia el Servicio
    EnCurso --> PorCalificar: Profesional Cierra Servicio
    PorCalificar --> Completada: Ambas Partes Califican
    Completada --> [*]
    
    Pendiente --> Cancelada: Paciente Cancela
    Asignada --> Cancelada: Paciente Cancela
    EnAsignacion --> Cancelada: Sin Candidatos (Revisión Manual)
```

### 13.2 Flujo de Asignación
```mermaid
flowchart TD
    A[Inicio Asignación] --> B{¿Paciente tiene\nProfesional Preferente?}
    B -- Sí --> C[Notificar a Preferente]
    C --> D{¿Acepta?}
    D -- Sí --> E[Asignación Exitosa]
    D -- No --> F[Filtro por Especialidad y Disponibilidad]
    B -- No --> F
    F --> G[Ordenar por ICV - Motor de Prioridad]
    G --> H[Notificar al Primer Candidato]
    H --> I{¿Acepta?}
    I -- Sí --> E
    I -- No --> J[Registrar Rechazo en ICV]
    J --> K[Notificar al Siguiente Candidato]
    K --> I
```

### 13.3 Flujo de Calificaciones
```mermaid
sequenceDiagram
    participant P as Paciente
    participant S as MCAI (Sistema)
    participant M as Profesional
    
    M->>S: Cierra el servicio
    S->>P: Habilita Encuesta Obligatoria
    S->>M: Habilita Encuesta Obligatoria
    
    par Calificación Paciente
        P->>S: Envía evaluación del profesional
    and Calificación Profesional
        M->>S: Envía evaluación del paciente
    end
    
    S->>S: Recalcula ICV Paciente
    S->>S: Recalcula ICV Profesional
    S->>S: Estado Final -> Completada
```

### 13.4 Flujo de Reasignación
```mermaid
flowchart TD
    A[Servicio ya Asignado] --> B{Profesional Cancela}
    B --> C[Aplicar Penalización Severa al ICV Profesional]
    C --> D[Generar Compensación en VitaCredits para Paciente]
    D --> E[Etiquetar Solicitud como URGENTE]
    E --> F[MCAI reinicia ciclo de asignación con prioridad alta]
    F --> G[Notificar al Coordinador de la alerta]
```

---

## 14. Glosario del Negocio
- **MCAI**: Motor de Confianza y Asignación Inteligente. Lógica central de distribución de servicios.
- **ICV**: Índice de Confianza VitaHome. Valor reputacional de cada usuario en el sistema.
- **Continuidad Asistencial**: Principio clínico de mantener el mismo profesional a lo largo del historial del paciente.
- **Profesional Preferente**: Elección explícita de continuidad que permite saltar el motor de prioridad general.
- **VitaCredits**: Moneda virtual de compensación y saldo a favor dentro del ecosistema VitaHome.

## 15. Reglas Congeladas del Producto (Scope MVP 1.0)
El MCAI debe funcionar respetando estrictamente las siguientes reglas inmutables:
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
