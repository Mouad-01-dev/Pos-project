<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'user_id',
        'type',
        'quantity',
        'previous_stock',
        'new_stock',
        'reason',
        'reference',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'previous_stock' => 'integer',
        'new_stock' => 'integer',
    ];

    protected static function booted(): void
    {
        static::created(function (StockMovement $movement): void {
            $product = Product::whereKey($movement->product_id)->lockForUpdate()->firstOrFail();

            $delta = match ($movement->type) {
                'in' => abs($movement->quantity),
                'out' => -abs($movement->quantity),
                'adjustment' => $movement->quantity,
                default => 0,
            };

            $newStock = $product->stock_quantity + $delta;

            if ($newStock < 0) {
                throw new RuntimeException('Stock insuffisant pour '.$product->name);
            }

            $movement->previous_stock = $product->stock_quantity;
            $movement->new_stock = $newStock;
            $product->stock_quantity = $newStock;

            $product->saveQuietly();
            $movement->saveQuietly();
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeIn($query)
    {
        return $query->where('type', 'in');
    }

    public function scopeOut($query)
    {
        return $query->where('type', 'out');
    }
}
