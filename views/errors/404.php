<?php
/**
 * VitaHome MVP 1.0 — Página de Error 404 (Página No Encontrada)
 */
$code    = $code ?? 404;
$message = $message ?? 'La página que busca no existe o ha sido movida.';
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
    <title>404 — No Encontrado | VitaHome</title>
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f8f9fa; color: #343a40; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin:0; }
        .error-card { background: #fff; padding: 3rem; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center; max-width: 500px; width: 90%; }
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
        <div class="code">404</div>
        <div class="title">Recurso no encontrado</div>
        <div class="message"><?= htmlspecialchars($message) ?></div>
        
        <div class="actions">
            <?php if ($safe_return_url): ?>
                <a href="<?= \Core\View::eAttr($safe_return_url) ?>" class="btn btn-primary">Volver al último lugar seguro</a>
            <?php endif; ?>
            <a href="<?= $dashboard_url ?>" class="btn <?= $safe_return_url ? 'btn-outline' : 'btn-primary' ?>">Ir al Dashboard</a>
            <a href="<?= \Core\View::url('auth/login') ?>" class="btn btn-outline" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Cerrar Sesión</a>
        </div>
        
        <form id="logout-form" action="<?= \Core\View::url('auth/logout') ?>" method="POST" style="display: none;">
            <?= \Core\Csrf::tokenField() ?>
        </form>

        <div class="footer">
            Request ID: <span class="req-id"><?= htmlspecialchars($request_id) ?></span>
        </div>
    </div>
</body>
</html>
