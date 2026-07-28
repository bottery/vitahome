<?php

/**
 * Corrige mojibake (UTF-8 doble-codificado como Windows-1252) en las vistas.
 *
 * Estrategia: busca corridas de ≥2 caracteres pertenecientes al conjunto
 * "sospechoso" (los que aparecen cuando bytes UTF-8 se interpretan como
 * CP1252: Ã, Â, â, ð, €, ™, etc.). Cada corrida se re-codifica a CP1252;
 * si los bytes resultantes son UTF-8 válido, se reemplaza. El texto sano
 * (acentos sueltos, emojis correctos) queda intacto.
 *
 * Uso: C:\xampp\php\php.exe scripts\fix_mojibake.php [--dry-run]
 */

$dryRun = in_array('--dry-run', $argv ?? [], true);
$root = dirname(__DIR__);

$targets = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/views'));
foreach ($it as $f) {
    if ($f->isFile() && $f->getExtension() === 'php') {
        $targets[] = $f->getPathname();
    }
}

// Caracteres que aparecen en mojibake CP1252:
// U+0080-00FF (incluye controles C1 que sobreviven como U+0080-009F) + mapeos especiales de CP1252
$suspect = '\x{0080}-\x{00FF}\x{20AC}\x{201A}\x{0192}\x{201E}\x{2026}\x{2020}\x{2021}\x{02C6}\x{2030}\x{0160}\x{2039}\x{0152}\x{017D}\x{2018}\x{2019}\x{201C}\x{201D}\x{2022}\x{2013}\x{2014}\x{02DC}\x{2122}\x{0161}\x{203A}\x{0153}\x{017E}\x{0178}';
$pattern = '/[' . $suspect . ']{2,}/u';

// Mapa inverso CP1252: codepoint → byte original
$cp1252Special = [
    0x20AC => 0x80, 0x201A => 0x82, 0x0192 => 0x83, 0x201E => 0x84, 0x2026 => 0x85,
    0x2020 => 0x86, 0x2021 => 0x87, 0x02C6 => 0x88, 0x2030 => 0x89, 0x0160 => 0x8A,
    0x2039 => 0x8B, 0x0152 => 0x8C, 0x017D => 0x8E, 0x2018 => 0x91, 0x2019 => 0x92,
    0x201C => 0x93, 0x201D => 0x94, 0x2022 => 0x95, 0x2013 => 0x96, 0x2014 => 0x97,
    0x02DC => 0x98, 0x2122 => 0x99, 0x0161 => 0x9A, 0x203A => 0x9B, 0x0153 => 0x9C,
    0x017E => 0x9E, 0x0178 => 0x9F,
];

/**
 * Re-codifica una cadena UTF-8 a los bytes CP1252 originales.
 * A diferencia de iconv, tolera los controles C1 (U+0080-009F).
 */
function utf8ToCp1252Bytes(string $s, array $special): ?string
{
    $bytes = '';
    $len = mb_strlen($s, 'UTF-8');
    for ($i = 0; $i < $len; $i++) {
        $ch = mb_substr($s, $i, 1, 'UTF-8');
        $cp = mb_ord($ch, 'UTF-8');
        if ($cp <= 0xFF) {
            $bytes .= chr($cp);
        } elseif (isset($special[$cp])) {
            $bytes .= chr($special[$cp]);
        } else {
            return null;
        }
    }
    return $bytes;
}

$totalFiles = 0;
$totalFixes = 0;

foreach ($targets as $path) {
    $content = file_get_contents($path);
    $fixes = 0;

    $nuevo = preg_replace_callback($pattern, function ($m) use (&$fixes, $cp1252Special) {
        $run = $m[0];
        // Re-codificar la corrida a CP1252 (bytes originales)
        $bytes = utf8ToCp1252Bytes($run, $cp1252Special);
        if ($bytes === null) {
            return $run; // contiene chars sin mapeo CP1252 → no era mojibake
        }
        // ¿Los bytes forman UTF-8 válido?
        if (!mb_check_encoding($bytes, 'UTF-8')) {
            return $run;
        }
        // Evitar falsos positivos: el resultado debe ser más corto (mojibake siempre infla)
        if (mb_strlen($bytes, 'UTF-8') >= mb_strlen($run, 'UTF-8')) {
            return $run;
        }
        $fixes++;
        return $bytes;
    }, $content);

    if ($fixes > 0 && $nuevo !== $content) {
        $totalFiles++;
        $totalFixes += $fixes;
        echo str_replace($GLOBALS['root'] . DIRECTORY_SEPARATOR, '', $path) . ": {$fixes} correcciones\n";
        if (!$dryRun) {
            file_put_contents($path, $nuevo);
        }
    }
}

echo "\n" . ($dryRun ? '[DRY-RUN] ' : '') . "Total: {$totalFixes} correcciones en {$totalFiles} archivos.\n";
