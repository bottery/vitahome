# Lista Definitiva de Funcionalidades Pendientes (MVP)

**War Room 001**  
**Documento:** MVP_PENDING_FEATURES.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

Esta es la lista exhaustiva, cerrada e innegociable de lo que se debe programar para poder declarar que el desarrollo del MVP 1.0 ha finalizado. No se aceptarán nuevos requerimientos comerciales que excedan este listado hasta la Versión 1.1.

---

## 1. Dominio Paciente (Patient Experience)
- **Desarrollo del Dashboard Principal:** UI del paciente para ver estados, historial activo y notificaciones en vivo del ETA del médico. (Fase 2 de *VitaHome Patient 1.0*).

## 2. Dominio Calidad (CQTP)
- **Motor de Captura de Encuestas Bidireccional (CQTP-01):** Interfaz y endpoint para calificar el servicio de 1 a 5 estrellas al cerrarse clínicamente la atención.
- **Algoritmo ICV (CQTP-02):** Backend cron/worker para recalcular el Índice de Confianza basado en la data de encuestas.

## 3. Dominio Financiero (BIFM)
- **Motor de Liquidaciones (BIFM-02):** Backend lógico para procesar la comisión (take-rate) y definir el monto adeudado al médico tras la ventana de calidad de CQTP.
- **Billetera Transparente Médica (BIFM-03):** UI para el profesional donde visualiza sus servicios completados y saldos pendientes a favor.

## 4. Dominio Operacional (Admin Closure)
- **Consola de Cierre Administrativo:** Interfaz para el Coordinador y backend lógico para evaluar los 4 Gates (Clínico, Operativo, CQTP, BIFM) y archivar los expedientes de manera inmutable (Solo Lectura).

## 5. Dominio Infraestructura (Entorno)
- **Estandarización de Entorno Local (Docker/Config):** Resolución del Go Live Blocker #5. Garantizar que todos los ingenieros y agentes operen bajo un mismo espejo de base de datos e hilos de concurrencia para evitar bloqueos fantasma (Deadlocks).
