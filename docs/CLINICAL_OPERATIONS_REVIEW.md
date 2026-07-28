# Clinical Operations Review — VitaHome MVP

**Rol Evaluador:** Clinical Operations Auditor  
**Enfoque:** Flujo Operativo, Journey de Usuarios, Experiencia y Reglas de Negocio  
**Fecha:** 2026-07-04  

Este documento audita el comportamiento operativo del sistema VitaHome, abstrayéndose completamente del código (PHP/SQL) para centrarse en los procesos reales en campo (Pacientes, Coordinadores, Profesionales).

---

## 1. Riesgos Operativos (Operational Risks)

### 1.1 Ausentismo Inesperado (No-Show)
- **Problema:** El flujo operativo (Journey del Profesional) solo contempla un "camino feliz": el profesional llega, pulsa *Iniciar Atención* y luego *Finalizar Atención*.
- **Riesgo:** Si el paciente no se encuentra en el domicilio o rechaza el servicio en puerta, el profesional no tiene una acción operativa formal para registrar una "Visita Fallida" o "Paciente Ausente". Esto dejaría la solicitud atascada en estado *Asignada* o *En Curso*, bloqueando la agenda del médico y evitando la liberación del recurso.

### 1.2 Pérdida de Datos Clínicos (Offline Storage)
- **Problema:** La política oficial (`CLINICAL_RECORD_POLICY.md`) dicta que los borradores de la historia clínica se guardan en el dispositivo móvil del médico (`localStorage`) y no existe endpoint de "Guardar Borrador" en el servidor.
- **Riesgo:** Si el profesional limpia la caché, cambia de dispositivo por falta de batería o el navegador sufre un refresco forzado severo, toda la evolución clínica digitada en campo se perderá irremediablemente, obligándolo a reescribir de memoria.

### 1.3 Calidad de Adjuntos Móviles
- **Problema:** El límite estricto de carga por archivo es de 5 MB.
- **Riesgo:** Las cámaras de los teléfonos modernos capturan fotos (ej. heridas, recetas previas, exámenes) que superan fácilmente los 5 MB. Si la PWA no implementa una compresión pre-carga en Javascript, el profesional experimentará constantes bloqueos al intentar subir evidencia clínica.

---

## 2. Cuellos de Botella (Bottlenecks)

### 2.1 Asignación Manual Pura
- **Problema:** El Coordinador es el único árbitro de asignación.
- **Impacto:** Al no existir un modelo de *Broadcasting* (estilo Uber) ni asignación automática por cercanía o algoritmo, el Coordinador debe cruzar manualmente la especialidad, la disponibilidad y la ubicación. A medida que escale el volumen de citas diarias, el Centro Operativo se saturará, demorando los tiempos de respuesta al paciente.

### 2.2 Validación Financiera Previa
- **Problema:** El flujo indica que el Coordinador debe *Validar Pago* antes de *Asignar*.
- **Impacto:** Si la confirmación de transferencias o pasarelas de pago requiere revisión humana, el paciente quedará en una sala de espera administrativa indefinida. Las citas urgentes pueden verse frustradas por los tiempos de validación contable.

### 2.3 Rechazos en Cascada
- **Problema:** El profesional tiene un flujo de "Aceptar / Rechazar" solicitud.
- **Impacto:** Si el profesional rechaza, la solicitud rebota a la bandeja del Coordinador. En picos de alta demanda, una misma solicitud puede sufrir un efecto ping-pong, exigiendo intervención humana múltiple hasta conseguir un profesional que acepte.

---

## 3. Inconsistencias (Inconsistencies)

### 3.1 Cancelación vs. Tránsito
- **Inconsistencia:** La regla de negocio indica "24 horas mínimas para cancelación". Sin embargo, si es una solicitud inmediata (o un servicio agendado de emergencia), y el médico ya se encuentra "En Ruta", no hay un estado transaccional que proteja el pago por el tiempo/transporte del profesional si el paciente fuerza una cancelación por canales de soporte. 

### 3.2 Tasa de Respuesta en Encuestas de Calidad (CQTP)
- **Inconsistencia:** El Motor de Cierre Administrativo (ACE) valida que la encuesta haya sido *generada* para dar por concluido el ciclo de la solicitud. No exige que sea *respondida*.
- **Consecuencia Operativa:** Como el paciente no tiene ningún incentivo ni bloqueo que lo obligue a responder, la mayoría de los expedientes se cerrarán administrativamente con encuestas "Pendientes" ignoradas. La data de CQTP será estadísticamente irrelevante.

### 3.3 Offline UX vs. Roadmap
- **Inconsistencia:** La arquitectura UX define a VitaHome Mobile como una herramienta para entornos de movilidad (donde la señal 4G falla). Sin embargo, el "Offline Avanzado mediante Service Workers" está relegado a la Fase 13 (Post-MVP). 
- **Consecuencia:** Durante el MVP, los médicos en zonas de baja cobertura no podrán interactuar fluidamente con la app para *Iniciar* o *Finalizar* atenciones.

---

*Nota: Esta auditoría es netamente operativa. No contiene ni sugiere refactorización de bases de datos o código backend, enfocándose en la resolución humana y estructural de la clínica.*
