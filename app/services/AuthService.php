<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Usuario;
use App\Helpers\SessionHelper;
use App\Helpers\ValidationHelper;

/**
 * VitaHome MVP 1.0 — Servicio de Autenticación
 *
 * Lógica de negocio para login, validación de credenciales
 * y rate limiting.
 *
 * Patrón:
 *   AuthController → AuthService (este) → Usuario Model → PDO
 *
 * Seguridad:
 *   - password_verify() contra BCrypt hash (cost=12)
 *   - Rate limiting: 5 intentos / 15 min por IP
 *   - Verificación de usuario activo
 *   - Verificación de email verificado
 *   - Session regeneration + fingerprint en login exitoso
 *
 * Rate limiting:
 *   Almacenamiento basado en archivos (storage/rate_limits/)
 *   Compatible con hosting compartido sin Redis/Memcached.
 *
 * @package App\Services
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class AuthService
{
    /**
     * Modelo de usuario.
     */
    private Usuario $usuarioModel;

    /**
     * Máximo de intentos permitidos.
     */
    private int $maxAttempts;

    /**
     * Ventana de tiempo en segundos.
     */
    private int $lockoutSeconds;

    /**
     * Directorio de rate limiting.
     */
    private const RATE_LIMIT_DIR = 'storage/rate_limits';

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->usuarioModel = new Usuario();
        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
        $this->maxAttempts = (int)($appConfig['login_max_attempts'] ?? 5);
        $this->lockoutSeconds = ((int)($appConfig['login_lockout_minutes'] ?? 15)) * 60;
    }

    // ================================================================
    // Login
    // ================================================================

    /**
     * Intenta autenticar al usuario con email y contraseña.
     *
     * Retorna un array estandarizado:
     *   ['success' => bool, 'message' => string, 'dashboard' => string|null]
     *
     * @param string $email    Email del usuario
     * @param string $password Contraseña en texto plano
     * @param string $ip       IP del cliente (para rate limiting)
     *
     * @return array{success: bool, message: string, dashboard: string|null}
     */
    public function login(string $email, string $password, string $ip): array
    {
        // 1. Rate limiting
        if ($this->isRateLimited($ip)) {
            $remaining = $this->getRemainingLockout($ip);
            error_log("VitaHome Auth: Login fallido - IP bloqueada por rate limit ({$ip}). Faltan {$remaining} min.");

            return [
                'success'   => false,
                'message'   => 'Credenciales inválidas.',
                'dashboard' => null,
            ];
        }

        // 2. Validar formato de inputs
        $validationErrors = $this->validateLoginInput($email, $password);

        if (!empty($validationErrors)) {
            error_log("VitaHome Auth: Login fallido - Error de validación ({$email}): " . $validationErrors[0]);
            $this->registerFailedAttempt($ip);
            return [
                'success'   => false,
                'message'   => 'Credenciales inválidas.',
                'dashboard' => null,
            ];
        }

        // 3. Buscar usuario por email (usamos findByEmail en lugar de findActiveByEmail 
        //    para verificar todo nosotros y evitar timing attacks)
        $user = $this->usuarioModel->findByEmail($email);

        // Dummy hash (cost=12) para simular el tiempo de password_verify si el usuario no existe
        $dummyHash = '$2y$12$pnYftMYhAR7gVlbKkVnxAuDh4UIat2GhI.9/OO82.hS1mnyFLUi2C';
        $hashToVerify = $user ? $user['password_hash'] : $dummyHash;

        // 4. Verificar contraseña SIEMPRE para evitar timing attacks
        $passwordValid = password_verify($password, $hashToVerify);

        if (!$user) {
            error_log("VitaHome Auth: Login fallido - Usuario inexistente ({$email})");
            $this->registerFailedAttempt($ip);
            // I-2 (01 §9): el intento contra email inexistente también queda
            (new AccesoService())->registrar('login', null, $email, false, $ip);
            return [
                'success'   => false,
                'message'   => 'Credenciales inválidas.',
                'dashboard' => null,
            ];
        }

        if (!$passwordValid) {
            error_log("VitaHome Auth: Login fallido - Contraseña incorrecta ({$email})");
            $this->registerFailedAttempt($ip);
            $this->registrarFalloDeCuenta((int)$user['id'], $email, $ip);
            return [
                'success'   => false,
                'message'   => 'Credenciales inválidas.',
                'dashboard' => null,
            ];
        }

        // 5. I-2 (01 §5.1/§7): compuerta por ESTADO de la cuenta —
        //    suspendido/bloqueado reciben mensaje específico sin entrar;
        //    eliminado (y la columna espejo activo=0) responde genérico.
        $estadoCuenta = (string)($user['estado'] ?? (((bool)$user['activo']) ? 'activo' : 'suspendido'));
        $mensajeEstado = \App\Services\CuentaEstadoService::mensajeDeLogin($estadoCuenta);
        if ($mensajeEstado !== null) {
            error_log("VitaHome Auth: Login denegado - Cuenta {$estadoCuenta} ({$email})");
            (new AccesoService())->registrar('login', (int)$user['id'], $email, false, $ip);
            return [
                'success'   => false,
                'message'   => $mensajeEstado,
                'dashboard' => null,
            ];
        }
        if (!(bool) $user['activo']) {
            error_log("VitaHome Auth: Login fallido - Usuario inactivo ({$email})");
            $this->registerFailedAttempt($ip);
            $this->registrarFalloDeCuenta((int)$user['id'], $email, $ip);
            return [
                'success'   => false,
                'message'   => 'Credenciales inválidas.',
                'dashboard' => null,
            ];
        }

        // 6. I-3: email sin verificar — la contraseña YA fue validada,
        //    así que el mensaje específico no filtra información a terceros
        if (!(bool) $user['email_verificado']) {
            error_log("VitaHome Auth: Login denegado - Email no verificado ({$email})");
            (new AccesoService())->registrar('login', (int)$user['id'], $email, false, $ip);
            return [
                'success'   => false,
                'message'   => 'Tu correo aún no está verificado. Revisa tu bandeja de entrada o solicita un nuevo enlace.',
                'dashboard' => null,
                'reenviar'  => true,
            ];
        }

        // 7. Login exitoso
        return $this->processSuccessfulLogin($user, $ip);
    }

    /**
     * Procesa un login exitoso.
     *
     * @param array<string,mixed> $user Datos del usuario de BD
     * @param string              $ip   IP del cliente
     *
     * @return array{success: bool, message: string, dashboard: string}
     */
    private function processSuccessfulLogin(array $user, string $ip): array
    {
        // Limpiar intentos fallidos
        $this->clearAttempts($ip);

        // Actualizar último login en BD
        $this->usuarioModel->updateLastLogin((int) $user['id']);

        // Iniciar sesión via SessionHelper (setUser + regenerate + fingerprint)
        $dashboardRoute = SessionHelper::login($user);

        // I-2: registrar la sesión activa + historial + reglas de anomalía
        // (dispositivo nuevo, sesiones simultáneas). Nada de esto puede
        // tumbar un login válido — fail-open con log.
        try {
            $usuarioId = (int) $user['id'];
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            (new SesionService())->registrar($usuarioId, $ip, $userAgent);
            $accesos = new AccesoService();
            $accesos->registrar('login', $usuarioId, (string)$user['email'], true, $ip, $userAgent);
            $accesos->evaluarLoginExitoso($usuarioId, $ip, $userAgent);
        } catch (\Throwable $e) {
            error_log('VitaHome Auth: registro de sesión I-2 falló: ' . $e->getMessage());
        }

        return [
            'success'   => true,
            'message'   => 'Inicio de sesión exitoso.',
            'dashboard' => $dashboardRoute,
        ];
    }

    /**
     * I-2: deja el fallo en el historial y evalúa las reglas de
     * anomalía sobre la cuenta (aviso al usuario, bloqueo por fallos).
     */
    private function registrarFalloDeCuenta(int $usuarioId, string $email, string $ip): void
    {
        try {
            $accesos = new AccesoService();
            $accesos->registrar('login', $usuarioId, $email, false, $ip);
            $accesos->evaluarFallo($usuarioId, $email, $ip);
        } catch (\Throwable $e) {
            error_log('VitaHome Auth: historial de accesos falló: ' . $e->getMessage());
        }
    }

    // ================================================================
    // Logout
    // ================================================================

    /**
     * Cierra la sesión del usuario.
     *
     * @return void
     */
    public function logout(): void
    {
        // I-2: cerrar el registro de la sesión ANTES de destruirla
        // (el fingerprint sale del session_id vigente)
        try {
            $usuarioId = \Core\Session::getUserId();
            (new SesionService())->cerrarActual('logout');
            if ($usuarioId) {
                (new AccesoService())->registrar('logout', $usuarioId, null, true);
            }
        } catch (\Throwable $e) {
            error_log('VitaHome Auth: cierre de sesión I-2 falló: ' . $e->getMessage());
        }

        SessionHelper::logout();
    }

    // ================================================================
    // Validación de Input
    // ================================================================

    /**
     * Valida los datos de entrada del login.
     *
     * @param string $email    Email
     * @param string $password Contraseña
     *
     * @return array<int,string> Lista de errores (vacía si todo es válido)
     */
    private function validateLoginInput(string $email, string $password): array
    {
        $errors = ValidationHelper::validate(
            ['email' => $email, 'password' => $password],
            [
                'email'    => 'required|email|maxLength:255',
                'password' => 'required|minLength:1',
            ],
            [
                'email'    => 'correo electrónico',
                'password' => 'contraseña',
            ]
        );

        return ValidationHelper::flatten($errors);
    }

    // ================================================================
    // Rate Limiting (File-Based)
    // ================================================================

    /**
     * Verifica si una IP está bloqueada por rate limiting.
     *
     * @param string $ip Dirección IP
     *
     * @return bool true si la IP está bloqueada
     */
    public function isRateLimited(string $ip): bool
    {
        $data = $this->getAttemptData($ip);

        if ($data === null) {
            return false;
        }

        // Verificar si la ventana de tiempo expiró
        $elapsed = time() - $data['first_attempt'];

        if ($elapsed > $this->lockoutSeconds) {
            // Ventana expirada, limpiar
            $this->clearAttempts($ip);
            return false;
        }

        return $data['count'] >= $this->maxAttempts;
    }

    /**
     * Retorna los minutos restantes de bloqueo.
     *
     * @param string $ip Dirección IP
     *
     * @return int Minutos restantes
     */
    public function getRemainingLockout(string $ip): int
    {
        $data = $this->getAttemptData($ip);

        if ($data === null) {
            return 0;
        }

        $elapsed   = time() - $data['first_attempt'];
        $remaining = $this->lockoutSeconds - $elapsed;

        return max(1, (int) ceil($remaining / 60));
    }

    /**
     * Registra un intento fallido de login.
     *
     * @param string $ip Dirección IP
     *
     * @return void
     */
    private function registerFailedAttempt(string $ip): void
    {
        $data = $this->getAttemptData($ip);

        if ($data === null || (time() - $data['first_attempt']) > $this->lockoutSeconds) {
            // Primera falla o ventana expirada: iniciar nuevo contador
            $data = [
                'count'         => 1,
                'first_attempt' => time(),
                'last_attempt'  => time(),
            ];
        } else {
            // Incrementar contador dentro de la ventana
            $data['count']++;
            $data['last_attempt'] = time();
        }

        $this->saveAttemptData($ip, $data);
    }

    /**
     * Limpia los intentos fallidos de una IP.
     *
     * @param string $ip Dirección IP
     *
     * @return void
     */
    private function clearAttempts(string $ip): void
    {
        $filePath = $this->getAttemptFilePath($ip);

        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    /**
     * Lee los datos de intentos de una IP.
     *
     * @param string $ip Dirección IP
     *
     * @return array{count: int, first_attempt: int, last_attempt: int}|null
     */
    private function getAttemptData(string $ip): ?array
    {
        $filePath = $this->getAttemptFilePath($ip);

        if (!file_exists($filePath)) {
            return null;
        }

        $content = file_get_contents($filePath);

        if ($content === false) {
            return null;
        }

        $data = json_decode($content, true);

        if (!is_array($data) || !isset($data['count'], $data['first_attempt'])) {
            return null;
        }

        return $data;
    }

    /**
     * Guarda los datos de intentos de una IP.
     *
     * @param string                                                      $ip   Dirección IP
     * @param array{count: int, first_attempt: int, last_attempt: int} $data Datos
     *
     * @return void
     */
    private function saveAttemptData(string $ip, array $data): void
    {
        $dir = $this->getRateLimitDir();

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filePath = $this->getAttemptFilePath($ip);

        file_put_contents($filePath, json_encode($data), LOCK_EX);
    }

    /**
     * Genera la ruta al archivo de rate limit para una IP.
     *
     * @param string $ip Dirección IP
     *
     * @return string Ruta absoluta al archivo
     */
    private function getAttemptFilePath(string $ip): string
    {
        // Hash de la IP para nombre de archivo seguro
        $hash = hash('sha256', $ip);

        return $this->getRateLimitDir() . DIRECTORY_SEPARATOR . $hash . '.json';
    }

    /**
     * Retorna la ruta al directorio de rate limiting.
     *
     * @return string Ruta absoluta
     */
    private function getRateLimitDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . self::RATE_LIMIT_DIR;
    }

    // ================================================================
    // Limpieza de Rate Limits Expirados
    // ================================================================

    /**
     * Limpia archivos de rate limit expirados.
     *
     * Puede llamarse periódicamente (cron) o en cada login.
     * Elimina archivos con más de LOCKOUT_SECONDS de antigüedad.
     *
     * @return int Cantidad de archivos eliminados
     */
    public function cleanExpiredRateLimits(): int
    {
        $dir = $this->getRateLimitDir();

        if (!is_dir($dir)) {
            return 0;
        }

        $deleted = 0;
        $files   = glob($dir . DIRECTORY_SEPARATOR . '*.json');

        if ($files === false) {
            return 0;
        }

        foreach ($files as $file) {
            $content = file_get_contents($file);

            if ($content === false) {
                continue;
            }

            $data = json_decode($content, true);

            if (
                !is_array($data)
                || !isset($data['first_attempt'])
                || (time() - $data['first_attempt']) > $this->lockoutSeconds
            ) {
                unlink($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
