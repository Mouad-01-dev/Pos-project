<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Feedback;
use App\Models\LoyaltyReward;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Client-only space. Every query is scoped to the authenticated user's own
 * customer profile, sales, feedback and notifications.
 */
class ClientController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $customer = $this->customerFor($user);

        $recent = $customer
            ? Sale::where('customer_id', $customer->id)
                ->with(['items', 'payments'])
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        return response()->json([
            'user' => $user,
            'loyalty' => $this->loyaltyPayload($customer),
            'recent_purchases' => $recent->map(fn (Sale $sale) => $this->purchasePayload($sale))->toArray(),
            'promotion_count' => $this->promotionsQuery()->count(),
            'unread_notifications' => Notification::where('user_id', $user->id)->unread()->count(),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'user' => $request->user(),
                'customer' => $this->customerFor($request->user()),
            ],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
        ]);

        $user = $request->user();
        $customer = $this->customerFor($user);

        DB::transaction(function () use ($user, $customer, $data) {
            $user->update([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
            ]);

            $customer?->update([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
            ]);
        });

        return response()->json([
            'message' => 'Profile updated successfully.',
            'data' => [
                'user' => $user->fresh(),
                'customer' => $this->customerFor($user),
            ],
        ]);
    }

    public function purchases(Request $request): JsonResponse
    {
        $customer = $this->customerFor($request->user());

        $sales = Sale::where('customer_id', $customer?->id)
            ->with(['items', 'payments'])
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('to')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $sales->setCollection($sales->getCollection()->map(fn (Sale $sale) => $this->purchasePayload($sale)));

        return response()->json($sales);
    }

    /**
     * @return \Illuminate\Http\Response|\Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function purchaseReceipt(Request $request, Sale $sale, ReceiptService $receiptService)
    {
        $this->assertOwned($request->user(), $sale);

        $receipt = $receiptService->generate($sale);

        return response($receipt['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$receipt['filename'].'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function loyalty(Request $request): JsonResponse
    {
        return response()->json($this->loyaltyPayload($this->customerFor($request->user())));
    }

    public function promotions(): JsonResponse
    {
        $products = $this->promotionsQuery()->get()->map(function (Product $product) {
            $price = (float) $product->price;
            $salePrice = (float) $product->compare_at_price;
            $discount = $price > 0 ? round((1 - $salePrice / $price) * 100, 1) : 0;

            return [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name,
                'image_url' => $product->image_path ? asset('storage/'.$product->image_path) : null,
                'price' => $price,
                'sale_price' => $salePrice,
                'discount_percent' => max(0, $discount),
                'starts_at' => $product->promotion_starts_at?->toDateString(),
                'ends_at' => $product->promotion_ends_at?->toDateString(),
            ];
        });

        return response()->json(['data' => $products]);
    }

    public function feedback(Request $request): JsonResponse
    {
        $data = Feedback::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json($data);
    }

    public function storeFeedback(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $feedback = Feedback::create([
            'user_id' => $request->user()->id,
            'rating' => $data['rating'],
            'message' => $data['message'],
        ]);

        return response()->json([
            'message' => 'Thank you for your feedback.',
            'data' => $feedback,
        ], 201);
    }

    public function notifications(Request $request): JsonResponse
    {
        $query = Notification::where('user_id', $request->user()->id);
        $unread = (clone $query)->unread()->count();

        return response()->json([
            'data' => $query->latest()->limit(20)->get(),
            'unread_count' => $unread,
        ]);
    }

    public function markNotificationRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(404, 'Notification not found.');
        }

        $notification->update([
            'is_read' => true,
            'read_at' => $notification->read_at ?? now(),
        ]);

        return response()->json([
            'message' => 'Notification marked as read.',
            'data' => $notification->fresh(),
        ]);
    }

    private function customerFor(User $user): ?Customer
    {
        return Customer::where('user_id', $user->id)->first();
    }

    private function assertOwned(User $user, Sale $sale): void
    {
        $customer = $this->customerFor($user);

        if (! $customer || $sale->customer_id !== $customer->id) {
            abort(404, 'Purchase not found.');
        }
    }

    /** @return array<string, mixed> */
    private function purchasePayload(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'created_at' => $sale->created_at?->toDateTimeString(),
            'status' => $sale->status,
            'total' => (float) $sale->total,
            'payment_method' => $sale->payments->first()?->method,
            'items_count' => $sale->items->count(),
            'items' => $sale->items->map(fn ($item) => [
                'name' => $item->product_name,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ])->toArray(),
        ];
    }

    /** @return array<string, mixed> */
    private function loyaltyPayload(?Customer $customer): array
    {
        $points = (int) ($customer->loyalty_points ?? 0);
        $tier = Customer::tierForPoints($points);

        $rewards = LoyaltyReward::active()
            ->orderBy('points_required')
            ->get(['id', 'name', 'description', 'points_required', 'reward_type', 'reward_value'])
            ->map(fn (LoyaltyReward $reward) => [
                'id' => $reward->id,
                'name' => $reward->name,
                'description' => $reward->description,
                'points_required' => (int) $reward->points_required,
                'reward_type' => $reward->reward_type,
                'reward_value' => $reward->reward_value === null ? null : (float) $reward->reward_value,
                'can_redeem' => $points >= (int) $reward->points_required,
                'points_remaining' => max(0, (int) $reward->points_required - $points),
            ]);

        return [
            'points' => $points,
            'tier' => $tier,
            'next_tier' => $customer?->nextTier(),
            'rewards' => $rewards,
            'purchases_count' => $customer
                ? (int) $customer->sales()->where('status', Sale::STATUS_COMPLETED)->count()
                : 0,
            'points_earned' => $customer
                ? (int) $customer->sales()->where('status', Sale::STATUS_COMPLETED)->sum('loyalty_points_earned')
                : 0,
        ];
    }

    private function promotionsQuery()
    {
        $now = now();

        return Product::active()
            ->with('category:id,name')
            ->whereNotNull('compare_at_price')
            ->where(function ($query) use ($now) {
                $query->whereNull('promotion_starts_at')->orWhere('promotion_starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('promotion_ends_at')->orWhere('promotion_ends_at', '>=', $now);
            });
    }
}
