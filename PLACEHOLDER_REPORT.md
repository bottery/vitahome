# PLACEHOLDER REPORT
## Elementos Falsos y Mocks Detectados

| Tipo | Archivo / Módulo | Descripción / Placeholder |
|------|------------------|---------------------------|
| UI | `views/admin/dashboard.php` | Cards rápidas con badge "Próximamente" y eventos deshabilitados. |
| UI | `views/components/sidebar.php` | Opciones de menú marcadas con badge "Próximamente". |
| Backend | `app/services/AdminDashboardService.php` | Comentarios explícitos `TODO [EXTRACT_TO_REPOSITORY]` simulando lógica pendiente de arquitectura limpia. |
| Integración | `app/services/SolicitudService.php` | Método de pago forzado a `5` ('Otro') como mock temporal en flujos de prueba. |
