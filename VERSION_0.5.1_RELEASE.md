# 🚀 Release Notes — Versión 0.5.1

**Fecha de Liberación:** 2026-06-25  
**Épica Principal:** 06 — Centro de Control Administrativo (Slice 6.3)  
**Autorizado por:** CTO (Gate 10)  

---

## 🎯 Resumen Ejecutivo
La versión `0.5.1` extiende las capacidades del SuperAdministrador dentro del ecosistema VitaHome Office. Hemos habilitado el **Panel de Operación General**, brindando visibilidad total, centralizada y en tiempo real sobre el ciclo de vida de cada solicitud médica en curso, y activando la interfaz visual del **Log Global de Auditoría**. En fiel cumplimiento al principio de Inmutabilidad, este panel es 100% de Solo Lectura.

## ✨ Nuevas Funcionalidades (Highlights)
- **Monitoreo de Solicitudes:** Nuevo visor tabular para inspeccionar las atenciones médicas sin necesidad de depender de los tableros del Coordinador. Incluye filtros Server-Side por estado.
- **Transparencia Total (Log de Auditoría):** Exposición gráfica y paginada de la tabla `auditoria`. Todo evento crítico (Auth, CRUD, Pagos) ahora es fiscalizable desde la interfaz, revelando actores, targets, acciones, IPs y timestamps.

## 🛠️ Correcciones y Estabilización (Hotfixes & Bugs)
- **Cierre del BUG-041:** Se mitigó la ruptura de la interfaz (overflow) generada por cadenas de texto extremadamente largas en los *User Agents* o en descripciones JSON de auditoría.
- **Certificación del HOTFIX_010:** Se parcheó el desajuste de zonas horarias en los filtros de búsqueda temporal. Ahora las consultas del backend y frontend convergen unificadamente en `America/Bogota (UTC-5)`.

## 🔒 Auditoría de Seguridad (Gate 8)
- Endpoints securizados para uso exclusivo del Rol ID `4` (SuperAdmin).
- Control de inyección (SQLi) garantizado al migrar la lógica de filtros a PDO Prepared Statements absolutos.

---
*Fin del Comunicado — PMO VitaHome*
