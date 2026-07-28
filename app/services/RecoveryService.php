<?php

namespace App\Services;

use Core\Session;
use Core\View;
use Core\Database;

class RecoveryService
{
    /**
     * Maneja excepciones capturadas de forma centralizada.
     */
    public static function handle(\Throwable $e): void
    {
        // 1. Recopilar contexto
        $context = self::gatherContext();
        
        // 2. Clasificar la excepción
        $classification = self::classifyException($e);

        // 3. Registrar auditoría
        self::auditError($e, $classification, $context);

        // 4. Si la base de datos tenía transacciones activas, hacer rollback
        self::safelyRollback();

        // 5. Responder / Redirigir según el tipo
        self::respond($e, $classification, $context);
    }

    private static function gatherContext(): array
    {
        $user = Session::getUser();
        
        return [
            'request_id' => uniqid('req_'),
            'user_id' => $user['id'] ?? null,
            'rol_id' => $user['rol_id'] ?? null,
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'safe_return_url' => Session::get('safe_return_url'),
            'is_ajax' => (
                (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
                (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            )
        ];
    }

    private static function classifyException(\Throwable $e): string
    {
        $class = get_class($e);
        $message = strtolower($e->getMessage());

        // 1. RECUPERABLES
        if (
            str_contains($message, 'csrf') || 
            str_contains($message, 'sesión no válida') || 
            str_contains($message, 'inicie sesión') ||
            $class === 'Core\Exceptions\ValidationException' ||
            ($class === 'RuntimeException' && $e->getCode() == 404)
        ) {
            return 'RECUPERABLE';
        }

        // 2. PARCIALMENTE RECUPERABLES
        if (
            $class === 'PDOException' && (str_contains($message, 'deadlock') || str_contains($message, 'lock wait timeout')) ||
            str_contains($message, 'smtp') ||
            str_contains($message, 'api') ||
            str_contains($message, 'timeout')
        ) {
            return 'PARCIAL';
        }

        // 3. NO RECUPERABLES (Por defecto)
        return 'CRITICO';
    }

    private static function safelyRollback(): void
    {
        try {
            $db = Database::getInstance();
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        } catch (\Throwable $ignored) {
            // Ignorar errores al intentar hacer rollback de emergencia
        }
    }

    private static function auditError(\Throwable $e, string $classification, array $context): void
    {
        $errorDetails = json_encode([
            'class' => get_class($e),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'classification' => $classification,
            'request_id' => $context['request_id'],
            'url' => $context['url'],
            'safe_return' => $context['safe_return_url']
        ]);

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                INSERT INTO auditoria (usuario_id, modulo, accion, detalles, ip, fecha) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $context['user_id'],
                'RECOVERY_ENGINE',
                'ERROR_' . $classification,
                $errorDetails,
                $context['ip']
            ]);
        } catch (\Throwable $dbError) {
            // Fallback a log local si DB falla
            $logMsg = "[VITA_HOME_RECOVERY] " . date('Y-m-d H:i:s') . " - " . $errorDetails . "\n";
            file_put_contents(ROOT_PATH . '/storage/logs/recovery_fallback.log', $logMsg, FILE_APPEND);
        }
    }

    private static function respond(\Throwable $e, string $classification, array $context): void
    {
        if ($context['is_ajax']) {
            http_response_code($e->getCode() ?: 500);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage(),
                'request_id' => $context['request_id'],
                'recovery' => $classification,
                'safe_return' => $context['safe_return_url']
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Respuesta Web normal
        if ($classification === 'RECUPERABLE') {
            // Ejemplo: CSRF, Sesión
            Session::flash('error', $e->getMessage() ?: 'Operación inválida. Intente de nuevo.');
            if (str_contains(strtolower($e->getMessage()), 'csrf')) {
                // Volver a la misma página del form
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            } elseif ($e->getCode() == 404) {
                self::renderErrorPage(404, $e, $context);
                exit;
            } elseif (str_contains(strtolower($e->getMessage()), 'sesión')) {
                // Al Login, y guardar safe return original
                header('Location: ' . View::url('auth/login'));
                exit;
            } else {
                header('Location: ' . ($context['safe_return_url'] ? View::url($context['safe_return_url']) : View::url('auth/login')));
                exit;
            }
        } elseif ($classification === 'PARCIAL') {
            // Errores recuperables por reintento
            self::renderErrorPage(503, $e, $context);
            exit;
        } else {
            // 500 Crítico
            $code = $e->getCode();
            if ($code == 403 || $code == 404) {
                self::renderErrorPage($code, $e, $context);
            } else {
                self::renderErrorPage(500, $e, $context);
            }
            exit;
        }
    }

    private static function renderErrorPage(int $code, \Throwable $e, array $context): void
    {
        http_response_code($code);
        
        // Determinar dashboard base
        $dashboard = 'auth/login';
        if ($context['rol_id'] == 1) $dashboard = 'paciente/dashboard';
        if ($context['rol_id'] == 2) $dashboard = 'profesional/agenda';
        if ($context['rol_id'] == 3) $dashboard = 'coordinador/dashboard';
        if ($context['rol_id'] == 4) $dashboard = 'admin/dashboard';

        $data = [
            'code' => $code,
            'message' => $e->getMessage(),
            'request_id' => $context['request_id'],
            'safe_return_url' => $context['safe_return_url'] ? View::url($context['safe_return_url']) : null,
            'dashboard_url' => View::url($dashboard)
        ];

        // Se usarán vistas de errores con el nuevo layout Safe Return
        echo View::error($code, $data['message'], $data);
    }
}
