# Estándar de Retorno para Services (Service Return Standard)

Todos los métodos dentro de la capa `Service` deben adherirse a los siguientes contratos estándar de salida, asegurando consistencia consumible tanto para los Controllers web como para futuras APIs.

## 1. Listado con Paginación Oficial (DA-13)
Cualquier petición que devuelva múltiples registros paginados debe retornar un array asociativo con exactamente dos claves: `data` y `pagination`.
```php
// Ejemplo de retorno de $service->obtenerSolicitudes()
return [
    'data' => [
        (object)['id' => 1, 'estado' => 'pendiente'],
        (object)['id' => 2, 'estado' => 'en_curso']
    ],
    'pagination' => [
        'page' => 1,
        'per_page' => 20,
        'total' => 145,
        'pages' => 8
    ]
];
```

## 2. Detalle de Entidad (Single Item)
Las consultas de un único registro deben retornar un objeto estándar (`stdClass`) o la instancia del `Model` estructurada, o lanzar una excepción si no existe.
```php
// Ejemplo de retorno de $service->obtenerDetalle(1)
return (object) [
    'id' => 1,
    'codigo' => 'VH-2026-001',
    'status' => (object)[ 'id' => 'pendiente', 'name' => 'Pendiente', 'badge' => 'warning' ],
    'paciente' => (object)[ 'nombre' => 'Juan', 'apellido' => 'Pérez' ]
];
// En caso de no encontrar: throw new ResourceNotFoundException();
```

## 3. Dashboards y Resúmenes (Múltiples Módulos)
Cuando un servicio agrupa datos de múltiples fuentes (como en un dashboard), debe usar un array asociativo semántico.
```php
// Ejemplo de retorno de $dashboardService->getKpis()
return [
    'kpis' => [
        'usuarios_activos' => 1500,
        'ingresos_mes' => 5000000.00
    ],
    'charts' => [
        'atenciones_semana' => [...]
    ]
];
```

## 4. Manejo de Errores y Operaciones de Mutación
- **Éxito:** Las operaciones POST/PUT que finalizan con éxito deben retornar `void`, un booleano `true`, o el ID/Objeto del recurso creado.
- **Fallo:** Está **PROHIBIDO** retornar arrays del tipo `['status' => 'error', 'message' => 'Falla']`. 
- **Estándar:** Si ocurre una violación de regla de negocio o error de validación, el Service **DEBE** lanzar una excepción descriptiva (`BusinessException`, `ValidationException`), la cual será capturada por el Controller.
