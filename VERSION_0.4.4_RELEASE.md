# 🚀 Release Notes — VitaHome MVP v0.4.4

**Fecha de Lanzamiento:** 2026-06-23  
**Fase de Producto:** Beta (Clinical Core)  
**Vertical Slice:** 5.4 — Historia Clínica  
**Estado:** 🟢 Aprobado para QA Final / Staging

---

## 🎯 Objetivo de la Versión

La versión `0.4.4` marca un hito crucial en el desarrollo del Clinical Core (Épica 05). Con esta entrega, se habilita por completo el flujo de cierre de la atención médica. Los profesionales ahora pueden dejar el registro médico formal (Diagnóstico y Tratamiento) junto con la subida de adjuntos (exámenes, imágenes), finalizando la transacción de la solicitud (Transición al Estado `8 - Completada`).

## ✨ Nuevas Funcionalidades

### 1. Historia Clínica y Registro Médico
- **Formulario de Cierre:** Endpoint `POST /profesional/cita/finalizar` habilitado con validación estricta de estado (solo desde `7 - En Curso`).
- **Persistencia Transaccional:** Uso de `beginTransaction` y `commit` para asegurar que el cambio de estado en la solicitud y la inserción del historial médico ocurran como un bloque atómico.
- **Auditoría Clínica:** Se genera automáticamente el registro de auditoría (`finalizar_atencion`) manteniendo la trazabilidad legal del servicio.

### 2. Gestión Segura de Archivos (Adjuntos)
- **Subida Segura:** Soporte para hasta 5MB por archivo con validación de extensiones e inspección de contenido binario mediante `finfo()`.
- **Mitigación de Vulnerabilidades:** Sistema robusto contra inyección de scripts (MIME spoofing) y doble extensión. Los archivos son guardados en rutas relativas protegidas usando `ROOT_PATH` y nombres ofuscados (`clin_...`).

## 🐛 Correcciones (Hotfixes)

- **HOTFIX_004 (BUG-031):** Se resolvió un Error HTTP 500 (Fatal Error) provocado por la llamada a la constante inexistente `BASE_PATH` en la lógica de almacenamiento de archivos. La sustitución por `ROOT_PATH` ha reactivado la creación de Historias Clínicas de manera íntegra, logrando el 100% de éxito en la suite de pruebas automatizadas E2E.

## 🛡️ Notas de Seguridad y QA
- **Cierre Transaccional:** Se validó el aislamiento de la transacción mediante pruebas de concurrencia (doble submit simultáneo). Solo la primera solicitud prevalece, la segunda aborta pacíficamente sin corromper la data ni duplicar la historia clínica.
- **Rollback Seguro:** Las interrupciones simuladas (por tamaño excedido o MIME inválido) detonaron Rollbacks exitosos, previniendo la generación de registros huérfanos.

---
**Firmado por:**
*Juan — Director de Proyecto*  
*CTO VitaHome*
