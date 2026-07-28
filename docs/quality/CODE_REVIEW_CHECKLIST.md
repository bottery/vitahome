# 🔍 Code Review Checklist (Previo a QA)

Lista de verificación exhaustiva técnica para revisiones de código pares antes del proceso oficial de QA.

## 🏛️ Arquitectura (10)
- [ ] Las dependencias fluyen hacia adentro (Controllers -> Services -> Models).
- [ ] No hay consultas SQL dentro de los Controladores.
- [ ] No hay consultas SQL dentro de las Vistas.
- [ ] Las Vistas no modifican el estado de la aplicación.
- [ ] Cada clase tiene una única responsabilidad (Single Responsibility Principle).
- [ ] Los Servicios no dependen de variables superglobales (e.g. `$_POST`).
- [ ] Uso exclusivo de constantes globales (`BusinessConstants`) para valores de negocio.
- [ ] La estructura de directorios respeta el MVC oficial.
- [ ] Ausencia de dependencias de terceros prohibidas por la política del proyecto.
- [ ] Se reutilizan componentes y layouts en la capa de vista.

## 🛡️ Seguridad (10)
- [ ] Uso exclusivo de sentencias preparadas (Prepared Statements) con PDO.
- [ ] Validación de token CSRF en todas las peticiones POST/PUT/DELETE.
- [ ] Contraseñas manipuladas únicamente mediante `password_hash()` y `password_verify()`.
- [ ] Protección contra XSS mediante escape de salida en todas las vistas (`htmlspecialchars`).
- [ ] Middleware de Autenticación correctamente asignado en rutas protegidas.
- [ ] Middleware de Roles validando permisos según actor.
- [ ] Datos de entrada validados en tipo, formato y longitud (Input Validation).
- [ ] No se exponen IDs secuenciales en URIs sensibles sin autorización apropiada.
- [ ] Los mensajes de error de base de datos no se muestran en producción.
- [ ] Regeneración de IDs de sesión implementada post-login/privilege-escalation.

## ⚙️ Framework Core (8)
- [ ] Rutas registradas correctamente usando el Router centralizado.
- [ ] Peticiones gestionadas exclusivamente a través de la clase `Request`.
- [ ] Respuestas generadas a través de la clase `Response`.
- [ ] Lectura/Escritura de sesión mediante la clase `Session`.
- [ ] Uso de `Config::get()` para recuperación de variables de entorno.
- [ ] Uso de excepciones estándar del framework para manejo de errores comunes.
- [ ] Transacciones controladas explícitamente en el Model para operaciones complejas.
- [ ] Autoloader utilizado sin declaraciones `require` o `include` manuales.

## ⚡ Performance (7)
- [ ] Consultas SQL optimizadas evitando N+1 (eager loading donde aplique o uniones).
- [ ] Tablas de base de datos indexadas en columnas críticas (claves foráneas, búsquedas).
- [ ] Ausencia de bucles anidados pesados con procesamiento redundante.
- [ ] Archivos estáticos cargados eficientemente sin bloqueo de renderizado.
- [ ] Assets estáticos gestionados por el Service Worker (Caché).
- [ ] No se cargan todos los registros a memoria para contar o filtrar.
- [ ] Uso adecuado de tipos de datos en la base de datos (e.g., INT vs VARCHAR).

## 🛠️ Mantenibilidad (10)
- [ ] Funciones/Métodos no superan una longitud cognitiva razonable (max ~20-30 líneas).
- [ ] Código estrictamente tipado (`declare(strict_types=1);` + type hinting).
- [ ] Nombres de variables y métodos descriptivos, sin abreviaciones crípticas.
- [ ] Código formateado bajo estándar PSR-12.
- [ ] Eliminación de código muerto o comentado ("zombie code").
- [ ] Manejo de errores controlados (`try-catch`) logueando contexto.
- [ ] No hay "Magic Numbers", todo externalizado en enumeraciones o constantes.
- [ ] Ausencia de sentencias `echo` o `print_r` de debug olvidadas.
- [ ] Complejidad ciclomática mantenida al mínimo (evitar anidaciones profundas de `if`).
- [ ] Cumplimiento de las convenciones de nombres de la base de datos (snake_case).

## 📄 Documentación (5)
- [ ] Comentarios PHPDoc en métodos públicos de Services y Models.
- [ ] Lógica de negocio atípica explicada mediante comentarios de bloque.
- [ ] Documentos de diseño/arquitectura del Slice actualizados si hubo cambios.
- [ ] Registro de auditoría documentado para las nuevas operaciones críticas.
- [ ] Configuración adicional reflejada en los manuales de despliegue si aplica.
