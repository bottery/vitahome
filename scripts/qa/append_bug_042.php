<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$bugs = <<<EOT

---

### 🔴 BUG-042 — Rutas Huérfanas y Feature Leakage (Panel Administrativo)

**RESUMEN:**  
La integración del Panel Administrativo expone en el menú lateral y en los accesos rápidos del dashboard módulos que aún no han sido desarrollados (Ej. Configuración, Reportes, Tickets, Pagos, Profesionales). Dado que estas rutas no están registradas en el `Router` ni poseen controladores o vistas, al hacer clic en ellas se genera un Error HTTP 404.

**OBJETIVO:**  
Evitar la exposición prematura de características no implementadas a los usuarios finales y asegurar la coherencia del MVC.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🔴 **Alto**  
Justificación: Afecta la percepción de estabilidad del producto en producción (enlaces rotos) y desorienta la navegación del SuperAdministrador, aunque no corrompe los datos.

**RECOMENDACIÓN:**  
1. Modificar `views/components/sidebar.php` para ocultar los ítems no desarrollados o incorporar una bandera de "Próximamente" sin enlace activo.
2. Modificar `AdminDashboardService::getQuickAccessLinks()` para establecer `'disponible' => false` en los módulos que actualmente no poseen soporte de backend.
EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
