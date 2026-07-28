# Recomendaciones y Plan de Acción (Recommendations)

Para que el proyecto VitaHome obtenga la autorización de salida a Operación Cero, el equipo técnico debe ejecutar **obligatoriamente** el siguiente plan de remediación:

### 1. Resolución de Deadlocks (Prioridad P0)
**Problema:** Orden invertido de locks en transacciones de la tabla `solicitudes` y `profesionales`.
**Solución Requerida:** 
Establecer y documentar una política estricta de jerarquía de bloqueos de base de datos.
- **Regla Universal:** Si se necesitan bloquear múltiples tablas en una transacción, SIEMPRE deben bloquearse en el mismo orden alfabético estricto. (Ej. siempre bloquear `profesionales` primero, y luego `solicitudes`, o viceversa, pero en **todos** los servicios por igual).

### 2. Gestión Segura de Transacciones (Prioridad P0)
**Problema:** Transacciones abiertas en manejo de excepciones de `LiquidationService`.
**Solución Requerida:**
Reestructurar todos los bloques `try-catch` para garantizar que toda transacción iniciada con `beginTransaction()` finalice invariablemente en `commit()` o `rollBack()`.
```php
catch (PDOException $e) {
    if (in_array($e->getCode(), [23000, 1062, '23000'])) {
        // SOLUCIÓN:
        if (!$isNested && $db->inTransaction()) {
            $db->rollBack();
        }
        return; 
    }
}
```

### 3. Refactorización del EventBus (Prioridad P1)
**Problema:** Pérdida de notificaciones y cuelgues del sistema por síncronía en eventos.
**Solución Requerida:**
Implementar un "Outbox Pattern" a nivel de base de datos para los eventos críticos (`AdministrativeClosed`). 
- En lugar de ejecutar la lógica directamente, insertar un registro en una tabla de `eventos_pendientes` dentro de la transacción original.
- Crear un CronJob (Proceso en background) que lea la tabla y procese el envío de emails o webhooks de manera asíncrona.

### 4. Mejora del UX y Polling (Prioridad P2)
**Problema:** Interrupción del UX por recargas completas.
**Solución Requerida:**
Modificar el script JavaScript en el dashboard del paciente para actualizar exclusivamente el DOM (inyectar el HTML o datos JSON de estado de atención) en lugar de utilizar `window.location.reload()`.

### 5. Reestructuración de la Estrategia de Calidad (QA)
**Problema:** QA falló en detectar problemas críticos.
**Solución Requerida:**
Exigir que QA implemente pruebas de estrés y concurrencia (herramientas como JMeter o K6) dirigidas a los endpoints de asignación simultánea para simular race conditions antes de firmar certificaciones. Las pruebas unitarias no son suficientes para garantizar comportamiento ACID.
