<?php

namespace App\Http\Resources;

use App\Models\Tour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Tour
 */
class TourResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // VND is derived live from the USD price × the CMS exchange rate
        // (Settings → Booking → vnd_rate). No VND is stored per tour.
        $rate = (int) app(\App\Services\SettingsService::class)->get('booking', 'vnd_rate', 0);
        $adultVnd = (int) round((float) $this->price_adult_usd * $rate);
        $childVnd = (int) round((float) $this->price_child_usd * $rate);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'tagline' => $this->tagline,
            'badge' => $this->badge,
            // Rich detail-page content (always arrays for the client).
            'facts' => $this->facts ?? [],
            'highlights' => $this->highlights ?? [],
            'itinerary' => $this->itinerary ?? [],
            'inclusions' => $this->inclusions ?? [],
            'good_to_know' => $this->good_to_know ?? [],
            'price_notes' => $this->price_notes ?? [],
            'price' => $adultVnd,
            'price_formatted' => number_format($adultVnd, 0, ',', '.').' ₫',

            // Multi-price (adult/child × VND/USD). VND derived from USD × rate.
            'price_adult_vnd' => $adultVnd,
            'price_child_vnd' => $childVnd,
            'price_adult_usd' => $this->price_adult_usd,
            'price_child_usd' => $this->price_child_usd,
            'prices_formatted' => [
                'adult_vnd' => number_format($adultVnd, 0, ',', '.').' ₫',
                'child_vnd' => number_format($childVnd, 0, ',', '.').' ₫',
                'adult_usd' => '$'.number_format($this->price_adult_usd),
                'child_usd' => '$'.number_format($this->price_child_usd),
            ],

            // Discount program
            'discount_percent' => (int) $this->discount_percent,
            'discount_label' => $this->discount_label,
            'discount_starts_at' => $this->discount_starts_at?->toDateString(),
            'discount_ends_at' => $this->discount_ends_at?->toDateString(),
            'on_sale' => $this->isOnSale(),
            // Effective (post-discount) USD prices — what the customer actually pays.
            'price_adult_usd_final' => $this->effectiveAdultUsd(),
            'price_child_usd_final' => $this->effectiveChildUsd(),

            // Per-tour group-size discount tiers: [{min, percent}, ...]
            'group_discounts' => $this->group_discounts ?? [],
            // Optional add-ons the customer can pick: [{name, price}, ...]
            'add_ons' => $this->add_ons ?? [],
            'time_slots' => $this->time_slots ?? [],

            'duration_days' => $this->duration_days,

            // Media
            'image' => $this->image,
            'image_url' => $this->imageUrl(),
            'images' => TourImageResource::collection($this->whenLoaded('images')),

            // SEO
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'focus_keyword' => $this->focus_keyword,
            'noindex' => $this->noindex,
            'url' => url('/tours/'.$this->slug),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
