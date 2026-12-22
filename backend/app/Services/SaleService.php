<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleService
{
    /**
     * Enregistre une vente de façon atomique : stock, détails, paiement et journal.
     * Les prix sont toujours relus depuis MySQL, jamais crus du navigateur.
     */
    public function checkout(array $payload, User $cashier): Sale
    {
        $items = collect($payload['items'] ?? []);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Le panier est vide.']);
        }

        return DB::transaction(function () use ($items, $payload, $cashier): Sale {
            $ids = $items->pluck('product_id')->filter()->unique()->all();
            $products = Product::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            $lines = $items->map(function (array $item) use ($products) {
                $product = $products->get($item['product_id'] ?? null);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages(['items' => 'Un produit du panier est indisponible.']);
                }

                $quantity = (int) ($item['quantity'] ?? 0);

                if ($quantity < 1) {
                    throw ValidationException::withMessages(['items' => 'Quantité invalide.']);
                }

                if ($product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuffisant pour {$product->name} ({$product->stock_quantity} disponibles).",
                    ]);
                }

                $gross = (float) $product->price * $quantity;
                $discount = min(max(0, (float) ($item['discount'] ?? 0)), $gross);

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => (float) $product->price,
                    'discount' => $discount,
                    'subtotal' => $gross - $discount,
                ];
            });

            $subtotal = $lines->reduce(fn (float $carry, array $line): float => $carry + $line['subtotal'], 0.0);
            $discount = min(max(0, (float) ($payload['discount'] ?? 0)), $subtotal);
            $total = $subtotal - $discount;

            $clientId = ! empty($payload['client_id']) ? (int) $payload['client_id'] : null;

            if ($clientId && ! Client::whereKey($clientId)->exists()) {
                throw ValidationException::withMessages(['client_id' => 'Client introuvable.']);
            }

            $sale = Sale::create([
                'invoice_number' => $this->invoiceNumber(),
                'user_id' => $cashier->id,
                'client_id' => $clientId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'status' => 'completed',
                'sold_at' => now(),
            ]);

            foreach ($lines as $line) {
                SaleDetail::create([
                    'sale_id' => $sale->id,
                    'product_id' => $line['product']->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount' => $line['discount'],
                    'subtotal' => $line['subtotal'],
                ]);

                StockMovement::create([
                    'product_id' => $line['product']->id,
                    'user_id' => $cashier->id,
                    'type' => 'out',
                    'quantity' => $line['quantity'],
                    'reason' => 'Vente '.$sale->invoice_number,
                    'reference' => $sale->invoice_number,
                ]);
            }

            Payment::create([
                'sale_id' => $sale->id,
                'method' => $payload['payment_method'] ?? 'cash',
                'amount' => $total,
                'reference' => $payload['payment_reference'] ?? null,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            ActivityLog::record('sale.create', 'vente', "Vente {$sale->invoice_number} enregistrée");

            return $sale->load(['items.product', 'payments', 'client', 'cashier']);
        });
    }

    private function invoiceNumber(): string
    {
        return 'SL-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}
