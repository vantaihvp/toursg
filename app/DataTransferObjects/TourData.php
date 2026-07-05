<?php

namespace App\DataTransferObjects;

use Illuminate\Support\Str;

/**
 * Immutable DTO carrying validated tour input from the HTTP layer into the
 * service/repository layers, decoupling them from the request object.
 */
final readonly class TourData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public int $price,
        public int $durationDays,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            name: $validated['name'],
            description: $validated['description'] ?? null,
            price: (int) $validated['price'],
            durationDays: (int) $validated['duration_days'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'slug' => Str::slug($this->name).'-'.Str::lower(Str::random(6)),
            'description' => $this->description,
            'price' => $this->price,
            'duration_days' => $this->durationDays,
        ];
    }
}
