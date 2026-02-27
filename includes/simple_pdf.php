<?php

class SimplePDF {
    public string $orientation;
    public float $pageWidth;
    public float $pageHeight;

    public float $marginLeft = 40;
    public float $marginRight = 40;
    public float $marginTop = 40;
    public float $marginBottom = 40;

    private float $x;
    private float $y;

    private int $fontSize = 10;
    private string $fontKey = 'F1';

    private array $pages = [];
    private string $currentContent = '';

    public function __construct(string $orientation = 'P') {
        $orientation = strtoupper($orientation);
        $this->orientation = in_array($orientation, ['P', 'L'], true) ? $orientation : 'P';

        // A4 size in points
        $w = 595.28;
        $h = 841.89;
        if ($this->orientation === 'L') {
            [$w, $h] = [$h, $w];
        }
        $this->pageWidth = $w;
        $this->pageHeight = $h;

        $this->x = $this->marginLeft;
        $this->y = $this->marginTop;
    }

    public function addPage(): void {
        $this->flushPage();
        $this->currentContent = '';
        $this->x = $this->marginLeft;
        $this->y = $this->marginTop;
    }

    public function setFont(int $size = 10, bool $bold = false): void {
        $this->fontSize = max(6, min(24, (int)$size));
        $this->fontKey = $bold ? 'F2' : 'F1';
    }

    public function ln(float $h): void {
        $this->x = $this->marginLeft;
        $this->y += $h;
        $this->ensurePageSpace(0);
    }

    public function writeLine(string $text, float $lineHeight = 14): void {
        $this->ensurePageSpace($lineHeight);
        $this->text($this->marginLeft, $this->y, $text);
        $this->y += $lineHeight;
        $this->x = $this->marginLeft;
    }

    public function writeLineCentered(string $text, float $lineHeight = 18): void {
        $this->ensurePageSpace($lineHeight);
        $available = ($this->pageWidth - $this->marginLeft - $this->marginRight);
        $tw = $this->estimateTextWidth($text);
        $x = $this->marginLeft + max(0, ($available - $tw) / 2);
        $this->text($x, $this->y, $text);
        $this->y += $lineHeight;
        $this->x = $this->marginLeft;
    }

    public function table(array $headers, array $rows, array $colWidths, float $rowPaddingY = 3, float $rowPaddingX = 2): void {
        $lineHeight = $this->fontSize + 4;
        $headerHeight = $lineHeight + ($rowPaddingY * 2);

        $drawHeader = function () use ($headers, $colWidths, $headerHeight, $rowPaddingY, $rowPaddingX) {
            $this->setFont($this->fontSize, true);
            $this->drawRow($headers, $colWidths, $headerHeight, $rowPaddingY, $rowPaddingX, true);
            $this->setFont($this->fontSize, false);
        };

        // Header (first page)
        $this->ensurePageSpace($headerHeight);
        $drawHeader();

        // Body (repeat header on new pages)
        foreach ($rows as $r) {
            $cellLines = [];
            $maxLines = 1;

            foreach ($colWidths as $i => $w) {
                $val = (string)($r[$i] ?? '');
                $wrapped = $this->wrapText($val, $w - ($rowPaddingX * 2));
                $cellLines[$i] = $wrapped;
                $maxLines = max($maxLines, count($wrapped));
            }

            $h = ($maxLines * $lineHeight) + ($rowPaddingY * 2);
            $pageBreak = $this->ensurePageSpace($h);
            if ($pageBreak) {
                $this->ensurePageSpace($headerHeight);
                $drawHeader();
            }

            $this->drawWrappedRow($cellLines, $colWidths, $h, $lineHeight, $rowPaddingY, $rowPaddingX);
        }
    }

