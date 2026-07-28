<?php
$config = require 'config/database.php';
$pdo = new PDO('mysql:host='.$config['host'].';dbname='.$config['database'].';charset='.$config['charset'], $config['username'], $config['password'], $config['options']);
$rows = $pdo->query("SELECT * FROM auditoria ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
