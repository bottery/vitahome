<?php
require_once __DIR__ . '/../core/Autoloader.php';
\Core\Autoloader::register();

// Simulate SafeNavigationMiddleware
$_GET = ['route' => 'paciente/dashboard', 'val' => '"><script>alert(1)</script>'];
$route = $_GET['route'];
$params = $_GET;
unset($params['route']);
$qs = urldecode(http_build_query($params)); // What if they used urldecode? No, the code says http_build_query
// Wait! Let's see what http_build_query does.
$qs = http_build_query($params);
$fullUrl = $route . ($qs ? '&' . $qs : '');

$context['safe_return_url'] = $fullUrl;

// Simulate RecoveryService
$safe_return_url = $context['safe_return_url'] ? \Core\View::url($context['safe_return_url']) : null;

// Output exactly what 404.php outputs
echo "<a href=\"$safe_return_url\" class=\"btn btn-primary\">Volver al último lugar seguro</a>\n";
