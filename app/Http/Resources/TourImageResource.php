<?php

namespace App\Http\Resources;

use App\Models\TourImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TourImage
 */
class TourImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'path' => $this->path,
            'caption' => $this->caption,
            'alt' => $this->alt,
            'position' => $this->position,
        ];
    }
}
