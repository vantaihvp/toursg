<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name', 'slug', 'description', 'price', 'duration_days',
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
            'duration_days' => 'integer',
            'noindex' => 'boolean',
        ];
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
