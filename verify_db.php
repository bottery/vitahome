<?php
require_once __DIR__ . '/core/Database.php';
$db = \Core\Database::getInstance();
$txs = $db->query("SELECT * FROM payment_transactions")->fetchAll();
$audits = $db->query("SELECT accion, tabla_afectada, registro_id FROM auditoria ORDER BY id DESC LIMIT 10")->fetchAll();
echo "Total transactions: " . count($txs) . "\n";
echo "Total audits: " . count($audits) . "\n";
