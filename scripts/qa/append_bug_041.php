<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';

$bugs = <<<EOT

---

### 🔴 BUG-041 — Fatal Error SQL en Paginación de Solicitudes (Búsqueda)

**RESUMEN:**  
En el módulo de Gestión de Solicitudes (`AdminSolicitudesController`), cuando se ejecuta una búsqueda por texto (`search=algo`), la capa de servicio `SolicitudAdminService` inyecta las cláusulas de filtro en la consulta `COUNT(*)` para calcular el total de páginas. Sin embargo, la consulta de COUNT no tiene declarados los `JOIN` hacia las tablas `pacientes` y `usuarios` (`up`), pero la cláusula `WHERE` intenta filtrar por `up.nombre LIKE ...` y `up.apellido LIKE ...`.
Esto resulta en un error fatal SQL `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'up.nombre' in 'where clause'`, provocando la caída completa de la página y el quiebre de la funcionalidad de búsqueda.

**OBJETIVO:**  
Permitir búsquedas por código de solicitud o nombre de paciente sin provocar un volcado de base de datos.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Rompe por completo uno de los casos de uso principales (buscar solicitudes en el panel), resultando en un HTTP 500 y revelando errores SQL internos si la depuración estuviese activa, lo cual también es un riesgo de seguridad de la información.

**RECOMENDACIÓN:**  
Modificar `SolicitudAdminService::getSolicitudesPaginadas`. La consulta de `$countSql` debe incluir los mismos `INNER JOIN` (al menos hacia `pacientes` y `usuarios`) que utiliza la consulta principal de extracción de datos, o la función de `buildFilters` debe manejar el COUNT de manera distinta.
EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
