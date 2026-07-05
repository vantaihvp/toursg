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
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'price_formatted' => number_format($this->price_adult_vnd, 0, ',', '.').' ₫',

            // Multi-price (adult/child × VND/USD)
            'price_adult_vnd' => $this->price_adult_vnd,
            'price_child_vnd' => $this->price_child_vnd,
            'price_adult_usd' => $this->price_adult_usd,
            'price_child_usd' => $this->price_child_usd,
            'prices_formatted' => [
                'adult_vnd' => number_format($this->price_adult_vnd, 0, ',', '.').' ₫',
                'child_vnd' => number_format($this->price_child_vnd, 0, ',', '.').' ₫',
                'adult_usd' => '$'.number_format($this->price_adult_usd),
                'child_usd' => '$'.number_format($this->price_child_usd),
            ],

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
