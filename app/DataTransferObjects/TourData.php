<?php

namespace App\DataTransferObjects;

/**
 * Immutable DTO carrying validated tour input from the HTTP layer into the
 * service/repository layers. Slug uniqueness is resolved by the service.
 */
final readonly class TourData
{
    /**
     * @param  list<array{icon?: string, label?: string, value?: string}>  $facts
     * @param  list<array{icon?: string, title?: string, text?: string}>  $highlights
     * @param  list<array{time?: string, icon?: string, title?: string, text?: string}>  $itinerary
     * @param  list<array{icon?: string, title?: string, text?: string}>  $inclusions
     * @param  list<string>  $goodToKnow
     * @param  list<string>  $priceNotes
     */
    public function __construct(
        public string $name,
        public ?string $slug,
        public ?string $description,
        public ?string $tagline,
        public ?string $badge,
        public int $priceAdultVnd,
        public int $priceChildVnd,
        public int $priceAdultUsd,
        public int $priceChildUsd,
        public int $durationDays,
        public int $discountPercent,
        public ?string $discountLabel,
        public ?string $discountStartsAt,
        public ?string $discountEndsAt,
        public array $groupDiscounts,
        public array $addOns,
        public array $timeSlots,
        public array $facts,
        public array $highlights,
        public array $itinerary,
        public array $inclusions,
        public array $goodToKnow,
        public array $priceNotes,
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
            tagline: $v['tagline'] ?? null,
            badge: $v['badge'] ?? null,
            priceAdultVnd: (int) ($v['price_adult_vnd'] ?? 0),
            priceChildVnd: (int) ($v['price_child_vnd'] ?? 0),
            priceAdultUsd: (int) ($v['price_adult_usd'] ?? 0),
            priceChildUsd: (int) ($v['price_child_usd'] ?? 0),
            durationDays: (int) $v['duration_days'],
            discountPercent: (int) ($v['discount_percent'] ?? 0),
            discountLabel: $v['discount_label'] ?? null,
            discountStartsAt: $v['discount_starts_at'] ?? null,
            discountEndsAt: $v['discount_ends_at'] ?? null,
            groupDiscounts: self::tiers($v['group_discounts'] ?? []),
            addOns: self::addOns($v['add_ons'] ?? []),
            timeSlots: self::timeSlots($v['time_slots'] ?? []),
            facts: self::rows($v['facts'] ?? [], ['icon', 'label', 'value']),
            highlights: self::rows($v['highlights'] ?? [], ['icon', 'title', 'text']),
            itinerary: self::rows($v['itinerary'] ?? [], ['time', 'icon', 'title', 'text']),
            inclusions: self::rows($v['inclusions'] ?? [], ['icon', 'title', 'text']),
            goodToKnow: self::strings($v['good_to_know'] ?? []),
            priceNotes: self::strings($v['price_notes'] ?? []),
            metaTitle: $v['meta_title'] ?? null,
            metaDescription: $v['meta_description'] ?? null,
            focusKeyword: $v['focus_keyword'] ?? null,
            noindex: (bool) ($v['noindex'] ?? false),
        );
    }

    /**
     * Keep only whitelisted keys per row and drop rows that are entirely blank.
     *
     * @param  mixed  $rows
     * @param  list<string>  $keys
     * @return list<array<string, string>>
     */
    private static function rows($rows, array $keys): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clean = [];
            foreach ($keys as $k) {
                $clean[$k] = trim((string) ($row[$k] ?? ''));
            }
            if (implode('', $clean) !== '') { // skip fully-empty rows
                $out[] = $clean;
            }
        }

        return $out;
    }

    /**
     * Normalise group-discount tiers: keep valid {min>=1, percent 0-100},
     * cast to int, drop blanks, dedup by min, sort ascending.
     *
     * @param  mixed  $rows
     * @return list<array{min: int, percent: int}>
     */
    private static function tiers($rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $byMin = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $min = (int) ($row['min'] ?? 0);
            $percent = (int) ($row['percent'] ?? 0);
            if ($min < 1) {
                continue;
            }
            $byMin[$min] = ['min' => $min, 'percent' => max(0, min(100, $percent))];
        }
        ksort($byMin);

        return array_values($byMin);
    }

    /**
     * Normalise add-ons: keep rows with a name; price cast to non-negative int.
     * Each add-on may carry an optional icon (emoji or image URL) and description.
     *
     * @param  mixed  $rows
     * @return list<array{name: string, price: int, icon: string, description: string}>
     */
    private static function addOns($rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $out[] = [
                'name' => $name,
                'price' => max(0, (int) ($row['price'] ?? 0)),
                'icon' => trim((string) ($row['icon'] ?? '')),
                'description' => trim((string) ($row['description'] ?? '')),
            ];
        }

        return $out;
    }

    /**
     * Normalise tour-time slots: keep rows with a label.
     * icon is a short keyword (morning | afternoon | night) used to pick a glyph.
     *
     * @param  mixed  $rows
     * @return list<array{label: string, time: string, icon: string}>
     */
    private static function timeSlots($rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $out[] = [
                'label' => $label,
                'time' => trim((string) ($row['time'] ?? '')),
                'icon' => trim((string) ($row['icon'] ?? '')),
            ];
        }

        return $out;
    }

    /**
     * @param  mixed  $items
     * @return list<string>
     */
    private static function strings($items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($s) => trim((string) $s),
            $items,
        ), fn ($s) => $s !== ''));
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
            'tagline' => $this->tagline,
            'badge' => $this->badge,
            'price' => $this->priceAdultVnd, // legacy display column
            'price_adult_vnd' => $this->priceAdultVnd,
            'price_child_vnd' => $this->priceChildVnd,
            'price_adult_usd' => $this->priceAdultUsd,
            'price_child_usd' => $this->priceChildUsd,
            'duration_days' => $this->durationDays,
            'discount_percent' => $this->discountPercent,
            'discount_label' => $this->discountLabel,
            'discount_starts_at' => $this->discountStartsAt,
            'discount_ends_at' => $this->discountEndsAt,
            'group_discounts' => $this->groupDiscounts,
            'add_ons' => $this->addOns,
            'time_slots' => $this->timeSlots,
            'facts' => $this->facts,
            'highlights' => $this->highlights,
            'itinerary' => $this->itinerary,
            'inclusions' => $this->inclusions,
            'good_to_know' => $this->goodToKnow,
            'price_notes' => $this->priceNotes,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'focus_keyword' => $this->focusKeyword,
            'noindex' => $this->noindex,
        ];
    }
}
