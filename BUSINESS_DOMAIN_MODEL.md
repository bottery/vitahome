# 🏛️ Modelo de Dominio de Negocio — VitaHome MVP 1.0

> **Documento Oficial de Referencia**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO, Arquitecto de Datos  
> **Estado:** Aprobado - Arquitectura MVP 1.0  

Este documento define la estructura conceptual del negocio de VitaHome. No aborda la capa de persistencia (tablas SQL) ni el código, enfocándose puramente en las entidades funcionales y sus interacciones.

---

## 1. Entidades Principales

El ecosistema VitaHome se compone de las siguientes entidades de negocio:
1. **Paciente**
2. **Beneficiario**
3. **Dirección**
4. **Profesional**
5. **Coordinador**
6. **Solicitud**
7. **Atención (Servicio)**
8. **Especialidad**
9. **Modalidad**
10. **Pago**
11. **VitaCredits**
12. **Calificación (Encuesta)**
13. **Auditoría**
14. **ICV (Índice de Confianza VitaHome)**

---

## 2. Responsabilidad de cada Entidad

- **Paciente**: Persona que se registra en la plataforma, demanda servicios médicos, efectúa los pagos y proporciona retroalimentación.
- **Beneficiario**: Familiar o tercero dependiente del paciente principal que recibe físicamente la atención (cuando el servicio no es para el paciente titular).
- **Dirección**: Ubicación física validada donde se ejecuta una atención presencial.
- **Profesional**: Especialista de la salud autorizado para ejecutar atenciones. Gestiona su disponibilidad y provee retroalimentación del paciente.
- **Coordinador**: Administrador operativo que habilita cuentas de profesionales, valida pagos y gestiona excepciones en las asignaciones.
- **Solicitud**: Petición formal de un servicio de salud, con fecha, hora, especialidad y modalidad. Es el estado temporal antes de ser asignada.
- **Atención (Servicio)**: La materialización de la solicitud una vez que un profesional la acepta. Representa el evento clínico.
- **Especialidad**: Área de conocimiento o rama de la medicina (ej. Medicina General, Fisioterapia).
- **Modalidad**: Forma de prestación del servicio (Presencial o Virtual).
- **Pago**: Registro transaccional que asegura la cobertura económica de la solicitud antes de su ejecución.
- **VitaCredits**: Sistema de saldos a favor del paciente, utilizados como compensación o para cubrir futuros servicios.
- **Calificación**: Instrumento de medición (encuesta) que evalúa el resultado de la atención para alimentar el ICV.
- **Auditoría**: Registro inmutable de trazabilidad de todos los eventos críticos del sistema.
- **ICV**: Métrica calculada que representa el nivel de reputación y prioridad de Pacientes y Profesionales.

---

## 3. Relaciones entre Entidades y 6. Reglas de Negocio

- **Paciente ↔ Beneficiario (1:N)**: Un paciente puede registrar uno o múltiples beneficiarios. *Regla:* Las solicitudes pueden hacerse a nombre del titular o de un beneficiario.
- **Paciente ↔ Dirección (1:N)**: Un paciente puede tener múltiples ubicaciones guardadas.
- **Paciente ↔ Solicitud (1:N)**: El paciente es el originador exclusivo de la solicitud.
- **Paciente / Profesional ↔ ICV (1:1)**: Cada usuario tiene un índice único y dinámico.
- **Profesional ↔ Especialidad (1:N)**: Un profesional es habilitado por el Coordinador en una o más especialidades.
- **Solicitud ↔ Especialidad (1:1)**: Toda solicitud requiere exactamente una especialidad.
- **Solicitud ↔ Modalidad (1:1)**: La solicitud se define como Presencial o Virtual al momento de crearse.
- **Solicitud ↔ Pago (1:1)**: *Regla:* Una solicitud no entra al MCAI (Asignación) si el pago no ha sido validado manualmente por el Coordinador.
- **Solicitud ↔ Atención (1:1)**: Una solicitud exitosa muta a estado de Atención tras ser aceptada por el profesional.
- **Atención ↔ Profesional (N:1)**: El profesional es el encargado exclusivo de ejecutar la atención asignada.
- **Atención ↔ Calificación (1:2)**: *Regla:* Toda atención completada exige obligatoriamente dos calificaciones cruzadas.
- **Paciente ↔ VitaCredits (1:1)**: El paciente posee una billetera virtual consolidada.

---

## 4. Ciclo de Vida de las Entidades Core

- **Paciente/Profesional**: `Registro` → `Activo` → (En caso extremo) `Suspendido`.
- **Solicitud**: `Creada` → `Pendiente de Pago` → `Pagada (Validada)` → `Pendiente de Asignación (MCAI)` → `Asignada` (Se convierte en Atención) o `Cancelada`.
- **Atención**: `Programada` → `En Curso` → `Finalizada` → `Calificada`.
- **Pago**: `Reportado` → `En Revisión` → `Validado` o `Rechazado`.
- **Calificación**: `Pendiente` → `Completada` (Impacta ICV).

