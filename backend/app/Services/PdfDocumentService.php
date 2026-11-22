<?php

namespace App\Services;

/**
 * Minimal dependency-free PDF writer for simple tabular reports.
 * Uses the built-in Helvetica fonts, so all text is transliterated to ASCII.
 */
class PdfDocumentService
{
    /**
     * @param  array<int, array{text: string, bold?: bool, size?: float}>  $lines
     */
    public function render(array $lines, float $width = 595, float $height = 842): string
    {
        $content = "BT\n";

        foreach ($lines as $index => $line) {
            $font = ! empty($line['bold']) ? '/F2' : '/F1';
            $size = (float) ($line['size'] ?? 9);
            $y = $height - 36 - ($index * ($size + 5));
            $content .= "{$font} {$size} Tf\n1 0 0 1 36 {$y} Tm\n(".$this->escape($this->ascii($line['text'])).") Tj\n";
        }

        $content .= "ET\n";

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$width} {$height}] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            6 => '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= 'xref\n0 '.(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($objects as $number => $_) {
            $pdf .= sprintf('%010d 00000 n '."\n", $offsets[$number]);
        }

        $pdf .= 'trailer\n<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\n";
        $pdf .= "startxref\n{$xrefPosition}\n%%EOF\n";

        return $pdf;
    }

    private function ascii(string $text): string
    {
        $converted = function_exists('iconv')
            ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text)
            : false;

        $text = $converted === false ? $text : $converted;

        return preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
