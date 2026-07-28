# 🏛️ Diseño de Arquitectura — Vertical Slice 6.3

**Módulo:** Centro de Control Administrativo (Épica 06) — Gestión de Solicitudes Operativas
**Estado:** Arquitectura en Revisión por CTO

---

## 1. Incorporación de Decisiones del CTO

### DA-11: Snapshot Operativo
Cada solicitud recuperada debe encapsular el estado operativo íntegro de la cita para liberar a la Vista (Frontend) de lógica de cálculo de estados.
- **Estado Actual:** Estado actual del servicio (`pendiente`, `pago_pendiente`, `en_curso`, `completada`, etc.).
- **Tiempo en Estado:** Cálculo de la diferencia entre `updated_at` y `now()`.
- **Fecha del Último Cambio:** Representación ISO 8601 del último evento que mutó la solicitud.
- **Prioridad:** Nivel de atención de la solicitud (e.g., calculada base en cercanía de la fecha o urgencia del caso).
*Nota:* Toda esta data se calcula y ensambla directamente en el `SolicitudAdminService` (Capa Backend).

### DA-12: Contrato Estable
Todos los objetos de dominio, como los estados, deben enviarse estructurados:
```json
"status": {
    "id": "pago_pendiente",
    "name": "Pago Pendiente",
    "badge": "warning"
}
```
Se utilizará una constante de negocio (`SolicitudStatusEnum` o un array de configuraciones en `BusinessConstants`) para mapear el ID de la base de datos hacia su objeto completo antes de ser enviado a la vista.

### DA-13: Paginación Oficial
Todas las respuestas de tablas (Office/Admin) respetarán estrictamente el siguiente esquema de contrato de datos para estandarizar módulos futuros:
```json
{
    "data": [...],
    "pagination": {
        "page": 1,
        "per_page": 20,
        "total": 145,
        "pages": 8
    }
}
```

---

## 2. Arquitectura MVC y Responsabilidades

### Models
- `Solicitud`: Encargado única y exclusivamente de la persistencia de las solicitudes. Contendrá los métodos para contar y consultar registros puros.
- *Restricción:* Sin uniones mágicas ni formateos de fecha. Solo interactúa con PDO devolviendo `stdClass` o arrays.

### Services (`SolicitudAdminService`)
El **corazón de la lógica de negocio**. Sus responsabilidades son:
1. Validar parámetros de paginación y filtros (limpiados por Request).
2. Solicitar al Model la obtención paginada.
3. Transformar los datos planos del Model aplicando la **DA-11** (Snapshot) y **DA-12** (Contrato de Estado).
4. Ensamblar la respuesta en la estructura exacta dictada por **DA-13**.

### Controllers (`AdminSolicitudesController`)
- **Responsabilidad:** Ultra-delgado. Recibe la petición HTTP, llama al Service y despacha la respuesta a la Vista.
- **Flujo:**
  1. Instancia `SolicitudAdminService`.
  2. Pasa los parámetros `$_GET` sanitizados mediante la clase `Request`.
  3. Ejecuta `$service->getSolicitudesPaginadas($filtros, $pagina, $limite)`.
  4. Envía el array estructurado hacia la Vista (o retorna JSON si fuera un endpoint).

### Views (`admin/solicitudes/index.php`, `admin/solicitudes/detalle.php`)
- Componentes 100% pasivos. Iteran sobre la estructura dictaminada en **DA-13** y aplican renderizado HTML seguro (`htmlspecialchars`).
- No realizarán ningún tipo de verificación (`if ($solicitud->estado == 'pendiente')`); solo utilizarán la metadata provista (`$solicitud->status->badge`).

---

## 3. Consultas y Prevención de N+1

**El Problema N+1:** Si por cada solicitud listada el sistema busca al paciente o al profesional individualmente, una página de 20 resultados requerirá 41 consultas.

