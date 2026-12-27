<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name', 'slug', 'description', 'tagline', 'badge', 'price', 'duration_days',
    'price_adult_vnd', 'price_child_vnd', 'price_adult_usd', 'price_child_usd',
    'discount_percent', 'discount_label', 'discount_starts_at', 'discount_ends_at',
    'group_discounts', 'add_ons', 'time_slots',
    'facts', 'highlights', 'itinerary', 'inclusions', 'good_to_know', 'price_notes',
    'image', 'meta_title', 'meta_description', 'focus_keyword', 'noindex',
])]
class Tour extends Model
{
    /** @use HasFactory<\Database\Factories\TourFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'price_adult_vnd' => 'integer',
            'price_child_vnd' => 'integer',
            'price_adult_usd' => 'integer',
            'price_child_usd' => 'integer',
            'duration_days' => 'integer',
            'discount_percent' => 'integer',
            'discount_starts_at' => 'date',
            'discount_ends_at' => 'date',
            'group_discounts' => 'array',
            'add_ons' => 'array',
            'time_slots' => 'array',
            'facts' => 'array',
            'highlights' => 'array',
            'itinerary' => 'array',
            'inclusions' => 'array',
            'good_to_know' => 'array',
            'price_notes' => 'array',
            'noindex' => 'boolean',
        ];
    }

    /**
     * This tour's group-size discount rate (%) for a given number of guests.
     * Applies the tier with the largest `min` threshold not exceeding $guests.
     */
    public function groupDiscountRate(int $guests): int
    {
        $best = 0;
        $bestMin = 0;
        foreach ($this->group_discounts ?? [] as $tier) {
            $min = (int) ($tier['min'] ?? 0);
            $pct = (int) ($tier['percent'] ?? 0);
            if ($min > 0 && $guests >= $min && $min >= $bestMin) {
                $best = $pct;
                $bestMin = $min;
            }
        }

        return $best;
    }

    /**
     * Whether the tour's discount program is currently running.
     */
    public function isOnSale(): bool
    {
        if ((int) $this->discount_percent <= 0) {
            return false;
        }
        $today = now()->startOfDay();
        if ($this->discount_starts_at && $this->discount_starts_at->gt($today)) {
            return false;
        }
        if ($this->discount_ends_at && $this->discount_ends_at->lt($today)) {
            return false;
        }

        return true;
    }

    private function applyDiscount(int|float $price): float
    {
        return $this->isOnSale()
            ? round((float) $price * (100 - (int) $this->discount_percent) / 100)
            : (float) $price;
    }

    public function effectiveAdultUsd(): float
    {
        return $this->applyDiscount($this->price_adult_usd);
    }

    public function effectiveChildUsd(): float
    {
        return $this->applyDiscount($this->price_child_usd);
    }

    /**
     * Album images for the tour.
     *
     * @return HasMany<TourImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(TourImage::class)->orderBy('position');
    }

    /**
     * Public URL of the featured image (null when unset).
     */
    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