---

## 5. Dueños de Procesos

¿Qué entidad tiene la autoridad sobre cada flujo?
- **Creación de Profesionales**: `Coordinador`.
- **Creación de Solicitudes y Beneficiarios**: `Paciente`.
- **Validación Económica (Pagos)**: `Coordinador`.
- **Asignación de Atenciones**: `MCAI` (Proceso del sistema basado en ICV y disponibilidad).
- **Inicio y Cierre de la Atención**: `Profesional`.
- **Emisión de Calificaciones**: `Paciente` y `Profesional`.
- **Override/Reasignación Manual**: `Coordinador`.

---

## 7. Diagramas Mermaid del Dominio

### Diagrama de Clases Conceptuales (Dominio)
```mermaid
classDiagram
    class Paciente {
        +registrarBeneficiario()
        +crearSolicitud()
        +realizarPago()
        +calificarProfesional()
    }
    class Beneficiario {
        +recibirServicio()
    }
    class Direccion {
    }
    class Profesional {
        +aceptarAsignacion()
        +rechazarAsignacion()
        +cerrarAtencion()
        +calificarPaciente()
    }
    class Coordinador {
        +darAltaProfesional()
        +validarPago()
        +intervenirAsignacion()
    }
    class Solicitud {
        +estado (Creada, Pagada, Asignada)
        +fechaHora
    }
    class Atencion {
        +estado (Programada, Finalizada)
    }
    class Especialidad {
    }
    class Modalidad {
    }
    class Pago {
        +comprobante
        +estado (Pendiente, Validado)
    }
    class ICV {
        +puntuacionGlobal
    }
    class VitaCredits {
        +saldoAcumulado
    }
    class Calificacion {
        +puntuacion
        +comentarios
    }

    Paciente "1" *-- "0..*" Beneficiario
    Paciente "1" *-- "1..*" Direccion
    Paciente "1" o-- "0..*" Solicitud
    Paciente "1" -- "1" ICV
    Paciente "1" -- "1" VitaCredits
    
    Profesional "1" -- "1" ICV
    Profesional "1" o-- "1..*" Especialidad
    
    Solicitud "1" -- "1" Especialidad
    Solicitud "1" -- "1" Modalidad
    Solicitud "1" -- "1" Pago
    Solicitud "1" -- "0..1" Atencion
    
    Atencion "0..*" -- "1" Profesional
    Atencion "1" *-- "2" Calificacion
```

### Relaciones del MCAI (Flujo Simplificado de Asignación)
```mermaid
erDiagram
    SOLICITUD ||--o{ MCAI_EVALUACION : procesa
    MCAI_EVALUACION }o--|| PROFESIONAL : evalua_candidato
    MCAI_EVALUACION ||--|| ICV : prioriza_por
    MCAI_EVALUACION ||--o| ATENCION : genera
```

---

## 8. Casos Especiales
- **Profesional Preferente**: Si el Paciente selecciona Continuidad Asistencial, la `Solicitud` crea un lazo temporal directo con el `Profesional` antes de pasar por el embudo estándar del MCAI.
- **Reasignaciones Múltiples**: Si varios profesionales rechazan, la `Solicitud` mantiene un historial de rechazos en la entidad `Auditoría` para penalizar los respectivos `ICV`, antes de convertirse en `Atención`.
- **Bloqueo Operativo**: Si un `Paciente` o `Profesional` acumula 3 `Atenciones` sin `Calificación`, se bloquea la creación o aceptación de nuevas `Solicitudes`.

---

## 9. Glosario del Dominio
- **Dominio de Negocio**: Conjunto estructurado de reglas, entidades y procesos que representan la operativa real de la empresa VitaHome.
- **Entidad**: Concepto fundamental del negocio con ciclo de vida y reglas propias.
- **Relación**: Interacción funcional entre dos o más entidades del negocio.
- **Dueño de Proceso**: Actor autorizado para cambiar el estado de una entidad principal.

---

## 10. Reglas Congeladas del Producto (Scope MVP 1.0)
Estas reglas son inmutables y modelan de forma obligatoria las relaciones definidas:
1. Los pagos serán validados manualmente por el Coordinador.
2. La consulta virtual (Modalidad Virtual) utilizará enlaces externos (no videollamada integrada).
3. Los profesionales son creados exclusivamente por el Coordinador.
4. Los pacientes pueden registrar múltiples beneficiarios.
5. Los pacientes pueden registrar múltiples direcciones.
6. Los horarios de los profesionales son semanales con bloqueos explícitos.
7. Los slots de tiempo se generan dinámicamente según la agenda.
8. El médico (Profesional) es el único que debe cerrar el servicio (Atención).
9. La calificación es un proceso obligatorio.
10. Máximo 3 servicios pendientes de calificación para permitir nueva operatividad.
