<?php

declare(strict_types=1);

namespace Core;

/**
 * VitaHome MVP 1.0 — Protección CSRF
 *
 * Genera y valida tokens CSRF (Cross-Site Request Forgery)
 * para proteger todos los formularios POST del sistema.
 *
 * Implementación:
 *   - Token: bin2hex(random_bytes(32)) = 64 caracteres hex
 *   - Almacenamiento: $_SESSION['_csrf_token']
 *   - Validación: hash_equals() (timing-safe)
 *   - Un token por sesión, regenerado al consumirse opcionalmente
 *
 * Uso en templates (formularios):
 *   <?= \Core\Csrf::tokenField() ?>
 *
 * Uso en JS (fetch headers):
 *   <?= \Core\Csrf::tokenMeta() ?>
 *
 * Validación en middleware:
 *   \Core\Csrf::validate() — lanza excepción si inválido
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Csrf
{
    /**
     * Clave en $_SESSION donde se almacena el token.
     */
    private const SESSION_KEY = '_csrf_token';

    /**
     * Nombre del campo en formularios HTML.
     */
    private const FIELD_NAME = 'csrf_token';

    /**
     * Nombre del header HTTP para requests AJAX.
     */
    private const HEADER_NAME = 'X-CSRF-TOKEN';

    // ================================================================
    // Generación
    // ================================================================

    /**
     * Genera un nuevo token CSRF y lo almacena en la sesión.
     *
     * Si ya existe un token en la sesión, lo retorna sin regenerar
     * (un token por sesión hasta que se consuma o se fuerce regeneración).
     *
     * @param bool $forceNew Si true, genera un nuevo token aunque ya exista uno
     *
     * @return string Token CSRF de 64 caracteres hexadecimales
     */
    public static function generate(bool $forceNew = false): string
    {
        if (!$forceNew && isset($_SESSION[self::SESSION_KEY]) && !empty($_SESSION[self::SESSION_KEY])) {
            return $_SESSION[self::SESSION_KEY];
        }

        $token = bin2hex(random_bytes(32));

        $_SESSION[self::SESSION_KEY] = $token;

        return $token;
    }

    /**
     * Retorna el token CSRF actual.
     *
     * Si no existe, genera uno nuevo.
     *
     * @return string Token CSRF
     */
    public static function getToken(): string
    {
        return self::generate();
    }

    // ================================================================
    // Validación
    // ================================================================

    /**
     * Valida el token CSRF del request actual.
     *
     * Busca el token en:
     *   1. $_POST['csrf_token'] (formularios)
     *   2. Header X-CSRF-TOKEN (fetch/AJAX)
     *
     * Usa hash_equals() para comparación timing-safe.
     *
     * @return bool true si el token es válido
     */
    public static function isValid(): bool
    {
        $storedToken = $_SESSION[self::SESSION_KEY] ?? '';

        if (empty($storedToken)) {
            return false;
        }

        // Buscar token en POST
        $submittedToken = $_POST[self::FIELD_NAME] ?? '';

        // Si no está en POST, buscar en header (AJAX/fetch)
        if (empty($submittedToken)) {
            $submittedToken = self::getTokenFromHeader();
        }

        if (empty($submittedToken)) {
            return false;
        }

        return hash_equals($storedToken, $submittedToken);
    }

    /**
     * Valida el token CSRF y lanza excepción si es inválido.
     *
     * Diseñado para usar en CsrfMiddleware.
     *
     * @throws \RuntimeException Si el token es inválido o no existe
     *
     * @return void
     */
    public static function validate(): void
    {
        if (!self::isValid()) {
            throw new \RuntimeException('Token CSRF inválido o ausente.');
        }
    }

    // ================================================================
    // Helpers para Templates
    // ================================================================

    /**
     * Genera un campo <input type="hidden"> con el token CSRF.
     *
     * Para usar en formularios HTML:
     *   <form method="POST">
     *       <?= \Core\Csrf::tokenField() ?>
     *       ...
     *   </form>
     *
     * @return string HTML del input hidden
     */
    public static function tokenField(): string
    {
        $token = self::getToken();
        $name  = self::FIELD_NAME;

        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($token, ENT_QUOTES, 'UTF-8')
        );
    }

    /**
     * Genera un tag <meta> con el token CSRF.
     *
     * Para usar con fetch() en JavaScript:
     *   <head>
     *       <?= \Core\Csrf::tokenMeta() ?>
     *   </head>
     *
     *   // En JS:
     *   const token = document.querySelector('meta[name="csrf-token"]').content;
     *   fetch(url, { headers: { 'X-CSRF-TOKEN': token } });
     *
     * @return string HTML del meta tag
     */
    public static function tokenMeta(): string
    {
        $token = self::getToken();

        return sprintf(
            '<meta name="csrf-token" content="%s">',
            htmlspecialchars($token, ENT_QUOTES, 'UTF-8')
        );
    }

    // ================================================================
    // Regeneración
    // ================================================================

    /**
     * Regenera el token CSRF forzando uno nuevo.
     *
     * Útil después de procesar un formulario exitosamente
     * para prevenir reenvío accidental (double submit).
     *
     * @return string Nuevo token CSRF
     */
    public static function regenerate(): string
    {
        return self::generate(true);
    }

    /**
     * Elimina el token CSRF de la sesión.
     *
     * @return void
     */
    public static function destroy(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    // ================================================================
    // Internos
    // ================================================================

    /**
     * Extrae el token CSRF del header HTTP.
     *
     * Busca el header X-CSRF-TOKEN enviado por fetch/AJAX.
     *
     * @return string Token o cadena vacía
     */
    private static function getTokenFromHeader(): string
    {
        // PHP convierte headers a HTTP_X_CSRF_TOKEN
        $headerKey = 'HTTP_' . str_replace('-', '_', strtoupper(self::HEADER_NAME));

        return $_SERVER[$headerKey] ?? '';
    }
}
