# Arquitectura de Negocio — Cierre Administrativo

**Documento:** ADMIN_CLOSURE_ARCHITECTURE.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

Este documento define la estructura lógica, las reglas de compuerta (gates) y la experiencia de usuario (storyboard) de los Coordinadores durante el Cierre Administrativo.

---

## 1. Validaciones Obligatorias (The Closing Gates)
Para que el sistema permita transicionar el caso a `Archivado`, el motor administrativo verificará secuencialmente:
1. **Gate Clínico:** ¿Existe un registro de Historia Clínica con marca de tiempo y firma digital del profesional asignado? (Sí).
2. **Gate Operativo:** ¿El tiempo de atención fue razonable y no se generaron tickets críticos de soporte (Agresiones/123)? (Sí).
3. **Gate Calidad (CQTP):** ¿La encuesta fue completada OR el SLA de espera expiró? (Sí).
4. **Gate Financiero (BIFM):** ¿El estado financiero de la solicitud es "Liquidado" y el pago está asociado a un lote transferido? (Sí).

*Si algún Gate falla, el caso se enlista en el panel de "Excepciones" del Coordinador para resolución manual.*

---

## 2. Criterios Oficiales de Cierre
- **Principio de Inmutabilidad:** Una vez aplicado el Cierre Administrativo, ningún usuario (Paciente, Médico o Coordinador) puede alterar los datos del servicio.
- **Trazabilidad de Auditoría:** El cierre siempre documenta el Timestamp exacto y el responsable (si fue cerrado manualmente por el Coordinador o por el Cron Automático).
- **Independencia Funcional:** El cierre es un estado global de la solicitud que informa a todos los dominios que su ciclo de vida terminó.

---

## 3. Storyboard del Cierre Administrativo (UX Funcional del Coordinador)

### Escena 1: Monitoreo Diario (La Bandeja de Salida)
El Coordinador accede a la pestaña "Cierres Pendientes" en su Dashboard. Ve una tabla con todos los servicios que ocurrieron en los últimos 3 días. Cada fila muestra semáforos para HC, Pago (BIFM) y Calidad (CQTP).

### Escena 2: Detección de Bloqueos
El Coordinador nota que el servicio #4092 tiene un semáforo rojo en "BIFM" porque el médico tiene problemas bancarios. Sabe que no puede cerrar este caso hoy. Lo etiqueta con un comentario: *"Esperando cuenta RUT correcta del Dr."*.

### Escena 3: El Cierre Masivo (Happy Path)
Para los 50 servicios que tienen los 4 semáforos en verde (HC lista, Pagado, Encuesta finalizada), el Coordinador los selecciona.
Aparece un modal de confirmación: *"Va a cerrar definitivamente 50 expedientes. ¿Desea proceder?"*.

### Escena 4: El Archivo
El Coordinador hace clic en "Archivar". Los casos desaparecen de la bandeja operativa. Pasan al módulo de "Historial Histórico". En la App del paciente, la tarjeta del servicio cambia a gris (Inactivo) y se suma a su récord pasado. El ciclo vital E2E ha terminado exitosamente.
