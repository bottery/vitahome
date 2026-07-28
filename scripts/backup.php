#!/usr/bin/env php
<?php
/**
 * VitaHome MVP 1.0 - Backup Script
 * Generates a database dump and archives the storage folder.
 */

$dbName = getenv('DB_NAME') ?: 'vitahome_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbHost = getenv('DB_HOST') ?: 'localhost';

$date = date('Ymd_His');
$backupDir = __DIR__ . '/../storage/backups';

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0775, true);
}

$sqlFile = "{$backupDir}/{$dbName}_{$date}.sql";

$command = sprintf(
    'mysqldump -h %s -u %s %s %s > %s',
    escapeshellarg($dbHost),
    escapeshellarg($dbUser),
    $dbPass ? '-p' . escapeshellarg($dbPass) : '',
    escapeshellarg($dbName),
    escapeshellarg($sqlFile)
);

exec($command, $output, $returnVar);

if ($returnVar === 0) {
    echo "Backup completed: {$sqlFile}\n";
} else {
    echo "Backup failed.\n";
    exit(1);
}
