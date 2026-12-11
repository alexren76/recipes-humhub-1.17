<?php

namespace humhub\modules\recipes\components;

/**
 * Generatore PDF minimale senza dipendenze esterne (testo Helvetica WinAnsi + immagini JPEG).
 */
class SimplePdf
{
    const PAGE_W = 595.28;
    const PAGE_H = 841.89;
    const MARGIN = 50.0;
    const BOTTOM = 62.0;

    public $title = '';

    private $pages = [];
    private $pageImages = [];
    private $images = [];
    private $buf = '';
    private $curImages = [];
    private $y;
    private $w = [];

    public function __construct()
    {
        $this->w = [
            278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
            556, 556, 556, 556, 556, 556, 556, 556, 556, 556,
            278, 278, 584, 584, 584, 556, 1015,
            667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611,
            278, 278, 278, 469, 556, 333,
            556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500,
            334, 260, 334, 584,
        ];
        $this->y = self::PAGE_H - self::MARGIN;
    }

    /** UTF-8 -> Windows-1252 (senza emoji). */
    public static function enc(string $s): string
    {
        $s = preg_replace('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $s) ?? $s;
        $s = str_replace("\t", ' ', $s);
        return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    }

    private function esc(string $s): string
    {
        return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '']);
    }

    private function width(string $s, float $size, bool $bold): float
    {
        $t = 0;
        for ($i = 0, $n = strlen($s); $i < $n; $i++) {
            $c = ord($s[$i]);
            $t += ($c >= 32 && $c <= 126) ? $this->w[$c - 32] : 556;
        }
        return $t * $size / 1000 * ($bold ? 1.06 : 1.0);
    }

    private function wrap(string $text, float $size, bool $bold, float $maxW): array
    {
        $lines = [];
        foreach (explode("\n", str_replace("\r", '', $text)) as $para) {
            $words = preg_split('/ +/', trim($para), -1, PREG_SPLIT_NO_EMPTY);
            if (!$words) {
                $lines[] = '';
                continue;
            }
            $line = '';
            foreach ($words as $word) {
                while ($this->width($word, $size, $bold) > $maxW) {
                    $cut = strlen($word);
                    while ($cut > 1 && $this->width(substr($word, 0, $cut), $size, $bold) > $maxW) {
                        $cut--;
                    }
                    if ($line !== '') {
                        $lines[] = $line;
                        $line = '';
                    }
                    $lines[] = substr($word, 0, $cut);
                    $word = (string) substr($word, $cut);
                }
                if ($word === '') {
                    continue;
                }
                $try = $line === '' ? $word : $line . ' ' . $word;
                if ($this->width($try, $size, $bold) <= $maxW) {
                    $line = $try;
                } else {
                    $lines[] = $line;
                    $line = $word;
                }
            }
            $lines[] = $line;
        }
        return $lines;
    }

    private function flush(): void
    {
        $this->pages[] = $this->buf;
        $this->pageImages[] = $this->curImages;
    }

    public function newPage(): void
    {
        $this->flush();
        $this->buf = '';
        $this->curImages = [];
        $this->y = self::PAGE_H - self::MARGIN;
    }

    private function ensure(float $h): void
    {
        if ($this->y - $h < self::BOTTOM) {
            $this->newPage();
        }
    }

    private function put(string $encoded, float $x, int $font, float $size, array $rgb): void
    {
        $this->buf .= sprintf("BT /F%d %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n",
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $this->y, $this->esc($encoded));
    }

    /** Paragrafo. $font: 1 normale, 2 grassetto, 3 corsivo. */
    public function text(string $text, float $size = 10.5, int $font = 1, array $rgb = [0.12, 0.12, 0.12], float $indent = 0, float $leading = 1.4, float $after = 4): void
    {
        $maxW = self::PAGE_W - 2 * self::MARGIN - $indent;
        foreach ($this->wrap(self::enc($text), $size, $font === 2, $maxW) as $line) {
            $lh = $size * $leading;
            $this->ensure($lh);
            $this->y -= $size;
            $this->put($line, self::MARGIN + $indent, $font, $size, $rgb);
            $this->y -= ($lh - $size);
        }
        $this->y -= $after;
    }

    /** Voce di elenco con marcatore (già codificato in WinAnsi). */
    public function listItem(string $marker, string $text, float $size = 10.5, float $indent = 16, float $after = 2): void
    {
        $maxW = self::PAGE_W - 2 * self::MARGIN - $indent;
        $first = true;
        foreach ($this->wrap(self::enc($text), $size, false, $maxW) as $line) {
            $lh = $size * 1.4;
            $this->ensure($lh);
            $this->y -= $size;
            if ($first) {
                $this->put($marker, self::MARGIN + 2, 1, $size, [0.78, 0.25, 0.1]);
                $first = false;
            }
            $this->put($line, self::MARGIN + $indent, 1, $size, [0.12, 0.12, 0.12]);
            $this->y -= ($lh - $size);
        }
        $this->y -= $after;
    }

    public function heading(string $text, float $size = 14): void
    {
        $this->ensure($size * 3);
        $this->y -= 10;
        $this->text($text, $size, 2, [0.78, 0.25, 0.1], 0, 1.2, 2);
        $this->rule();
    }

    public function rule(): void
    {
        $this->buf .= sprintf("0.82 0.82 0.82 RG 0.6 w %.2F %.2F m %.2F %.2F l S\n",
            self::MARGIN, $this->y, self::PAGE_W - self::MARGIN, $this->y);
        $this->y -= 7;
    }

    public function space(float $h): void
    {
        $this->y -= $h;
    }

    /** Inserisce un'immagine JPEG (dati binari) ridimensionata entro maxW x maxH punti. */
    public function image(string $jpeg, int $pw, int $ph, float $maxW, float $maxH): void
    {
        $scale = min($maxW / $pw, $maxH / $ph);
        $w = $pw * $scale;
        $h = $ph * $scale;
        $this->ensure($h + 6);
        $name = 'Im' . (count($this->images) + 1);
        $this->images[$name] = [$jpeg, $pw, $ph];
        $this->curImages[$name] = true;
        $this->y -= $h;
        $this->buf .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n", $w, $h, self::MARGIN, $this->y, $name);
        $this->y -= 6;
    }

    public function output(): string
    {
        $this->flush();
        $n = count($this->pages);

        $num = 6;
        $imgNum = [];
        foreach (array_keys($this->images) as $nm) {
            $imgNum[$nm] = $num++;
        }
        $pageNum = [];
        $contNum = [];
        for ($i = 0; $i < $n; $i++) {
            $pageNum[$i] = $num++;
            $contNum[$i] = $num++;
        }
        $infoNum = $num++;
        $total = $num - 1;

        $o = [];
        $o[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = implode(' ', array_map(static fn($p) => $p . ' 0 R', $pageNum));
        $o[2] = "<< /Type /Pages /Kids [$kids] /Count $n >>";
        $o[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $o[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $o[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';

        foreach ($this->images as $nm => [$data, $w, $h]) {
            $o[$imgNum[$nm]] = "<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length "
                . strlen($data) . " >>\nstream\n" . $data . "\nendstream";
        }

        $footerTitle = self::enc($this->title);
        for ($i = 0; $i < $n; $i++) {
            $label = self::enc('Pagina ' . ($i + 1) . ' di ' . $n);
            $content = $this->pages[$i];
            $content .= sprintf("BT /F1 8 Tf 0.5 0.5 0.5 rg %.2F 32 Td (%s) Tj ET\n", self::MARGIN, $this->esc($footerTitle));
            $content .= sprintf("BT /F1 8 Tf 0.5 0.5 0.5 rg %.2F 32 Td (%s) Tj ET\n",
                self::PAGE_W - self::MARGIN - $this->width($label, 8, false), $this->esc($label));

            $xo = '';
            foreach (array_keys($this->pageImages[$i]) as $nm) {
                $xo .= "/$nm {$imgNum[$nm]} 0 R ";
            }
            $o[$pageNum[$i]] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> /XObject << %s>> >> /Contents %d 0 R >>',
                self::PAGE_W, self::PAGE_H, $xo, $contNum[$i]);
            $o[$contNum[$i]] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }
        $o[$infoNum] = '<< /Title (' . $this->esc($footerTitle) . ') /Producer (HumHub Ricette) >>';

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        for ($i = 1; $i <= $total; $i++) {
            $offsets[$i] = strlen($out);
            $out .= "$i 0 obj\n" . $o[$i] . "\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . ($total + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $total; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= "trailer\n<< /Size " . ($total + 1) . " /Root 1 0 R /Info $infoNum 0 R >>\nstartxref\n$xref\n%%EOF";
        return $out;
    }
}
