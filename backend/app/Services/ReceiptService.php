<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Setting;

/**
 * Generates a small, dependency-free PDF receipt (Helvetica, single page).
 * Built-in fonts are WinAnsi, so text is transliterated to ASCII.
 */
class ReceiptService
{
    /**
     * @return array{filename: string, content: string}
     */
    public function generate(Sale $sale): array
    {
        $sale->loadMissing(['items', 'payments', 'customer', 'user']);

        $store = Setting::getValue('store_name', 'Sellio POS');
        $header = Setting::getValue('receipt_header', 'Thank you for shopping with Sellio');
        $footer = Setting::getValue('receipt_footer', 'Returns accepted within 7 days');

        /** @var array<int, array{text: string, bold?: bool}> $lines */
        $lines = [];
        $lines[] = ['text' => (string) $store, 'bold' => true];
        $lines[] = ['text' => (string) Setting::getValue('store_address', ''), 'bold' => false];
        $lines[] = ['text' => (string) Setting::getValue('store_phone', ''), 'bold' => false];
        $lines[] = ['text' => str_repeat('-', 36)];
        $lines[] = ['text' => 'Invoice: '.$sale->invoice_number, 'bold' => true];
        $lines[] = ['text' => 'Date: '.$sale->completed_at?->format('Y-m-d H:i').' / '.$sale->created_at->format('Y-m-d H:i')];
        $lines[] = ['text' => 'Cashier: '.$sale->user->name];
        if ($sale->customer) {
            $lines[] = ['text' => 'Customer: '.$sale->customer->name];
        }
        $lines[] = ['text' => str_repeat('-', 36)];

        foreach ($sale->items as $item) {
            $lines[] = ['text' => $this->line($item->product_name, $item->quantity.' x '.$this->money($item->unit_price).' = '.$this->money($item->line_total), 36)];
        }

        $lines[] = ['text' => str_repeat('-', 36)];
        $lines[] = ['text' => $this->line('Subtotal', $this->money($sale->subtotal), 36)];
        if ((float) $sale->discount_amount > 0) {
            $lines[] = ['text' => $this->line('Discount ('.$sale->discount_percent.'%)', '-'.$this->money($sale->discount_amount), 36)];
        }
        $lines[] = ['text' => $this->line('Tax ('.$sale->tax_rate.'%)', $this->money($sale->tax_amount), 36)];
        $lines[] = ['text' => $this->line('TOTAL', $this->money($sale->total), 36), 'bold' => true];
        $lines[] = ['text' => $this->line('Paid ('.$sale->payments->first()?->method.')', $this->money($sale->amount_paid), 36)];
        if ((float) $sale->change_amount > 0) {
            $lines[] = ['text' => $this->line('Change', $this->money($sale->change_amount), 36)];
        }
        if ($sale->loyalty_points_earned > 0) {
            $lines[] = ['text' => 'Points earned: '.$sale->loyalty_points_earned];
        }
        $lines[] = ['text' => str_repeat('-', 36)];
        $lines[] = ['text' => (string) $header];
        $lines[] = ['text' => (string) $footer];

        return [
            'filename' => 'receipt-'.$sale->invoice_number.'.pdf',
            'content' => $this->buildPdf($lines, max(380, count($lines) * 14 + 40)),
        ];
    }

    /**
     * Pad a label and value into one fixed-width line.
     */
    private function line(string $label, string $value, int $width): string
    {
        $label = $this->ascii($label);
        $value = $this->ascii($value);
        $spaces = max(1, $width - strlen($label) - strlen($value));

        return $label.str_repeat(' ', $spaces).$value;
    }

    private function money(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', ' ').' '.Setting::getValue('currency', 'MAD');
    }

    private function ascii(string $text): string
    {
        $converted = function_exists('iconv')
            ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text)
            : false;

        $text = $converted === false ? $text : $converted;

        return preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
    }

    /**
     * Minimal PDF 1.4 document with two Helvetica fonts.
     *
     * @param  array<int, array{text: string, bold?: bool}>  $lines
     */
    private function buildPdf(array $lines, int $height): string
    {
        $width = 227; // 80 mm receipt paper in points
        $content = "BT\n";

        foreach ($lines as $index => $line) {
            $font = ! empty($line['bold']) ? '/F2' : '/F1';
            $size = $index === 0 ? 12 : 8.5;
            $y = $height - 22 - ($index * 13);
            $content .= "{$font} {$size} Tf\n1 0 0 1 12 {$y} Tm\n(".$this->escape($this->ascii($line['text'])).") Tj\n";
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

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
