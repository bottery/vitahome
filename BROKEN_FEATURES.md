# BROKEN FEATURES
## Funcionalidades con Fallas Críticas

1. **Dashboard de Administrador (Analíticas)**
   - **Módulo:** `AdminDashboardService.php` / `views/admin/dashboard.php`
   - **Problema:** Los KPIs no están conectados a repositorios dedicados (dependen de consultas TODO en el servicio). La UI está incompleta, con secciones deshabilitadas (`cursor: not-allowed`).
   - **Impacto:** El Administrador no puede visualizar métricas reales.

2. **Interactividad del Frontend (AJAX / Validaciones)**
   - **Módulo:** Global (`public/js` faltante)
   - **Problema:** Ninguna de las interacciones dinámicas esperadas (modales interactivos, asincronía en formularios, validación en tiempo real) funciona debido a la ausencia total de scripts en el frontend.
   - **Impacto:** Navegación torpe. Fallos en el Journey si la conexión o los datos de carga no son perfectos.

3. **Manejo de Errores Silenciosos (Encuestas)**
   - **Módulo:** `models/Encuesta.php`
   - **Problema:** En el flujo de respuestas, los errores de duplicidad se ignoran (`return false; // absorber silenciosamente`), lo que genera pérdida de feedback sin notificar al usuario.
   - **Impacto:** Pérdida de integridad en las encuestas de calidad.
