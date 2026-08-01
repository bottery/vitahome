<?php
declare(strict_types=1);

namespace Core;

/**
 * EventBus - Despachador de Eventos Simple (MVP)
 *
 * Implementa un mecanismo bsico de publicacin/suscripcin
 * para desacoplar mdulos funcionales.
 */
class EventBus
{
    /**
     * @var array<string, callable[]>
     */
    private static array $listeners = [];

    /**
     * Registra un listener para un evento.
     */
    public static function listen(string $eventName, callable $callback): void
    {
        if (!isset(self::$listeners[$eventName])) {
            self::$listeners[$eventName] = [];
        }
        self::$listeners[$eventName][] = $callback;
    }

    /**
     * Despacha un evento a todos sus listeners.
     *
     * Los listeners registrados bajo '*' (comodín) reciben TODOS los
     * eventos con la firma callback($eventName, $payload) — es la
     * puerta del pipeline analítico A-1 (append-only, jamás rompe
     * el flujo de negocio).
     */
    public static function dispatch(string $eventName, array $payload = []): void
    {
        if (isset(self::$listeners[$eventName])) {
            foreach (self::$listeners[$eventName] as $callback) {
                call_user_func($callback, $payload);
            }
        }

        foreach (self::$listeners['*'] ?? [] as $callback) {
            try {
                call_user_func($callback, $eventName, $payload);
            } catch (\Throwable $e) {
                error_log("EventBus comodín [{$eventName}]: " . $e->getMessage());
            }
        }
    }
}
