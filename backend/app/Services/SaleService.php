<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RegisterShift;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a sale as one atomic transaction: stock is locked, totals are
 * recalculated server-side, payments are recorded and loyalty points awarded.
 */
class SaleService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(User $cashier, array $payload): Sale
    {
        return DB::transaction(function () use ($cashier, $payload) {
            $items = $this->aggregateItems($payload['items']);
            $productIds = array_keys($items);

            /** @var \Illuminate\Support\Collection<int, Product> $products */
            $products = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotal = 0.0;

            foreach ($items as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => ["Product #{$productId} is not available."],
                    ]);
                }

                if ($product->track_stock && $product->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => ["Not enough stock for {$product->name} ({$product->stock_quantity} left)."],
                    ]);
                }

                $unitPrice = $product->isPromotionActive()
                    ? (float) $product->compare_at_price
                    : (float) $product->price;
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $discountPercent = (float) ($payload['discount_percent'] ?? 0);
            $maxDiscount = (float) ($cashier->max_discount_percent ?? 0);

            if ($discountPercent < 0 || $discountPercent > $maxDiscount) {
                throw ValidationException::withMessages([
                    'discount_percent' => ["Discount cannot exceed your limit of {$maxDiscount}%."],
                ]);
            }

            $discountAmount = round($subtotal * $discountPercent / 100, 2);
            $taxRate = (float) (Setting::getValue('tax_rate', 0) ?? 0);
            $taxAmount = round(($subtotal - $discountAmount) * $taxRate / 100, 2);
            $total = round($subtotal - $discountAmount + $taxAmount, 2);
            $amountPaid = round((float) $payload['amount_paid'], 2);

            if ($amountPaid + 0.001 < $total) {
                throw ValidationException::withMessages([
                    'amount_paid' => ['The amount paid is lower than the sale total.'],
                ]);
            }

            $shift = $this->openShiftFor($cashier);
            $customer = isset($payload['customer_id'])
                ? Customer::whereKey($payload['customer_id'])->lockForUpdate()->first()
                : null;

            $sale = Sale::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'user_id' => $cashier->id,
                'customer_id' => $customer?->id,
                'register_shift_id' => $shift?->id,
                'status' => Sale::STATUS_COMPLETED,
                'subtotal' => $subtotal,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'amount_paid' => $amountPaid,
                'change_amount' => round($amountPaid - $total, 2),
                'loyalty_points_earned' => $customer
                    ? (int) floor($total * (float) (Setting::getValue('loyalty_points_per_currency', 1) ?? 1))
                    : 0,
                'notes' => $payload['notes'] ?? null,
                'completed_at' => now(),
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'barcode' => $product->barcode,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => 0,
                    'tax_amount' => round($line['line_total'] * $taxRate / 100, 2),
                    'line_total' => $line['line_total'],
                ]);

                if ($product->track_stock) {
                    $before = (int) $product->stock_quantity;
                    $after = $before - $line['quantity'];

                    $product->update(['stock_quantity' => $after]);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $cashier->id,
                        'type' => StockMovement::TYPE_SALE,
                        'quantity' => -$line['quantity'],
                        'quantity_before' => $before,
                        'quantity_after' => $after,
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'note' => "Sale {$sale->invoice_number}",
                    ]);
                }
            }

            Payment::create([
                'sale_id' => $sale->id,
                'method' => $payload['payment_method'],
                'amount' => $amountPaid,
                'reference' => $payload['payment_reference'] ?? null,
                'status' => 'completed',
                'paid_at' => now(),
            ]);

            if ($shift) {
                $column = $payload['payment_method'] === 'cash' ? 'total_cash' : 'total_card';
                $shift->increment($column, $total);
                $shift->increment('sales_count');
                $shift->update(['expected_cash' => (float) $shift->opening_cash + (float) $shift->total_cash]);
            }

            if ($customer && $sale->loyalty_points_earned > 0) {
                $points = (int) $customer->loyalty_points + (int) $sale->loyalty_points_earned;
                $customer->update([
                    'loyalty_points' => $points,
                    'loyalty_tier' => Customer::tierForPoints($points),
                ]);
            }

            return $sale->load(['items', 'payments', 'customer', 'shift']);
        });
    }

    /**
     * Cancel or refund a completed sale: restore stock, log movements and
     * roll back loyalty/payment/register effects in one transaction.
     */
    public function reverse(Sale $sale, string $action, User $admin, ?string $note = null): Sale
    {
        if (! in_array($action, ['cancel', 'refund'], true)) {
            throw ValidationException::withMessages(['type' => ['Unsupported sale action.']]);
        }

        return DB::transaction(function () use ($sale, $action, $admin, $note) {
            /** @var Sale $locked */
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Sale::STATUS_COMPLETED) {
                throw ValidationException::withMessages([
                    'sale' => ['Only completed sales can be cancelled or refunded.'],
                ]);
            }

            $type = $action === 'cancel' ? StockMovement::TYPE_CANCELLATION : StockMovement::TYPE_RETURN;
            $items = SaleItem::where('sale_id', $locked->id)->with('product')->lockForUpdate()->get();

            foreach ($items as $item) {
                $restoring = (int) $item->quantity - (int) $item->returned_quantity;
                if ($restoring <= 0 || ! $item->product || ! $item->product->track_stock) {
                    continue;
                }

                /** @var Product $product */
                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                $before = (int) $product->stock_quantity;
                $after = $before + $restoring;
                $product->update(['stock_quantity' => $after]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $admin->id,
                    'type' => $type,
                    'quantity' => $restoring,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'reference_type' => 'sale',
                    'reference_id' => $locked->id,
                    'note' => ($note ? $note.': ' : '')."Reversal of {$locked->invoice_number}",
                ]);

                $item->increment('returned_quantity', $restoring);
            }

            $status = $action === 'cancel' ? Sale::STATUS_CANCELLED : Sale::STATUS_REFUNDED;
            $notes = trim(($locked->notes ?? '').' '.($note ? '['.strtoupper($action).'] '.$note : ''));
            $locked->update(['status' => $status, 'notes' => $notes ?: null]);

            if ($action === 'refund') {
                Payment::where('sale_id', $locked->id)->update(['status' => 'refunded']);
            }

            if ($locked->customer_id && $locked->loyalty_points_earned > 0) {
                /** @var Customer|null $customer */
                $customer = Customer::whereKey($locked->customer_id)->lockForUpdate()->first();
                if ($customer) {
                    $points = max(0, (int) $customer->loyalty_points - (int) $locked->loyalty_points_earned);
                    $customer->update([
                        'loyalty_points' => $points,
                        'loyalty_tier' => Customer::tierForPoints($points),
                    ]);
                }
            }

            if ($locked->register_shift_id) {
                /** @var RegisterShift|null $shift */
                $shift = RegisterShift::whereKey($locked->register_shift_id)->lockForUpdate()->first();
                $method = Payment::where('sale_id', $locked->id)->value('method');

                if ($shift) {
                    $column = $method === 'card' ? 'total_card' : 'total_cash';
                    $shift->decrement($column, $locked->total);
                    $shift->decrement('sales_count');
                    $shift->update([
                        'expected_cash' => (float) $shift->opening_cash + (float) $shift->total_cash,
                    ]);
                }
            }

            return $locked->fresh()->load(['items', 'payments', 'customer', 'user', 'shift']);
        });
    }

    /**
     * Merge repeated products so stock is checked once per product.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, int> product id => quantity
     */
    private function aggregateItems(array $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $item['quantity'];
        }

        return $quantities;
    }

    /**
     * Reuse the cashier's open shift, or open one with zero float automatically.
     */
    private function openShiftFor(User $cashier): ?RegisterShift
    {
        $open = RegisterShift::where('user_id', $cashier->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if ($open) {
            return $open;
        }

        return RegisterShift::create([
            'user_id' => $cashier->id,
            'shift_number' => 'SHIFT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'opened_at' => now(),
            'opening_cash' => 0,
            'status' => 'open',
        ]);
    }

    private function generateInvoiceNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Sale::where('invoice_number', $number)->exists());

        return $number;
    }
}
