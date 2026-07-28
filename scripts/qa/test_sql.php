<?php
$pdo = new PDO('mysql:host=localhost;dbname=vitahome_db', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

try {
    $pdo->beginTransaction();
    $sql = "UPDATE solicitudes SET profesional_id = NULL WHERE id = 7771";
    $pdo->exec($sql);
    $pdo->commit();
    echo "OK SET NULL\n";
} catch (Exception $e) {
    echo "ERROR SET NULL: " . $e->getMessage() . "\n";
}
