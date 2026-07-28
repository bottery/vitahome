# 📋 Auditoría de Integración — Panel del SuperAdministrador (Sprint 1.0)

**Fecha:** 2026-06-25  
**Auditor:** QA VitaHome  
**Alcance:** Menú Lateral (Sidebar) y su coherencia con Router, Controllers, Services y Views.

---

## 1. Análisis de Opciones del Menú Lateral (Sidebar)

### 📊 Dashboard (`admin/dashboard`)
- **Existe la ruta:** Sí (`config/routes.php`)
- **Carga correctamente:** Sí (HTTP 200)
- **Funcionalidad:** Parcial.
- **Hallazgo (Contratos/Servicios):** En `AdminDashboardService`, el contrato de `accesos_rapidos` define varios módulos con la bandera `'disponible' => true` (ej. `admin/pacientes`, `admin/finanzas`, `admin/coordinadores`). Estos módulos no han sido desarrollados, por lo que los accesos rápidos en la vista conducen a Errores 404. Deberían apuntar a `admin/usuarios` o estar marcados como `false`.
- **Clasificación:** 🟠 Medio

### 👥 Usuarios (`admin/usuarios`)
- **Existe la ruta:** Sí
- **Carga correctamente:** Sí (HTTP 200)
- **Funcionalidad:** Completa (Certificado en Slice 6.2).
- **Clasificación:** ✅ Sin hallazgos

### ⚙️ Configuración (`admin/configuracion`)
- **Existe la ruta:** No (Ruta huérfana)
- **Carga correctamente:** No (HTTP 404)
- **Hallazgo:** El enlace en el Sidebar apunta a una ruta inexistente. No existe controlador, vista ni servicio asociado.
- **Funcionalidad:** No implementada.
- **Clasificación:** 🔴 Alto (Enlace roto visible en producción)

### 📈 Reportes (`admin/reportes`)
- **Existe la ruta:** No (Ruta huérfana)
- **Carga correctamente:** No (HTTP 404)
- **Hallazgo:** El enlace en el Sidebar apunta a una ruta inexistente. Carece de backend y frontend.
- **Funcionalidad:** No implementada.
- **Clasificación:** 🔴 Alto (Enlace roto visible en producción)

### 🎫 Tickets Soporte (`admin/tickets`)
- **Existe la ruta:** No (Ruta huérfana)
- **Carga correctamente:** No (HTTP 404)
- **Hallazgo:** Enlace roto.
- **Funcionalidad:** No implementada.
- **Clasificación:** 🔴 Alto (Enlace roto visible en producción)

### 💳 Pagos (`admin/pagos`)
- **Existe la ruta:** No (Ruta huérfana)
- **Carga correctamente:** No (HTTP 404)
- **Hallazgo:** Enlace roto.
- **Funcionalidad:** No implementada.
- **Clasificación:** 🔴 Alto (Enlace roto visible en producción)

### 📋 Solicitudes (`admin/solicitudes`)
- **Existe la ruta:** Sí
- **Carga correctamente:** Sí (HTTP 200)
- **Funcionalidad:** Completa (Certificado en Slice 6.3).
- **Clasificación:** ✅ Sin hallazgos

### 🩺 Profesionales (`admin/profesionales`)
- **Existe la ruta:** No (Ruta huérfana)
- **Carga correctamente:** No (HTTP 404)
- **Hallazgo:** Enlace roto en el Sidebar. (Nota: La gestión de profesionales se realiza a través de `admin/usuarios`, o bien es un módulo futuro. Si es futuro, debería ocultarse o deshabilitarse).
- **Funcionalidad:** No implementada.
- **Clasificación:** 🔴 Alto (Enlace roto visible en producción)

---

## 2. Coherencia Estructural y Contratos

1. **Rutas Huérfanas y Enlaces Rotos:** 
   El componente `sidebar.php` (líneas 123-148) expone rutas estáticas para 5 módulos que el Router (`config/routes.php`) desconoce por completo. Dado que el Sidebar no implementa una lógica de `disponible => false` o `coming_soon => true` (como sí lo hace el Dashboard), el usuario final experimentará Errores 404 al navegar.

2. **Diferencias entre Contratos de Datos y Vistas:**
   El `AdminDashboardService` expone un arreglo de `accesos_rapidos` donde inyecta `'disponible' => true` para módulos como "Pacientes", "Profesionales", "Coordinadores" y "Finanzas", proveyendo rutas (`?route=admin/pacientes`) que no existen. La vista los renderiza como links clickeables, llevando inevitablemente al HTTP 404.

3. **Ausencia de Componentes MVC:**
   Para las rutas `admin/configuracion`, `admin/reportes`, `admin/tickets`, `admin/pagos` y `admin/profesionales` no se han detectado:
   - Controladores (`App\Controllers\...`)
   - Servicios (`App\Services\...`)
   - Vistas (`views/admin/...`)

---

## 3. Conclusión de la Auditoría

El Panel Administrativo sufre de **exposición prematura de características (Feature Leakage)**. La base de los Slices 6.1, 6.2 y 6.3 funciona perfectamente a nivel interno, pero la integración a través del menú de navegación expone módulos fantasma que deterioran la experiencia del usuario final, dando la impresión de un sistema inestable.

Se recomienda la creación de un Hotfix de Integración para sincronizar los enlaces del Sidebar y los Accesos Rápidos del Dashboard con la realidad del `Router`, deshabilitando o eliminando temporalmente las rutas no implementadas.
