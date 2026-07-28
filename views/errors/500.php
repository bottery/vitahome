<?php
/**
 * VitaHome MVP 1.0 — Página de Error 500 (Error Crítico)
 */
$code    = $code ?? 500;
$message = $message ?? 'Ha ocurrido un error interno. El equipo técnico ha sido notificado.';
$request_id = $request_id ?? uniqid('req_');
$safe_return_url = $safe_return_url ?? null;
$dashboard_url = $dashboard_url ?? \Core\View::url('auth/login');
$user = \Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 — Error Interno | VitaHome</title>
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f8f9fa; color: #343a40; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin:0; }
        .error-card { background: #fff; padding: 3rem; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center; max-width: 500px; width: 90%; border-top: 4px solid #dc3545; }
        .code { font-size: 5rem; font-weight: 800; color: #dc3545; line-height: 1; margin-bottom: 1rem; }
        .title { font-size: 1.5rem; font-weight: 600; margin-bottom: 1rem; color: #212529; }
        .message { font-size: 1rem; color: #6c757d; margin-bottom: 2rem; line-height: 1.5; }
        .actions { display: flex; flex-direction: column; gap: 0.75rem; }
        .btn { padding: 0.75rem 1.5rem; border-radius: 6px; text-decoration: none; font-weight: 500; transition: all 0.2s; border: none; cursor: pointer; display: block; width: 100%; box-sizing: border-box; }
        .btn-primary { background: #0d6efd; color: #fff; }
        .btn-primary:hover { background: #0b5ed7; }
        .btn-secondary { background: #6c757d; color: #fff; }
        .btn-secondary:hover { background: #5c636a; }
        .btn-outline { background: transparent; border: 1px solid #ced4da; color: #495057; }
        .btn-outline:hover { background: #f8f9fa; }
        .footer { margin-top: 2rem; font-size: 0.85rem; color: #adb5bd; border-top: 1px solid #e9ecef; padding-top: 1rem; }
        .req-id { font-family: monospace; }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="code">500</div>
        <div class="title">Fallo en el Sistema</div>
        <div class="message"><?= htmlspecialchars($message) ?></div>
        
        <div class="actions">
            <?php if ($safe_return_url): ?>
                <a href="<?= \Core\View::eAttr($safe_return_url) ?>" class="btn btn-outline">Intentar Recuperar (Safe Return)</a>
            <?php endif; ?>
            <a href="<?= $dashboard_url ?>" class="btn btn-primary">Ir al Dashboard</a>
            <a href="<?= \Core\View::url('auth/login') ?>" class="btn btn-outline" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Cerrar Sesión</a>
        </div>
        
        <form id="logout-form" action="<?= \Core\View::url('auth/logout') ?>" method="POST" style="display: none;">
            <?= \Core\Csrf::tokenField() ?>
        </form>

        <div class="footer">
            Request ID: <span class="req-id"><?= htmlspecialchars($request_id) ?></span><br>
            Comunique este código a Soporte si el error persiste.
        </div>
    </div>
</body>
</html>
