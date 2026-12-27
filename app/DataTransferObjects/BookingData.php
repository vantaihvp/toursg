<?php

namespace App\DataTransferObjects;

/**
 * Immutable DTO for an incoming booking request (customer + trip details).
 * Pricing is intentionally NOT taken from the client — it is recomputed
 * server-side in BookingService to prevent tampering.
 */
final readonly class BookingData
{
    /**
     * @param  array<int, array{id: int|null, name: string, date: ?string, add_ons: list<string>, adults: int, children: int, infants: int}>  $tours
     */
    public function __construct(
        public ?string $title,
        public string $customerName,
        public string $customerEmail,
        public string $phoneCode,
        public string $customerPhone,
        public ?string $nationality,
        public ?string $hotel,
        public string $tourDate,
        public ?string $backupDate,
        public string $tourTime,
        public int $adults,
        public int $children,
        public int $infants,
        public array $tours,
        public string $payOption,
        public string $paymentMethod,
        public ?string $notes,
    ) {}

    /**
     * @param  array<string, mixed>  $v
     */
    public static function fromArray(array $v): self
    {
        $tours = array_map(function ($t) {
            $addOns = is_array($t['add_ons'] ?? null)
                ? array_values(array_filter(array_map(fn ($a) => trim((string) $a), $t['add_ons']), fn ($a) => $a !== ''))
                : [];

            return [
                'id' => $t['id'] ?? null,
                'name' => $t['name'],
                'date' => $t['date'] ?? null,
                'backup_date' => $t['backup_date'] ?? null,
                'tour_time' => trim((string) ($t['tour_time'] ?? '')) ?: null,
                'add_ons' => $addOns,
                'adults' => max(1, (int) ($t['adults'] ?? 1)),
                'children' => max(0, (int) ($t['children'] ?? 0)),
                'infants' => max(0, (int) ($t['infants'] ?? 0)),
            ];
        }, $v['tours']);

        // The booking's primary date defaults to the earliest selected tour date.
        $dates = array_values(array_filter(array_column($tours, 'date')));
        sort($dates);
        $primaryDate = $dates[0] ?? ($v['tour_date'] ?? null);

        // Top-level backup = earliest per-tour backup (for the column/report).
        $backups = array_values(array_filter(array_column($tours, 'backup_date')));
        sort($backups);
        $primaryBackup = $backups[0] ?? ($v['backup_date'] ?? null);

        return new self(
            title: $v['title'] ?? null,
            customerName: $v['customer_name'],
            customerEmail: $v['customer_email'],
            phoneCode: $v['phone_code'] ?? '+84',
            customerPhone: $v['customer_phone'],
            nationality: $v['nationality'] ?? null,
            hotel: $v['hotel'] ?? null,
            tourDate: $primaryDate,
            backupDate: $primaryBackup,
            tourTime: $v['tour_time'] ?? '6:30 PM – 10:00 PM',
            adults: (int) $v['adults'],
            children: (int) ($v['children'] ?? 0),
            infants: (int) ($v['infants'] ?? 0),
            tours: $tours,
            payOption: $v['pay_option'] ?? 'full',
            paymentMethod: $v['payment_method'] ?? 'paypal',
            notes: $v['notes'] ?? null,
        );
    }

    /** Paying guests (used for group-discount tiers). Infants are free. */
    public function payingGuests(): int
    {
        return $this->adults + $this->children;
    }

    public function guests(): int
    {
        return $this->adults + $this->children + $this->infants;
    }
}
