<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    public const TIER_BRONZE = 'bronze';

    public const TIER_SILVER = 'silver';

    public const TIER_GOLD = 'gold';

    /** Minimum points required for each loyalty tier. */
    public const TIER_THRESHOLDS = [
        self::TIER_BRONZE => 0,
        self::TIER_SILVER => 100,
        self::TIER_GOLD => 300,
    ];

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
        'date_of_birth',
        'loyalty_points',
        'loyalty_tier',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'loyalty_points' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Derive the tier from a points balance instead of trusting a stale column. */
    public static function tierForPoints(int $points): string
    {
        if ($points >= self::TIER_THRESHOLDS[self::TIER_GOLD]) {
            return self::TIER_GOLD;
        }

        if ($points >= self::TIER_THRESHOLDS[self::TIER_SILVER]) {
            return self::TIER_SILVER;
        }

        return self::TIER_BRONZE;
    }

    /** Recalculate and persist the tier after a points change. */
    public function syncTier(): void
    {
        $tier = self::tierForPoints((int) $this->loyalty_points);

        if ($this->loyalty_tier !== $tier) {
            $this->update(['loyalty_tier' => $tier]);
        }
    }

    /**
     * @return array{tier: string, points_required: int, remaining: int}|null
     */
    public function nextTier(): ?array
    {
        $tiers = array_keys(self::TIER_THRESHOLDS);
        $current = self::tierForPoints((int) $this->loyalty_points);
        $index = array_search($current, $tiers, true);

        if ($index === false || ! isset($tiers[$index + 1])) {
            return null;
        }

        $next = $tiers[$index + 1];
        $required = self::TIER_THRESHOLDS[$next];

        return [
            'tier' => $next,
            'points_required' => $required,
            'remaining' => max(0, $required - (int) $this->loyalty_points),
        ];
    }

    public function scopeSearch($query, ?string $term)
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");
        });
    }
}
