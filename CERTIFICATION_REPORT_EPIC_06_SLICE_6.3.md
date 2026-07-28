# 📋 Certificación Funcional — Epic 06 (Slice 6.3)

**Módulo:** Gestión de Solicitudes (Centro de Control Administrativo)  
**Fecha de Certificación:** 2026-06-25  
**Auditor:** QA VitaHome  

---

## 1. Alcance de la Certificación
Auditoría funcional y técnica del Vertical Slice 6.3. El objetivo es certificar el comportamiento backend y de capa de servicios (`AdminSolicitudesController`, `SolicitudAdminService`), evaluando el respeto a los contratos de datos, paginación, snapshot, y barreras de seguridad.

## 2. Dictamen Oficial

🔴 **REQUIERE HOTFIX**

La arquitectura de estructuración de contratos de datos (`Patient`, `Professional`, `Snapshot`) fue lograda de manera exitosa, removiendo la fragilidad de los arreglos planos tradicionales. Además, el ruteo y los bloqueos por perfiles operan 100% seguros. No obstante, **el sistema colapsa gravemente ante la acción funcional más importante del listado: La Búsqueda (BUG-041)**.

## 3. Defecto Bloqueante Detectado
- 🔴 **[BUG-041] Fatal Error SQL en Paginación de Búsqueda:**  
Al introducir un término en el campo `search`, la aplicación envía los filtros al `SolicitudAdminService`. Éste acopla exitosamente las sentencias `LIKE` (`up.nombre`, `up.apellido`), pero inyecta el `WHERE` directamente en la consulta de conteo de páginas (`$countSql = "SELECT COUNT(*) FROM solicitudes s {$whereClause}"`). Como la consulta de conteo omite incluir los `INNER JOIN` a `pacientes` y `usuarios`, el motor de base de datos se estrella y derriba el módulo devolviendo un error 500 (`Unknown column 'up.nombre'`).

## 4. Instrucciones para Desarrollo (Requisito para Certificación)
El equipo de ingeniería deberá:
1. **Desacoplar la lógica de filtros del COUNT:**  
Implementar los JOIN necesarios (`pacientes pac ON ...`, `usuarios up ON ...`) dentro del `$countSql` únicamente si el `search` está activo. O bien, si el costo no es excesivamente prohibitivo a esta escala, incluir siempre los JOIN mínimos necesarios para que la cláusula WHERE no reviente por columnas desconocidas.
2. Validar que ninguna otra tabla externa filtrada desde el `WHERE` provoque el mismo error.

El Vertical Slice 6.3 estará listo para una certificación verde en cuanto el BUG-041 sea parcheado.
