# Implementation Plan — Cierre Administrativo (PMO Perspective)

**Documento:** ADMIN_CLOSURE_IMPLEMENTATION_PLAN.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

Este documento delinea los pasos tácticos requeridos para materializar el Product Slice de "Administrative Closure", habilitando el último engranaje del MVP.

---

## 1. Definición del Product Slice
**Nombre:** Consola de Cierre y Archivo Histórico.  
**Objetivo de Negocio:** Permitir a la Administración de VitaHome depurar la base operativa diaria, archivando los servicios completados para mantener los Dashboards limpios y garantizar el cumplimiento regulatorio de inmutabilidad.

## 2. Fase de Diseño y Validaciones (PMO a Tech)
Dado que la PMO dictamina las reglas de negocio, los equipos de Frontend y Backend deberán ejecutar el siguiente flujo de construcción bajo estricta supervisión de Arquitectura:

### Iteración 1: Estructuración del Estado Global
- Crear la conceptualización del estado `Cerrado Definitivo` transversal a todo el sistema.
- Asegurar que cualquier entidad (Solicitud) en este estado sea de **solo lectura** para los Controladores (Prohibición de Edición).

### Iteración 2: Verificadores de Compuerta (Gates)
- Construir el Job o Servicio interno que verifique las tres dependencias vitales definidas en el Discovery:
  - Validar status en la tabla de Historias Clínicas.
  - Validar status en el motor BIFM.
  - Validar status o expiración de tiempo en CQTP.

### Iteración 3: Interfaz del Coordinador (Dumb UI)
- Proveer al Panel de Coordinador una vista de "Cierres Pendientes".
- Incluir un sistema visual (semáforos o checkmarks) que resuma los resultados de los Gates.
- Incluir la acción de "Archivar Caso".

## 3. Casos de Pruebas Funcionales Obligatorios (QA Business)
Al finalizar la construcción, QA no certificará el Release sin validar que:
1. Intentar cerrar administrativamente un caso sin Historia Clínica arroje un error claro (Hard Block).
2. Intentar cerrar administrativamente un caso no liquidado en BIFM arroje error (Hard Block).
3. Un caso abandonado por el paciente (no llenó encuesta tras 48h) SÍ permita el cierre administrativo.
4. Una vez cerrado, ni el Médico, ni el Paciente, ni el Coordinador puedan modificar los datos del servicio.

## 4. Liberación al Go-Live
Este Product Slice es la piedra angular final. Con la habilitación del Cierre Administrativo, la fábrica puede certificar que VitaHome está listo para llevar a un paciente desde su necesidad inicial hasta su archivo médico-legal definitivo (E2E completado).
