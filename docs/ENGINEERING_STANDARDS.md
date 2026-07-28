# ENGINEERING STANDARDS

Estándares técnicos y normativos para la construcción de código dentro del ecosistema VitaHome.

## 1. Patrones Arquitectónicos Obligatorios
- **Separación de Responsabilidades (SoC):** Los Controladores manejan Request/Response, Auth y redirección. Los Servicios (Ej. `CoordinadorService`) centralizan la lógica de negocio. Los Modelos gestionan exclusivamente la persistencia (CRUD PDO).
- **Inyección Transaccional Estricta:** Todo cambio de estado múltiple debe ir en un bloque `beginTransaction() / commit()`. 
- **Fat Services, Skinny Controllers:** Prohibido escribir lógica de negocio, validaciones complejas o queries SQL directos en los Controladores.

## 2. Estándares de Base de Datos
- **Bloqueos Predictivos:** Todo `SELECT ... FOR UPDATE` debe respetar un orden jerárquico global y estricto para evitar Deadlocks, tal como se dictamina en la resolución del NCR0001 (Política de Lock Ordering).
- **Prohibición de Soft Deletes Falsos:** Si un registro no debe borrarse, debe tener un campo `estado` o `deleted_at`, prohibido eliminar físicos de tablas transaccionales.

## 3. Estándares de Seguridad
- **Protección CSRF:** Toda acción de escritura (POST/PUT/DELETE) en la aplicación debe requerir validación de `csrf_token`.
- **Protección IDOR:** Prohibido aceptar un ID por URL/Formulario sin validar antes (vía Backend) que ese registro pertenezca o sea accesible por el Usuario Autenticado. (Confianza Cero en el input).
- **XSS y Sanitización:** Toda salida a HTML debe usar `View::e()` (`htmlspecialchars`). 

## 4. KPIs de Ingeniería (Objetivos)
- **Lead Time (Idea to Code):** < 15 días.
- **Code Review Time:** < 24 horas.
- **Defect Rate Post-Release:** < 5% de casos P1/P2 en los primeros 7 días.