    public function output(string $filename = 'report.pdf'): void {
        $this->flushPage();

        // Build PDF objects
        $objects = [];
        $offsets = [];

        // 1: Catalog
        $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";

        // 2: Pages (filled later)
        $objects[] = "";

        // Fonts: 3 and 4
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pageObjectIds = [];
        $contentObjectIds = [];

        foreach ($this->pages as $pageIndex => $content) {
            $contentStream = $content;
            $stream = "<< /Length " . strlen($contentStream) . " >>\nstream\n" . $contentStream . "\nendstream";

            $contentObjectIds[$pageIndex] = count($objects) + 1;
            $objects[] = $stream;

            $pageObjectIds[$pageIndex] = count($objects) + 1;
            $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->pageWidth} {$this->pageHeight}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentObjectIds[$pageIndex]} 0 R >>";
        }

        $kids = [];
        foreach ($pageObjectIds as $pid) {
            $kids[] = $pid . " 0 R";
        }
        $kidsStr = implode(' ', $kids);
        $objects[1] = "<< /Type /Pages /Kids [{$kidsStr}] /Count " . count($kids) . " >>";

        // Serialize
        $pdf = "%PDF-1.4\n";
        foreach ($objects as $i => $obj) {
            $objNum = $i + 1;
            $offsets[$objNum] = strlen($pdf);
            $pdf .= $objNum . " 0 obj\n" . $obj . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename=' . basename($filename));
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    private function flushPage(): void {
        if ($this->currentContent !== '') {
            $this->pages[] = $this->currentContent;
        }
    }

    private function ensurePageSpace(float $neededHeight): bool {
        $maxY = $this->pageHeight - $this->marginBottom;
        if (($this->y + $neededHeight) > $maxY) {
            $this->addPage();
            return true;
        }
        return false;
    }

    private function escapeText(string $s): string {
        $s = str_replace("\\", "\\\\", $s);
        $s = str_replace("(", "\\(", $s);
        $s = str_replace(")", "\\)", $s);
        // Keep ASCII-friendly
        $s = preg_replace('/[^\x09\x0A\x0D\x20-\x7E]/', ' ', $s);
        return $s;
    }

    private function estimateTextWidth(string $text): float {
        $t = $this->escapeText($text);
        $t = preg_replace('/\s+/', ' ', (string)$t);
        $charWidth = max(3.5, $this->fontSize * 0.55);
        return strlen((string)$t) * $charWidth;
    }

    public function text(float $xTopLeft, float $yTop, string $text): void {
        $x = $xTopLeft;
        $y = $this->pageHeight - $yTop;
        $t = $this->escapeText($text);
        $this->currentContent .= "BT /{$this->fontKey} {$this->fontSize} Tf 1 0 0 1 {$x} {$y} Tm ({$t}) Tj ET\n";
    }

    private function rect(float $xTopLeft, float $yTop, float $w, float $h): void {
        $x = $xTopLeft;
        $yBottom = $this->pageHeight - $yTop - $h;
        $this->currentContent .= sprintf("%.2f %.2f %.2f %.2f re S\n", $x, $yBottom, $w, $h);
    }

    private function drawRow(array $cells, array $colWidths, float $h, float $padY, float $padX, bool $border): void {
        $x = $this->marginLeft;
        $y = $this->y;
        foreach ($colWidths as $i => $w) {
            if ($border) {
                $this->rect($x, $y, $w, $h);
            }
            $txt = (string)($cells[$i] ?? '');
            $this->text($x + $padX, $y + $padY + $this->fontSize + 1, $txt);
            $x += $w;
        }
        $this->y += $h;
        $this->x = $this->marginLeft;
    }

    private function drawWrappedRow(array $cellLines, array $colWidths, float $h, float $lineHeight, float $padY, float $padX): void {
        $x = $this->marginLeft;
        $y = $this->y;
        foreach ($colWidths as $i => $w) {
            $this->rect($x, $y, $w, $h);
            $lines = $cellLines[$i] ?? [''];
            $baseY = $y + $padY + $this->fontSize + 1;
            foreach ($lines as $idx => $ln) {
                $this->text($x + $padX, $baseY + ($idx * $lineHeight), $ln);
            }
            $x += $w;
        }
        $this->y += $h;
        $this->x = $this->marginLeft;
    }

    private function wrapText(string $text, float $cellWidth): array {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return [''];
        }

        $charWidth = max(4.0, $this->fontSize * 0.62);
        $maxChars = max(1, (int)floor($cellWidth / $charWidth));

        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $w) {
            // Hard-break very long words before adding
            while (strlen($w) > $maxChars) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                $lines[] = substr($w, 0, $maxChars);
                $w = substr($w, $maxChars);
            }

            if ($w === '') {
                continue;
            }

            if ($current === '') {
                $current = $w;
                continue;
            }

            if (strlen($current . ' ' . $w) <= $maxChars) {
                $current .= ' ' . $w;
            } else {
                $lines[] = $current;
                $current = $w;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }
}
