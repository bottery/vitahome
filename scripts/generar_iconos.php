<?php

declare(strict_types=1);

/**
 * VitaHome — Generador de íconos PWA (PNG puro, sin GD)
 * ============================================================
 * Dibuja el ícono de marca (cuadrado redondeado azul + cruz
 * blanca) por rasterizado directo y lo codifica como PNG con
 * zlib. Genera:
 *   public/assets/icons/icon-192.png            (purpose any)
 *   public/assets/icons/icon-512.png            (purpose any)
 *   public/assets/icons/icon-512-maskable.png   (safe zone 80%)
 *
 * Uso: C:\xampp\php\php.exe scripts\generar_iconos.php
 */

/** Codifica un bitmap RGBA (array de filas de [r,g,b,a]) como PNG. */
function png_encode(array $pixels, int $w, int $h): string
{
    $raw = '';
    for ($y = 0; $y < $h; $y++) {
        $raw .= "\x00"; // filtro None por fila
        for ($x = 0; $x < $w; $x++) {
            [$r, $g, $b, $a] = $pixels[$y][$x];
            $raw .= chr($r) . chr($g) . chr($b) . chr($a);
        }
    }

    $chunk = function (string $tipo, string $datos): string {
        $c = $tipo . $datos;
        return pack('N', strlen($datos)) . $c . pack('N', crc32($c));
    };

    $ihdr = pack('N', $w) . pack('N', $h) . "\x08\x06\x00\x00\x00"; // 8-bit RGBA
    return "\x89PNG\r\n\x1a\n"
        . $chunk('IHDR', $ihdr)
        . $chunk('IDAT', gzcompress($raw, 9))
        . $chunk('IEND', '');
}

/**
 * Dibuja el ícono: fondo degradado azul en cuadrado redondeado +
 * cruz blanca centrada. $escala reduce el motivo (maskable = 0.72).
 */
function dibujar(int $size, float $escala, bool $fondoCompleto): array
{
    // Marca: degradado del azul primario al azul profundo
    $c1 = [18, 104, 179];  // #1268B3
    $c2 = [8, 43, 78];     // #082B4E
    $radioEsquina = $fondoCompleto ? 0.0 : $size * 0.22;

    $cruzLargo = $size * 0.56 * $escala;   // largo de cada barra
    $cruzAncho = $size * 0.18 * $escala;   // grosor
    $cx = $size / 2;
    $cy = $size / 2;

    $px = [];
    for ($y = 0; $y < $size; $y++) {
        $fila = [];
        for ($x = 0; $x < $size; $x++) {
            // ¿Dentro del cuadrado redondeado?
            $dentro = true;
            if ($radioEsquina > 0) {
                $dx = max($radioEsquina - $x, $x - ($size - 1 - $radioEsquina), 0);
                $dy = max($radioEsquina - $y, $y - ($size - 1 - $radioEsquina), 0);
                $dentro = ($dx * $dx + $dy * $dy) <= $radioEsquina * $radioEsquina;
            }
            if (!$dentro) {
                $fila[] = [0, 0, 0, 0]; // transparente
                continue;
            }

            // Degradado diagonal
            $t = ($x + $y) / (2 * $size);
            $r = (int)($c1[0] + ($c2[0] - $c1[0]) * $t);
            $g = (int)($c1[1] + ($c2[1] - $c1[1]) * $t);
            $b = (int)($c1[2] + ($c2[2] - $c1[2]) * $t);

            // Cruz blanca (dos barras con puntas redondeadas)
            $enBarraH = abs($x - $cx) <= $cruzLargo / 2 && abs($y - $cy) <= $cruzAncho / 2;
            $enBarraV = abs($y - $cy) <= $cruzLargo / 2 && abs($x - $cx) <= $cruzAncho / 2;
            if ($enBarraH || $enBarraV) {
                $fila[] = [255, 255, 255, 255];
            } else {
                $fila[] = [$r, $g, $b, 255];
            }
        }
        $px[] = $fila;
    }
    return $px;
}

$dir = dirname(__DIR__) . '/public/assets/icons';
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$objetivos = [
    ['icon-192.png',          192, 1.0,  false],
    ['icon-512.png',          512, 1.0,  false],
    // Maskable: fondo a sangre completa y motivo dentro del safe zone
    ['icon-512-maskable.png', 512, 0.72, true],
];

foreach ($objetivos as [$nombre, $size, $escala, $fondo]) {
    $png = png_encode(dibujar($size, $escala, $fondo), $size, $size);
    file_put_contents($dir . '/' . $nombre, $png);
    echo "OK  {$nombre}  (" . strlen($png) . " bytes)\n";
}
echo "Íconos generados en public/assets/icons/\n";
