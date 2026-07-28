<?php
/**
 * VitaHome MVP 1.0 — Página de Error 405 (Método No Permitido)
 *
 * Vista de error autocontenida. No depende de layouts ni componentes
 * para garantizar que se renderiza incluso si el sistema está roto.
 *
 * Variables disponibles:
 *   $code    — int    Código HTTP (405)
 *   $message — string Mensaje de error personalizado
 *
 * @package Views\Errors
 * @version 1.0.0
 */

$code    = $code ?? 405;
$message = $message ?? '';

$attemptedMethod = $_SERVER['REQUEST_METHOD'] ?? 'DESCONOCIDO';
$requestUri      = $_SERVER['REQUEST_URI'] ?? '/';

if (empty($message)) {
    $message = "El método HTTP \"{$attemptedMethod}\" no está permitido para esta ruta.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>405 — Método No Permitido | VitaHome</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #1a1a2e;
            color: #e0e0e0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at 50% 50%, rgba(243, 156, 18, 0.08) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(15, 52, 96, 0.1) 0%, transparent 50%);
            z-index: 0;
        }

        .error-container {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 560px;
            width: 100%;
        }

        .error-code {
            font-size: 8rem;
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(135deg, #f39c12, #e67e22);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            letter-spacing: -4px;
        }

        .error-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 1.5rem;
            background: rgba(243, 156, 18, 0.15);
            border: 2px solid rgba(243, 156, 18, 0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .error-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 1rem;
        }

        .error-message {
            font-size: 1rem;
            color: #a0a0b8;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            padding: 0 1rem;
        }

        .method-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(243, 156, 18, 0.12);
            border: 1px solid rgba(243, 156, 18, 0.3);
            border-radius: 8px;
            padding: 0.75rem 1.25rem;
            margin-bottom: 2.5rem;
            font-family: 'Consolas', 'Fira Code', monospace;
            font-size: 0.9rem;
        }

        .method-label {
            color: #8888a8;
        }

        .method-value {
            color: #f39c12;
            font-weight: 700;
        }

        .method-uri {
            color: #6c8ebf;
            word-break: break-all;
        }

        .error-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: #ffffff;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(243, 156, 18, 0.3);
        }

        .btn-secondary {
            background: rgba(15, 52, 96, 0.4);
            border: 1px solid rgba(15, 52, 96, 0.6);
            color: #a0c4ff;
        }

        .btn-secondary:hover {
            background: rgba(15, 52, 96, 0.6);
            transform: translateY(-2px);
        }

        .brand {
            margin-top: 3rem;
            font-size: 0.8rem;
            color: #444466;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .brand span {
            color: #f39c12;
            font-weight: 700;
        }

        @media (max-width: 480px) {
            .error-code { font-size: 5rem; }
            .error-title { font-size: 1.4rem; }
            .error-actions { flex-direction: column; align-items: center; }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code"><?= $code ?></div>
        <div class="error-icon"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#ED6C02" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 4.2 2.6 18a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z"/><path d="M12 9v5M12 17.5v.01"/></svg></div>
        <h1 class="error-title">Método No Permitido</h1>
        <p class="error-message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

        <div class="method-badge">
            <span class="method-label">Método:</span>
            <span class="method-value"><?= htmlspecialchars($attemptedMethod, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="method-label">en</span>
            <span class="method-uri"><?= htmlspecialchars($requestUri, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <div class="error-actions">
            <a href="javascript:history.back()" class="btn btn-secondary">← Volver Atrás</a>
            <a href="/VitaHome/" class="btn btn-primary">Ir al Inicio</a>
        </div>

        <div class="brand"><span>Vita</span>Home — MVP 1.0</div>
    </div>
</body>
</html>
