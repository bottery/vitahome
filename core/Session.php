<?php

declare(strict_types=1);

namespace Core;

/**
 * VitaHome MVP 1.0 — Gestor de Sesiones
 *
 * Centraliza toda la gestión de sesiones PHP:
 * inicio, lectura, escritura, flash messages, fingerprint,
 * autenticación y control de roles.
 *
 * Lee la configuración desde config/app.php['session'].
 *
 * Seguridad implementada:
 *   - Cookie httponly + samesite=Strict
 *   - Regeneración de ID en login (anti session fixation)
 *   - Fingerprint IP + User-Agent (anti session hijacking)
 *   - Destrucción completa en logout
 *
 * Uso:
 *   Core\Session::start();
 *   Core\Session::set('clave', 'valor');
 *   $valor = Core\Session::get('clave');
 *   Core\Session::flash('success', 'Operación exitosa');
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Session
{
    /**
     * Indica si la sesión ya fue iniciada por esta clase.
     */
    private static bool $started = false;

    /**
     * Prefijo para las claves de flash messages.
     */
    private const FLASH_PREFIX = '_flash_';

    /**
     * Clave para el fingerprint de seguridad.
     */
    private const FINGERPRINT_KEY = '_fingerprint';

    /**
     * Clave para los datos del usuario autenticado.
     */
    private const USER_KEY = '_auth_user';

    // ================================================================
    // Inicio y Configuración
    // ================================================================

    /**
     * Inicia la sesión con la configuración de config/app.php['session'].
     *
     * Si la sesión ya está activa, no hace nada.
     * Configura cookie params antes de iniciar.
     *
     * @return void
     */
    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $config = self::loadConfig();

        // Configurar nombre de la sesión
        session_name($config['name'] ?? 'VITAHOME_SESSION');

        // Configurar parámetros de la cookie
        session_set_cookie_params([
            'lifetime' => $config['lifetime']        ?? 7200,
            'path'     => $config['cookie_path']     ?? '/',
            'secure'   => $config['cookie_secure']   ?? false,
            'httponly'  => $config['cookie_httponly']  ?? true,
            'samesite' => $config['cookie_samesite'] ?? 'Strict',
        ]);

        // Configurar el garbage collector
        ini_set('session.gc_maxlifetime', (string) ($config['lifetime'] ?? 7200));

        // RF-02: Modo estricto — rechaza IDs de sesión no inicializados por el servidor
        ini_set('session.use_strict_mode', '1');

        session_start();

        self::$started = true;

        // Limpiar flash messages del request anterior
        self::clearExpiredFlash();
    }

    // ================================================================
    // CRUD de Sesión
    // ================================================================

    /**
     * Establece un valor en la sesión.
     *
     * @param string $key   Clave
     * @param mixed  $value Valor a almacenar
     *
     * @return void
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Obtiene un valor de la sesión.
     *
     * @param string $key     Clave a buscar
     * @param mixed  $default Valor por defecto si no existe
     *
     * @return mixed Valor almacenado o $default
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Verifica si una clave existe en la sesión.
     *
     * @param string $key Clave a verificar
     *
     * @return bool
     */
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Elimina una clave de la sesión.
     *
     * @param string $key Clave a eliminar
     *
     * @return void
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    // ================================================================
    // Flash Messages
    // ================================================================

    /**
     * Establece un mensaje flash (disponible solo en el siguiente request).
     *
     * Tipos recomendados: 'success', 'error', 'warning', 'info'
     *
     * @param string $type    Tipo del mensaje
     * @param string $message Contenido del mensaje
     *
     * @return void
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_PREFIX . $type] = [
            'message' => $message,
            'read'    => false,
        ];
    }

    /**
     * Obtiene un mensaje flash y lo marca como leído.
     *
     * Retorna null si no existe o ya fue leído.
     *
     * @param string $type Tipo del mensaje ('success', 'error', etc.)
     *
     * @return string|null Mensaje o null
     */
    public static function getFlash(string $type): ?string
    {
        $key = self::FLASH_PREFIX . $type;

        if (!isset($_SESSION[$key])) {
            return null;
        }

        $flash = $_SESSION[$key];

        // Marcar como leído para limpiar en el siguiente request
        $_SESSION[$key]['read'] = true;

        return $flash['message'] ?? null;
    }

    /**
     * Verifica si existe un mensaje flash de un tipo dado.
     *
     * @param string $type Tipo del mensaje
     *
     * @return bool
     */
    public static function hasFlash(string $type): bool
    {
        $key = self::FLASH_PREFIX . $type;

        return isset($_SESSION[$key]) && !($_SESSION[$key]['read'] ?? false);
    }

    /**
     * Retorna todos los mensajes flash pendientes y los marca como leídos.
     *
     * @return array<string, string> Tipo => Mensaje
     */
    public static function getAllFlash(): array
    {
        $flashes = [];

        foreach ($_SESSION as $key => $value) {
            if (
                strpos($key, self::FLASH_PREFIX) === 0
                && is_array($value)
                && !($value['read'] ?? false)
            ) {
                $type = substr($key, strlen(self::FLASH_PREFIX));
                $flashes[$type] = $value['message'] ?? '';
                $_SESSION[$key]['read'] = true;
            }
        }

        return $flashes;
    }

    /**
     * Limpia los flash messages que ya fueron leídos.
     *
     * Se ejecuta automáticamente al iniciar la sesión.
     *
     * @return void
     */
    private static function clearExpiredFlash(): void
    {
        foreach ($_SESSION as $key => $value) {
            if (
                strpos($key, self::FLASH_PREFIX) === 0
                && is_array($value)
                && ($value['read'] ?? false)
            ) {
                unset($_SESSION[$key]);
            }
        }
    }

    // ================================================================
    // Seguridad — Fingerprint
    // ================================================================

    /**
     * Genera y almacena el fingerprint de seguridad.
     *
     * Combina IP + User-Agent en un hash para detectar
     * session hijacking en requests posteriores.
     *
     * Debe llamarse al momento del login exitoso.
     *
     * @return void
     */
    public static function setFingerprint(): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $_SESSION[self::FINGERPRINT_KEY] = hash('sha256', $ip . '|' . $ua);
    }

    /**
     * Valida el fingerprint del request actual contra el almacenado.
     *
     * Si no coincide, la sesión ha sido potencialmente secuestrada.
     *
     * @return bool true si el fingerprint es válido, false si no coincide
     */
    public static function validateFingerprint(): bool
    {
        if (!isset($_SESSION[self::FINGERPRINT_KEY])) {
            // No hay fingerprint almacenado (sesión sin login)
            return true;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $currentFingerprint = hash('sha256', $ip . '|' . $ua);

        return hash_equals($_SESSION[self::FINGERPRINT_KEY], $currentFingerprint);
    }

    // ================================================================
    // Seguridad — Regeneración
    // ================================================================

    /**
     * Regenera el ID de sesión.
     *
     * Debe llamarse en el login exitoso para prevenir session fixation.
     * Opcionalmente destruye la sesión anterior.
     *
     * @param bool $deleteOldSession Si true, elimina la sesión anterior del servidor
     *
     * @return void
     */
    public static function regenerate(bool $deleteOldSession = true): void
    {
        session_regenerate_id($deleteOldSession);
    }

    // ================================================================
    // Autenticación
    // ================================================================

    /**
     * Almacena los datos del usuario autenticado en la sesión.
     *
     * Debe llamarse después de un login exitoso.
     * Regenera el session ID y establece el fingerprint.
     *
     * @param array<string, mixed> $userData Datos del usuario (id, rol_id, email, nombre, etc.)
     *
     * @return void
     */
    public static function setUser(array $userData): void
    {
        // Regenerar ID para prevenir session fixation
        self::regenerate();

        // Almacenar datos del usuario
        $_SESSION[self::USER_KEY] = $userData;

        // Establecer fingerprint de seguridad
        self::setFingerprint();
    }

    /**
     * Actualiza los datos del usuario EN la sesión vigente, SIN
     * regenerar el ID (I-2: regenerar cambiaría la huella registrada
     * en sesiones_activas). Solo para refrescos de datos (avatar,
     * nombre) — el login usa setUser.
     *
     * @param array<string, mixed> $userData Datos actualizados
     */
    public static function updateUser(array $userData): void
    {
        $_SESSION[self::USER_KEY] = $userData;
    }

    /**
     * Retorna los datos del usuario autenticado.
     *
     * @return array<string, mixed>|null Datos del usuario o null si no autenticado
     */
    public static function getUser(): ?array
    {
        return $_SESSION[self::USER_KEY] ?? null;
    }

    /**
     * Retorna un campo específico del usuario autenticado.
     *
     * @param string $field   Campo a obtener (ej: 'id', 'rol_id', 'email')
     * @param mixed  $default Valor por defecto
     *
     * @return mixed
     */
    public static function getUserField(string $field, mixed $default = null): mixed
    {
        $user = self::getUser();

        if ($user === null) {
            return $default;
        }

        return $user[$field] ?? $default;
    }

    /**
     * Verifica si hay un usuario autenticado en la sesión.
     *
     * @return bool
     */
    public static function isAuthenticated(): bool
    {
        return self::getUser() !== null;
    }

    /**
     * Verifica si el usuario autenticado tiene un rol específico.
     *
     * @param int $rolId ID del rol a verificar (1=paciente, 2=profesional, 3=coordinador, 4=admin)
     *
     * @return bool
     */
    public static function isRole(int $rolId): bool
    {
        return self::getUserField('rol_id') === $rolId;
    }

    /**
     * Retorna el ID del usuario autenticado.
     *
     * @return int|null ID del usuario o null si no autenticado
     */
    public static function getUserId(): ?int
    {
        $id = self::getUserField('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Retorna el rol_id del usuario autenticado.
     *
     * @return int|null rol_id o null si no autenticado
     */
    public static function getRolId(): ?int
    {
        $rolId = self::getUserField('rol_id');

        return $rolId !== null ? (int) $rolId : null;
    }

    // ================================================================
    // Destrucción
    // ================================================================

    /**
     * Destruye la sesión completamente.
     *
     * Limpia todas las variables, destruye la cookie y elimina
     * la sesión del servidor. Debe usarse en logout.
     *
     * @return void
     */
    public static function destroy(): void
    {
        // Limpiar todas las variables de sesión
        $_SESSION = [];

        // Destruir la cookie de sesión
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly'  => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Strict',
                ]
            );
        }

        // Destruir la sesión en el servidor
        session_destroy();

        self::$started = false;
    }

    // ================================================================
    // Configuración
    // ================================================================

    /**
     * Carga la configuración de sesión desde config/app.php['session'].
     *
     * @return array<string, mixed> Configuración de sesión
     */
    private static function loadConfig(): array
    {
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

        if (!file_exists($path)) {
            return [];
        }

        $appConfig = require $path;

        return $appConfig['session'] ?? [];
    }
}
