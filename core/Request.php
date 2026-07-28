<?php

declare(strict_types=1);

namespace Core;

/**
 * VitaHome MVP 1.0 — Abstracción del Request HTTP
 *
 * Encapsula el acceso a $_GET, $_POST, $_FILES, $_SERVER
 * con sanitización automática de inputs.
 *
 * Toda lectura de datos del usuario debe pasar por esta clase
 * para garantizar sanitización consistente.
 *
 * Uso:
 *   $request = new Core\Request();
 *   $email   = $request->post('email');          // sanitizado
 *   $raw     = $request->post('email', '', true); // sin sanitizar
 *   $file    = $request->file('comprobante');
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Request
{
    /**
     * Método HTTP del request actual.
     */
    private string $method;

    /**
     * Constructor — captura el método HTTP.
     */
    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    // ================================================================
    // Método HTTP
    // ================================================================

    /**
     * Retorna el método HTTP del request (GET, POST, PUT, DELETE, etc.).
     *
     * @return string Método HTTP en mayúsculas
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * Verifica si el request es GET.
     *
     * @return bool
     */
    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    /**
     * Verifica si el request es POST.
     *
     * @return bool
     */
    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /**
     * Verifica si el request es AJAX (XMLHttpRequest o fetch con header).
     *
     * Detecta tanto XMLHttpRequest como el header Accept: application/json.
     *
     * @return bool
     */
    public function isAjax(): bool
    {
        // XMLHttpRequest clásico
        if (
            isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) {
            return true;
        }

        // fetch() con Accept: application/json
        if (
            isset($_SERVER['HTTP_ACCEPT'])
            && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
        ) {
            return true;
        }

        return false;
    }

    // ================================================================
    // Lectura de Datos
    // ================================================================

    /**
     * Obtiene un valor de $_GET.
     *
     * @param string $key     Nombre del parámetro
     * @param mixed  $default Valor por defecto si no existe
     * @param bool   $raw     Si true, retorna sin sanitizar
     *
     * @return mixed Valor del parámetro o $default
     */
    public function get(string $key, mixed $default = null, bool $raw = false): mixed
    {
        if (!isset($_GET[$key])) {
            return $default;
        }

        $value = $_GET[$key];

        if ($raw || !is_string($value)) {
            return $value;
        }

        return $this->sanitize($value);
    }

    /**
     * Obtiene un valor de $_POST.
     *
     * @param string $key     Nombre del parámetro
     * @param mixed  $default Valor por defecto si no existe
     * @param bool   $raw     Si true, retorna sin sanitizar
     *
     * @return mixed Valor del parámetro o $default
     */
    public function post(string $key, mixed $default = null, bool $raw = false): mixed
    {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $value = $_POST[$key];

        if ($raw || !is_string($value)) {
            return $value;
        }

        return $this->sanitize($value);
    }

    /**
     * Obtiene un valor de $_GET o $_POST (prioridad POST).
     *
     * @param string $key     Nombre del parámetro
     * @param mixed  $default Valor por defecto si no existe
     * @param bool   $raw     Si true, retorna sin sanitizar
     *
     * @return mixed Valor del parámetro o $default
     */
    public function input(string $key, mixed $default = null, bool $raw = false): mixed
    {
        // POST tiene prioridad sobre GET
        if (isset($_POST[$key])) {
            return $this->post($key, $default, $raw);
        }

        return $this->get($key, $default, $raw);
    }

    /**
     * Retorna todos los datos POST como array sanitizado.
     *
     * @param bool $raw Si true, retorna sin sanitizar
     *
     * @return array<string, mixed>
     */
    public function allPost(bool $raw = false): array
    {
        if ($raw) {
            return $_POST;
        }

        $sanitized = [];

        foreach ($_POST as $key => $value) {
            $sanitized[$key] = is_string($value) ? $this->sanitize($value) : $value;
        }

        return $sanitized;
    }

    /**
     * Retorna todos los datos GET como array sanitizado.
     *
     * @param bool $raw Si true, retorna sin sanitizar
     *
     * @return array<string, mixed>
     */
    public function allGet(bool $raw = false): array
    {
        if ($raw) {
            return $_GET;
        }

        $sanitized = [];

        foreach ($_GET as $key => $value) {
            $sanitized[$key] = is_string($value) ? $this->sanitize($value) : $value;
        }

        return $sanitized;
    }

    /**
     * Verifica si un parámetro existe en POST.
     *
     * @param string $key Nombre del parámetro
     *
     * @return bool
     */
    public function hasPost(string $key): bool
    {
        return isset($_POST[$key]);
    }

    /**
     * Verifica si un parámetro existe en GET.
     *
     * @param string $key Nombre del parámetro
     *
     * @return bool
     */
    public function hasGet(string $key): bool
    {
        return isset($_GET[$key]);
    }

    // ================================================================
    // Archivos
    // ================================================================

    /**
     * Obtiene datos de un archivo subido desde $_FILES.
     *
     * @param string $key Nombre del campo file en el formulario
     *
     * @return array<string, mixed>|null Datos del archivo o null si no existe
     */
    public function file(string $key): ?array
    {
        if (!isset($_FILES[$key]) || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $_FILES[$key];
    }

    /**
     * Verifica si se subió un archivo sin errores.
     *
     * @param string $key Nombre del campo file
     *
     * @return bool
     */
    public function hasFile(string $key): bool
    {
        return isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK;
    }

    // ================================================================
    // Información del Servidor / Cliente
    // ================================================================

    /**
     * Retorna la IP del cliente.
     *
     * Considera headers de proxy (X-Forwarded-For) comunes
     * en hosting compartido con CloudFlare o balanceadores.
     *
     * @return string Dirección IP (IPv4 o IPv6)
     */
    public function ip(): string
    {
        // CloudFlare
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return $_SERVER['HTTP_CF_CONNECTING_IP'];
        }

        // Proxy genérico
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // Tomar la primera IP de la cadena
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }

        // Proxy real IP
        if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
            return $_SERVER['HTTP_X_REAL_IP'];
        }

        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Retorna el User-Agent del cliente.
     *
     * @return string
     */
    public function userAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * Retorna la URI del request actual.
     *
     * @return string
     */
    public function uri(): string
    {
        return $_SERVER['REQUEST_URI'] ?? '/';
    }

    /**
     * Retorna la ruta solicitada (sin query string).
     *
     * @return string Ruta de la solicitud vía query string 'route'
     */
    public function route(): string
    {
        return $this->get('route', '', true) ?? '';
    }

    /**
     * Retorna el esquema del request (http o https).
     *
     * @return string 'https' o 'http'
     */
    public function scheme(): string
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return 'https';
        }

        // CloudFlare o proxy con SSL
        if (
            isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'
        ) {
            return 'https';
        }

        return 'http';
    }

    /**
     * Verifica si el request se realizó sobre HTTPS.
     *
     * @return bool
     */
    public function isSecure(): bool
    {
        return $this->scheme() === 'https';
    }

    // ================================================================
    // Sanitización
    // ================================================================

    /**
     * Sanitiza un valor de entrada.
     *
     * Solo aplica trim. La protección XSS se aplica en las vistas con e().
     *
     * @param mixed $value Valor a sanitizar
     *
     * @return mixed Valor sanitizado
     */
    private function sanitize(mixed $value): mixed
    {
        if (is_string($value)) {
            return trim($value);
        }
        if (is_array($value)) {
            return array_map([$this, 'sanitize'], $value);
        }
        return $value;
    }
}
