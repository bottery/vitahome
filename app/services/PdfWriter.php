<?php

namespace App\Services;

/**
 * VitaHome — PdfWriter
 * ============================================================
 * Generador mínimo de PDF 1.4 sin dependencias externas
 * (compatible con hosting compartido, sin Composer).
 *
 * Alcance deliberado: texto Helvetica (normal/negrita), líneas y
 * rectángulos, una o varias páginas tamaño carta. Suficiente para
 * documentos administrativos (recibos F-1, fórmulas C-3). No es un
 * motor de layout: cada llamada posiciona en coordenadas absolutas.
 *
 * Sistema de coordenadas: origen ARRIBA-izquierda en puntos
 * (1 pt = 1/72"), página carta 612×792. Internamente se convierte
 * al origen abajo-izquierda del estándar PDF.
 *
 * Acentos: los textos UTF-8 se transcodifican a Windows-1252
 * (WinAnsiEncoding declarado en las fuentes).
 */
class PdfWriter
{
    private const PAGE_W = 612.0;
    private const PAGE_H = 792.0;

    /** @var string[] contenido (stream) por página */
    private array $pages = [];
    private int $current = -1;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->current = count($this->pages) - 1;
    }

    public function pageWidth(): float
    {
        return self::PAGE_W;
    }

    /**
     * Texto en (x, y) medido desde arriba-izquierda.
     */
    public function text(float $x, float $y, float $size, string $texto, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $font = $bold ? '/F2' : '/F1';
        $yPdf = self::PAGE_H - $y;
        [$r, $g, $b] = $rgb;
        $this->pages[$this->current] .= sprintf(
            "BT %.3F %.3F %.3F rg %s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $r, $g, $b, $font, $size, $x, $yPdf, $this->escape($texto)
        );
    }

    /**
     * Texto centrado horizontalmente en la página.
     */
    public function textCentered(float $y, float $size, string $texto, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $x = (self::PAGE_W - $this->textWidth($texto, $size, $bold)) / 2;
        $this->text($x, $y, $size, $texto, $bold, $rgb);
    }

    /**
     * Texto alineado a la derecha terminando en $xRight.
     */
    public function textRight(float $xRight, float $y, float $size, string $texto, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $this->text($xRight - $this->textWidth($texto, $size, $bold), $y, $size, $texto, $bold, $rgb);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $grosor = 0.75, array $rgb = [0.6, 0.6, 0.6]): void
    {
        [$r, $g, $b] = $rgb;
        $this->pages[$this->current] .= sprintf(
            "%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S\n",
            $r, $g, $b, $grosor, $x1, self::PAGE_H - $y1, $x2, self::PAGE_H - $y2
        );
    }

    /**
     * Rectángulo relleno (para franjas de encabezado / fondos suaves).
     */
    public function rectFill(float $x, float $y, float $w, float $h, array $rgb): void
    {
        [$r, $g, $b] = $rgb;
        $this->pages[$this->current] .= sprintf(
            "%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n",
            $r, $g, $b, $x, self::PAGE_H - $y - $h, $w, $h
        );
    }

    /**
     * Párrafo con salto de línea automático. Devuelve la Y siguiente.
     */
    public function paragraph(float $x, float $y, float $maxWidth, float $size, string $texto, bool $bold = false, float $leading = 1.45): float
    {
        $palabras = preg_split('/\s+/', trim($texto)) ?: [];
        $linea = '';
        foreach ($palabras as $p) {
            $tentativa = $linea === '' ? $p : $linea . ' ' . $p;
            if ($this->textWidth($tentativa, $size, $bold) > $maxWidth && $linea !== '') {
                $this->text($x, $y, $size, $linea, $bold);
                $y += $size * $leading;
                $linea = $p;
            } else {
                $linea = $tentativa;
            }
        }
        if ($linea !== '') {
            $this->text($x, $y, $size, $linea, $bold);
            $y += $size * $leading;
        }
        return $y;
    }

    /**
     * Ancho aproximado del texto en puntos (métricas Helvetica promedio).
     * Suficiente para centrar/alinear documentos administrativos.
     */
    public function textWidth(string $texto, float $size, bool $bold = false): float
    {
        $factor = $bold ? 0.545 : 0.512;
        return mb_strlen($texto, 'UTF-8') * $size * $factor;
    }

    /**
     * Ensambla el documento PDF completo.
     */
    public function output(): string
    {
        $numPaginas = count($this->pages);

        // Objetos: 1 catálogo, 2 páginas raíz, 3 fuente F1, 4 fuente F2,
        // luego por página: (page, contents)
        $objetos = [];
        $kids = [];
        $primerPagObj = 5;
        for ($i = 0; $i < $numPaginas; $i++) {
            $kids[] = ($primerPagObj + $i * 2) . ' 0 R';
        }

        $objetos[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objetos[2] = "<< /Type /Pages /Kids [" . implode(' ', $kids) . "] /Count {$numPaginas} >>";
        $objetos[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objetos[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        foreach ($this->pages as $i => $stream) {
            $pagObj = $primerPagObj + $i * 2;
            $contObj = $pagObj + 1;
            $objetos[$pagObj] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . self::PAGE_W . " " . self::PAGE_H . "] "
                . "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contObj} 0 R >>";
            $objetos[$contObj] = "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream";
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        ksort($objetos);
        foreach ($objetos as $num => $cuerpo) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$cuerpo}\nendobj\n";
        }

        $totalObjs = count($objetos) + 1;
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 {$totalObjs}\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }

    /**
     * UTF-8 → Windows-1252 + escape de caracteres reservados del PDF.
     */
    private function escape(string $texto): string
    {
        $cp1252 = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
        if ($cp1252 === false) {
            $cp1252 = preg_replace('/[^\x20-\x7E]/', '?', $texto) ?? '';
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $cp1252);
    }
}
