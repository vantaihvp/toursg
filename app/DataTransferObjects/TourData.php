<?php

namespace App\DataTransferObjects;

/**
 * Immutable DTO carrying validated tour input from the HTTP layer into the
 * service/repository layers. Slug uniqueness is resolved by the service.
 */
final readonly class TourData
{
    public function __construct(
        public string $name,
        public ?string $slug,
        public ?string $description,
        public int $priceAdultVnd,
        public int $priceChildVnd,
        public int $priceAdultUsd,
        public int $priceChildUsd,
        public int $durationDays,
        public ?string $metaTitle,
        public ?string $metaDescription,
        public ?string $focusKeyword,
        public bool $noindex,
    ) {}

    /**
     * @param  array<string, mixed>  $v
     */
    public static function fromArray(array $v): self
    {
        return new self(
            name: $v['name'],
            slug: $v['slug'] ?? null,
            description: $v['description'] ?? null,
            priceAdultVnd: (int) ($v['price_adult_vnd'] ?? 0),
            priceChildVnd: (int) ($v['price_child_vnd'] ?? 0),
            priceAdultUsd: (int) ($v['price_adult_usd'] ?? 0),
            priceChildUsd: (int) ($v['price_child_usd'] ?? 0),
            durationDays: (int) $v['duration_days'],
            metaTitle: $v['meta_title'] ?? null,
            metaDescription: $v['meta_description'] ?? null,
            focusKeyword: $v['focus_keyword'] ?? null,
            noindex: (bool) ($v['noindex'] ?? false),
        );
    }

    /**
     * Attributes for persistence (slug is added by the service).
     *
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->priceAdultVnd, // legacy display column
            'price_adult_vnd' => $this->priceAdultVnd,
            'price_child_vnd' => $this->priceChildVnd,
            'price_adult_usd' => $this->priceAdultUsd,
            'price_child_usd' => $this->priceChildUsd,
            'duration_days' => $this->durationDays,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'focus_keyword' => $this->focusKeyword,
            'noindex' => $this->noindex,
        ];
    }
}
