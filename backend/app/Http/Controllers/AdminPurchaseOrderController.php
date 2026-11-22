<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminPurchaseOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = PurchaseOrder::with(['supplier:id,name', 'creator:id,name', 'items.product:id,name,barcode'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('supplier_id'), fn ($query) => $query->where('supplier_id', $request->query('supplier_id')))
            ->when($request->filled('search'), fn ($query) => $query->where('order_number', 'like', '%'.$request->query('search').'%'))
            ->latest('order_date')
            ->paginate(15)
            ->withQueryString();

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateOrder($request);
        $data['order_number'] = 'PO-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        $data['user_id'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'draft';
        $data['total'] = collect($data['items'])->sum(fn (array $item) => $item['quantity'] * $item['unit_cost']);

        $order = DB::transaction(function () use ($data) {
            $order = PurchaseOrder::create($data);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'line_total' => round($item['quantity'] * $item['unit_cost'], 2),
                ]);
            }

            return $order;
        });

        return response()->json([
            'message' => 'Purchase order created successfully.',
            'data' => $order->load(['supplier', 'items.product']),
        ], 201);
    }

    public function update(Request $request, PurchaseOrder $order): JsonResponse
    {
        if ($order->status === 'received') {
            throw ValidationException::withMessages(['order' => ['A received order cannot be modified.']]);
        }

        if ($order->items()->where('received_quantity', '>', 0)->exists()) {
            throw ValidationException::withMessages([
                'order' => ['An order with received items cannot be modified.'],
            ]);
        }

        $data = $this->validateOrder($request, $order->id);
        $data['total'] = collect($data['items'])->sum(fn (array $item) => $item['quantity'] * $item['unit_cost']);

        DB::transaction(function () use ($order, $data) {
            $order->update($data);
            $order->items()->delete();

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'received_quantity' => 0,
                    'unit_cost' => $item['unit_cost'],
                    'line_total' => round($item['quantity'] * $item['unit_cost'], 2),
                ]);
            }
        });

        return response()->json([
            'message' => 'Purchase order updated successfully.',
            'data' => $order->load(['supplier', 'items.product']),
        ]);
    }

    public function destroy(PurchaseOrder $order): JsonResponse
    {
        if ($order->status === 'received' || $order->items()->where('received_quantity', '>', 0)->exists()) {
            throw ValidationException::withMessages(['order' => ['A received order cannot be deleted.']]);
        }

        $order->delete();

        return response()->json(['message' => 'Purchase order deleted successfully.']);
    }

    /**
     * Receive quantities, increase stock and write purchase stock movements atomically.
     */
    public function receive(Request $request, PurchaseOrder $order): JsonResponse
    {
        if (in_array($order->status, ['received', 'cancelled'], true)) {
            throw ValidationException::withMessages(['order' => ['This order can no longer be received.']]);
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:purchase_order_items,id'],
            'items.*.received_quantity' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $order, $request) {
            /** @var PurchaseOrder $lockedOrder */
            $lockedOrder = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $itemIds = collect($data['items'])->pluck('item_id')->all();

            /** @var \Illuminate\Support\Collection<int, PurchaseOrderItem> $items */
            $items = PurchaseOrderItem::whereIn('id', $itemIds)
                ->where('purchase_order_id', $lockedOrder->id)
                ->with('product')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($data['items'] as $line) {
                /** @var PurchaseOrderItem|null $item */
                $item = $items->get($line['item_id']);

                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => ['One of the selected lines does not belong to this order.'],
                    ]);
                }

                $remaining = (int) $item->quantity - (int) $item->received_quantity;
                $receiving = (int) $line['received_quantity'];

                if ($receiving > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => ["Cannot receive more than the remaining {$remaining} units for {$item->product->name}."],
                    ]);
                }

                if ($receiving === 0) {
                    continue;
                }

                /** @var Product $product */
                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                $before = (int) $product->stock_quantity;
                $after = $before + $receiving;
                $product->update(['stock_quantity' => $after]);

                $item->increment('received_quantity', $receiving);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => StockMovement::TYPE_PURCHASE,
                    'quantity' => $receiving,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'reference_type' => 'purchase_order',
                    'reference_id' => $lockedOrder->id,
                    'note' => "Purchase order {$lockedOrder->order_number}",
                ]);
            }

            $fullyReceived = $lockedOrder->items()
                ->whereColumn('received_quantity', '<', 'quantity')
                ->doesntExist();

            $lockedOrder->update(['status' => $fullyReceived ? 'received' : 'ordered']);
        });

        return response()->json([
            'message' => 'Purchase order received; stock updated.',
            'data' => $order->fresh()->load(['supplier', 'items.product']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOrder(Request $request, ?int $orderId = null): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'status' => ['nullable', 'in:draft,ordered'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