**Solución (Capa Model):**
El método `obtenerPaginadas` implementará un único `JOIN` estratégico:
```sql
SELECT 
    s.*, 
    p.nombre AS paciente_nombre, 
    p.apellido AS paciente_apellido, 
    m.nombre AS profesional_nombre, 
    m.apellido AS profesional_apellido
FROM solicitudes s
INNER JOIN pacientes p ON s.paciente_id = p.id
INNER JOIN profesionales m ON s.profesional_id = m.id
WHERE [filtros]
ORDER BY s.created_at DESC
LIMIT :offset, :limit
```
Se realizarán como máximo **2 consultas por request**:
1. `SELECT COUNT(id) FROM solicitudes ...` (Para la estructura pagination.total y pagination.pages).
2. La consulta `JOIN` principal (Para la estructura data).

---

## 4. Paginación y Filtros

**Filtros Autorizados:**
- `estado` (String exacto).
- `fecha_desde` / `fecha_hasta` (Rango DATE).
- `search` (Búsqueda Full Text o `LIKE` sobre código de solicitud o nombre de paciente).

La clase `Request` se usará para obtener estas variables, asignando fallbacks seguros. `SolicitudAdminService` delegará la construcción del `WHERE` dinámico al `Model` usando bindings PDO (`?` o `:params`) de forma segura.

---

## 5. Seguridad y Middleware

1. **Rutas Protegidas:** Todas las peticiones deben pasar por `AuthMiddleware` y `RoleMiddleware` exigiendo Nivel 4 (Admin).
2. **CSRF:** Requerido en mutaciones (`POST`, `PUT`, `DELETE`).
3. **Escalamiento de Directorios:** Parámetros de ordenamiento o filtrado validados estáticamente por listas blancas (`in_array`).
4. **Data Leakage:** El Service limpiará cualquier hash, token o información sensible del paciente/profesional que pueda venir del `JOIN` pero que no competa a la tabla maestra.

---

## 6. Rutas Definidas

| Método | Endpoint | Acción (Controller) |
|--------|----------|---------------------|
| GET | `admin/solicitudes` | `index` |
| GET | `admin/solicitudes/ver` | `show` |
| POST | `admin/solicitudes/cambiar-estado`| `updateStatus` (Con CSRF y Auditoría) |

---

## 7. Performance y Escalabilidad

- **Índices en BD:** Verificar la existencia de índices compuestos en `(estado, created_at)` y llaves foráneas `paciente_id`, `profesional_id` de la tabla `solicitudes` para garantizar que el motor de MySQL ordene eficientemente sin cargar toda la tabla en memoria.
- **Cache en memoria:** Para alto volumen, las constantes de estado y configuración de insignias (badges) vivirán estáticamente en el código PHP para ahorrar un salto a la base de datos de configuraciones.

---

## 8. Análisis de Riesgos (QA y Architecture)

### 🔴 Riesgos de Arquitectura
1. **Acoplamiento de Lógica en Vista:** Si la Vista ignora el campo `status.badge` dictaminado y decide recalcular el color con CSS directo asumiendo los estados. (Se auditará en Code Review).
2. **Filtros Complejos (LIKE %search%):** Si la tabla de solicitudes crece masivamente, el filtro de búsqueda abierta bloqueará los hilos de MySQL. Si ocurriera, se deberá migrar a índices FULLTEXT o Search Engines externos; pero para el MVP el índice convencional soportará bien.

### 🟡 Riesgos de QA
1. **Paginación desfasada:** Fallos matemáticos en `(page - 1) * per_page` resultando en omisión de registros o páginas vacías.
2. **Valores Nulos en Tiempos:** Manejo incorrecto en la capa Service del cálculo de "Tiempo en estado" si `updated_at` es nulo o idéntico a `created_at`.
3. **Pérdida de la Cadena de Paginación al Filtrar:** Que los enlaces generados de "Página 2" no sostengan la query string de los filtros actuales. El componente Frontend de paginación debe replicar la cadena GET.
