<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Feedback;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo purchase history, feedback and notifications for the client account. */
class ClientSpaceSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::where('email', 'client@sellio.test')->first();
        $cashier = User::where('email', 'cashier@sellio.test')->first();
        $customer = $client ? Customer::where('user_id', $client->id)->first() : null;

        if (! $client || ! $cashier || ! $customer) {
            return;
        }

        $taxRate = (float) (Setting::getValue('tax_rate', 20) ?? 20);
        $loyaltyRate = (float) (Setting::getValue('loyalty_points_per_currency', 1) ?? 1);

        $history = [
            [
                'invoice' => 'DEMO-CLIENT-0001',
                'days_ago' => 8,
                'lines' => [['890100000002', 2], ['890200000001', 1]],
            ],
            [
                'invoice' => 'DEMO-CLIENT-0002',
                'days_ago' => 3,
                'lines' => [['890300000002', 1]],
            ],
        ];

        foreach ($history as $entry) {
            $products = [];
            $subtotal = 0.0;

            foreach ($entry['lines'] as [$barcode, $quantity]) {
                $product = Product::where('barcode', $barcode)->first();
                if (! $product) {
                    continue;
                }
                $products[] = ['product' => $product, 'quantity' => $quantity];
                $subtotal += (float) $product->price * $quantity;
            }

            if (! $products) {
                continue;
            }

            $tax = round($subtotal * $taxRate / 100, 2);
            $total = round($subtotal + $tax, 2);
            $date = now()->subDays($entry['days_ago']);

            $sale = Sale::updateOrCreate(
                ['invoice_number' => $entry['invoice']],
                [
                    'user_id' => $cashier->id,
                    'customer_id' => $customer->id,
                    'status' => Sale::STATUS_COMPLETED,
                    'subtotal' => round($subtotal, 2),
                    'discount_percent' => 0,
                    'discount_amount' => 0,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $tax,
                    'total' => $total,
                    'amount_paid' => $total,
                    'change_amount' => 0,
                    'loyalty_points_earned' => (int) floor($total * $loyaltyRate),
                    'completed_at' => $date,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]
            );

            foreach ($products as $line) {
                $product = $line['product'];
                $quantity = $line['quantity'];
                $lineTotal = round((float) $product->price * $quantity, 2);

                SaleItem::firstOrCreate(
                    ['sale_id' => $sale->id, 'product_id' => $product->id],
                    [
                        'product_name' => $product->name,
                        'barcode' => $product->barcode,
                        'quantity' => $quantity,
                        'unit_price' => $product->price,
                        'discount_amount' => 0,
                        'tax_amount' => round($lineTotal * $taxRate / 100, 2),
                        'line_total' => $lineTotal,
                        'returned_quantity' => 0,
                    ]
                );
            }

            Payment::firstOrCreate(
                ['sale_id' => $sale->id, 'method' => 'cash'],
                [
                    'amount' => $total,
                    'status' => 'completed',
                    'paid_at' => $date,
                ]
            );
        }

        Feedback::updateOrCreate(
            ['user_id' => $client->id, 'message' => 'Fast checkout and a very clear receipt. Thank you!'],
            ['rating' => 5, 'is_reviewed' => true]
        );

        Notification::updateOrCreate(
            ['user_id' => $client->id, 'title' => 'Welcome to your Sellio space'],
            [
                'body' => 'Review your purchases, track loyalty points and discover current promotions here.',
                'type' => 'info',
                'is_read' => false,
            ]
        );

        Notification::updateOrCreate(
            ['user_id' => $client->id, 'title' => 'New promotion available'],
            [
                'body' => 'Orange Juice 1L is currently on promotion. Ask a cashier at checkout.',
                'type' => 'promotion',
                'is_read' => false,
            ]
        );
    }
}
