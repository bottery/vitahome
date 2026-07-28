# Convención de Nomenclatura en Vistas (View Naming Convention)

Para garantizar la estabilidad del motor de renderizado y la legibilidad del código, se establecen las siguientes convenciones para las variables pasadas a las Vistas.

## Variables Reservadas (Prohibidas)
Basado en el ADR-011, está estrictamente **prohibido** inyectar variables desde el controlador con los siguientes nombres:
- `$view`
- `$layout`
- `$data`
- `$request`
- `$response`
- `$session`
- `$content`

## Variables Permitidas y Recomendadas
Las variables deben ser sustantivos descriptivos, en minúsculas y snake_case si son compuestas. Deben reflejar exactamente la entidad o colección de dominio que representan.

- **Para colecciones/listas:** Pluralizar el nombre de la entidad.
  - `$pacientes`
  - `$solicitudes_pendientes`
  - `$estadisticas`
- **Para entidades únicas:** Singular.
  - `$paciente`
  - `$solicitud`
  - `$perfil_profesional`
- **Para configuraciones/metadatos de UI:**
  - `$page_title`
  - `$breadcrumbs`
  - `$active_menu`

## Buenas Prácticas
1. **Desempaquetado Limpio:** Envíe las variables desestructuradas desde el controlador para evitar llamadas profundas innecesarias en la vista.
   - *Incorrecto:* `$this->render('vista', ['payload' => $datos_complejos])` y luego usar `$payload['usuario']->nombre`.
   - *Correcto:* `$this->render('vista', ['usuario' => $datos_complejos['usuario']])` y usar `$usuario->nombre`.
2. **Cero Lógica en Vista:** La vista no debe crear variables nuevas que deriven de cálculos complejos. Las transformaciones deben hacerse en el Service.

## Ejemplos
```php
// Controller (Correcto)
$this->render('admin/usuarios/index', [
    'page_title' => 'Gestión de Usuarios',
    'usuarios' => $service->getUsuariosPaginados(),
    'filtros_activos' => $request->getQueryParams()
]);

// Controller (Incorrecto - Violación de ADR-011)
$this->render('admin/usuarios/index', [
    'data' => $service->getUsuariosPaginados() // FATAL: Colisión con el Framework
]);
```
