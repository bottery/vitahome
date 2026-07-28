<?php
require_once __DIR__ . '/../core/Autoloader.php';
\Core\Autoloader::register();

$msg = '"><script>alert(document.cookie)</script>';
// Simulate $_GET
$_GET = ['route' => 'paciente/dashboard', 'msg' => $msg];

// Simulate SafeNavigationMiddleware
$route = $_GET['route'] ?? 'auth/login';
$params = $_GET;
unset($params['route']);
$qs = urldecode(http_build_query($params)); // What if it's urldecode?
// Ah wait! http_build_query encodes it. What if someone injected in 'route'?
// ?route=paciente/dashboard"><script>alert(1)</script>
// Then $route = paciente/dashboard"><script>alert(1)</script>
// View::url() will encode it...

echo "Wait, let's see View::url(\$route):\n";
echo \Core\View::url('paciente/dashboard&msg="><script>alert(1)</script>') . "\n";
