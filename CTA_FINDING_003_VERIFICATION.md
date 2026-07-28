# Verificación de Hallazgo Arquitectónico: ACV-003

**Auditor Asignado:** Principal Software Architect Independiente
**Elemento a verificar:** EventBus y Desincronización Operativa
**Fecha:** 4 de Julio de 2026

## 1. Evidencia Recolectada

Se ha analizado el componente `EventBus` (`core/EventBus.php`) utilizado a lo largo de los servicios (ej. `AdministrativeClosureService.php`).

### Código Fuente Analizado (`core/EventBus.php`, Líneas 33-40)
```php
    public static function dispatch(string $eventName, array $payload = []): void
    {
        if (isset(self::$listeners[$eventName])) {
            foreach (self::$listeners[$eventName] as $callback) {
                call_user_func($callback, $payload);
            }
        }
    }
```

## 2. Análisis Arquitectónico

Se ha evaluado la implementación bajo los siguientes criterios:

- **Patrón utilizado:** Observer simple implementado mediante funciones estáticas en memoria (In-memory Pub/Sub).
- **Dependencia entre listeners:** Alta dependencia en tiempo de ejecución. Si hay múltiples listeners para un mismo evento, se ejecutan secuencialmente en el mismo hilo.
- **Sincronía:** **100% Síncrono.** `call_user_func` bloquea el hilo de ejecución de PHP hasta que el callback termine.
- **Manejo de excepciones:** Nulo. No existe un bloque `try-catch` envolviendo `call_user_func`. Si un listener lanza una excepción (ej. fallo al conectar con API de envío de correos), la propagación aborta el resto de los listeners y aborta el ciclo de vida de la petición HTTP.
- **Posibilidad de pérdida de eventos:** Elevada. Al ejecutarse todo en memoria y carecer de persistencia (como una tabla de base de datos o un Message Broker como RabbitMQ o Redis Pub/Sub), cualquier fallo de infraestructura, timeout de PHP, o caída del servidor web resultará en la pérdida total del evento y de sus payload.
- **Política de reintentos:** Inexistente. Un fallo temporal (ej. caída de red de 2 segundos) significa que la acción secundaria jamás se realizará.
- **Desacoplamiento:** Falso desacoplamiento. El código fuente está lógicamente desacoplado, pero operativamente el sistema está **fuertemente acoplado en tiempo de ejecución**. El fracaso de una operación periférica puede derribar una transacción central.

### Ejemplo de Desincronización Comprobado
En `AdministrativeClosureService::evaluateClosure`:
1. Se evalúan reglas.
2. Se ejecuta un `$this->solicitudModel->commit()`.
3. Posteriormente, se dispara `\Core\EventBus::dispatch('AdministrativeClosed', [...])`.

**Riesgo materializado:** Dado que el EventBus es síncrono, si el listener del correo electrónico falla y lanza una excepción o hace *timeout*:
- La transacción de BD ya hizo COMMIT (El cierre administrativo es definitivo en DB).
- El usuario verá una pantalla de Error 500 (Fatal Error o Exception no atrapada).
- El evento se perderá, y los correos de cierre jamás se enviarán, generando inconsistencia entre la BD y la realidad operativa del usuario.

## 3. Dictamen Final

**Clasificación:** **DEFECTO CRÍTICO**

El hallazgo del Chief Technical Auditor es correcto. La implementación actual del `EventBus` introduce una fragilidad inaceptable. **No es una limitación aceptable del MVP**, ya que corrompe la fiabilidad operativa del software bajo condiciones normales de red o integraciones de terceros. 

Se requiere migrar a un patrón *Outbox* (Persistencia transaccional de eventos) o implementar encolamiento asíncrono robusto (Message Queue).
