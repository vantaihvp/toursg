<?php

namespace App\DataTransferObjects;

/**
 * Immutable DTO carrying validated hero-slide input into the service layer.
 * The image file itself is handled in the controller (multipart upload).
 */
final readonly class SlideData
{
    public function __construct(
        public ?string $caption,
        public int $sortOrder,
        public bool $isActive,
    ) {}

    /**
     * @param  array<string, mixed>  $v
     */
    public static function fromArray(array $v): self
    {
        return new self(
            caption: $v['caption'] ?? null,
            sortOrder: (int) ($v['sort_order'] ?? 0),
            isActive: (bool) ($v['is_active'] ?? true),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'caption' => $this->caption,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
        ];
    }
}
