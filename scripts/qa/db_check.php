<?php
require 'core/Autoloader.php';
\Core\Autoloader::register();
$db = \Core\Database::getInstance();
$cf = __DIR__ . '/cookie_qa_pac.txt';
echo file_get_contents($cf);
