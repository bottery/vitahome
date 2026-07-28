<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;

/**
 * VitaHome MVP 1.0 — Controlador de Prueba
 *
 * Controlador simple para verificar que el Core MVC funciona
 * correctamente. No depende de vistas ni de servicios externos.
 *
 * Acciones:
 *   hello() → GET test/hello → Página de diagnóstico con estado del sistema
 *
 * Nota: Este controlador usa echo directo en lugar de View::render()
 * porque es un endpoint de verificación que debe funcionar incluso
 * cuando las vistas aún no están configuradas.
 *
 * @package App\Controllers
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class TestController extends Controller
{
    /**
     * Muestra una página de diagnóstico confirmando que el MVC opera.
     *
     * Renderiza HTML directamente con echo mostrando:
     *   - Nombre del sistema y versión
     *   - Versión de PHP en uso
     *   - Timestamp actual del servidor
     *   - Mensaje de éxito estilizado
     *
     * @return void
     */
    public function hello(): void
    {
        $phpVersion = PHP_VERSION;
        $timestamp  = date('Y-m-d H:i:s T');
        $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $phpSapi    = PHP_SAPI;

        echo <<<HTML
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>VitaHome MVP 1.0 — Diagnóstico</title>
            <style>
                *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
                body {
                    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
                    background-color: #1a1a2e;
                    color: #e0e0e0;
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 2rem;
                }
                .card {
                    background: linear-gradient(145deg, #16213e, #1a1a2e);
                    border: 1px solid #0f3460;
                    border-radius: 16px;
                    padding: 3rem;
                    max-width: 600px;
                    width: 100%;
                    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
                    text-align: center;
                }
                .logo {
                    font-size: 2.5rem;
                    font-weight: 700;
                    background: linear-gradient(135deg, #e94560, #0f3460);
                    -webkit-background-clip: text;
                    -webkit-text-fill-color: transparent;
                    background-clip: text;
                    margin-bottom: 0.5rem;
                }
                .version {
                    font-size: 0.9rem;
                    color: #a0a0b8;
                    margin-bottom: 2rem;
                    letter-spacing: 2px;
                    text-transform: uppercase;
                }
                .status-badge {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.5rem;
                    background: rgba(39, 174, 96, 0.15);
                    border: 1px solid #27ae60;
                    color: #2ecc71;
                    padding: 0.75rem 1.5rem;
                    border-radius: 50px;
                    font-size: 1rem;
                    font-weight: 600;
                    margin-bottom: 2rem;
                }
                .status-badge::before {
                    content: '';
                    width: 10px;
                    height: 10px;
                    background: #2ecc71;
                    border-radius: 50%;
                    animation: pulse 2s infinite;
                }
                @keyframes pulse {
                    0%, 100% { opacity: 1; transform: scale(1); }
                    50% { opacity: 0.5; transform: scale(0.8); }
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 1rem;
                    margin-top: 1.5rem;
                }
                .info-item {
                    background: rgba(15, 52, 96, 0.3);
                    border: 1px solid rgba(15, 52, 96, 0.5);
                    border-radius: 10px;
                    padding: 1rem;
                    text-align: left;
                }
                .info-label {
                    font-size: 0.75rem;
                    color: #8888a8;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                    margin-bottom: 0.3rem;
                }
                .info-value {
                    font-size: 1.05rem;
                    color: #e0e0e0;
                    font-weight: 500;
                }
                .footer {
                    margin-top: 2rem;
                    font-size: 0.8rem;
                    color: #555577;
                }
            </style>
        </head>
        <body>
            <div class="card">
                <div class="logo">VitaHome</div>
                <div class="version">MVP 1.0 — Core MVC Operativo</div>

                <div class="status-badge">Sistema Funcionando Correctamente</div>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">PHP Version</div>
                        <div class="info-value">{$phpVersion}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Servidor</div>
                        <div class="info-value">{$serverName}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Timestamp</div>
                        <div class="info-value">{$timestamp}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">SAPI</div>
                        <div class="info-value">{$phpSapi}</div>
                    </div>
                </div>

                <div class="footer">
                    Router ✓ &nbsp;|&nbsp; Controller ✓ &nbsp;|&nbsp; Request ✓ &nbsp;|&nbsp; Response ✓
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
}
