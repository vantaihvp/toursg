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
     * @param  array<int, array{key?: string, name: string}>  $tours
     */
    public function __construct(
        public string $customerName,
        public string $customerEmail,
        public string $phoneCode,
        public string $customerPhone,
        public ?string $nationality,
        public string $tourDate,
        public string $tourTime,
        public int $adults,
        public int $children,
        public array $tours,
        public string $paymentMethod,
        public ?string $notes,
    ) {}

    /**
     * @param  array<string, mixed>  $v
     */
    public static function fromArray(array $v): self
    {
        return new self(
            customerName: $v['customer_name'],
            customerEmail: $v['customer_email'],
            phoneCode: $v['phone_code'] ?? '+84',
            customerPhone: $v['customer_phone'],
            nationality: $v['nationality'] ?? null,
            tourDate: $v['tour_date'],
            tourTime: $v['tour_time'] ?? '6:30 PM – 10:00 PM',
            adults: (int) $v['adults'],
            children: (int) ($v['children'] ?? 0),
            tours: array_map(
                fn ($t) => ['key' => $t['key'] ?? null, 'name' => $t['name']],
                $v['tours'],
            ),
            paymentMethod: $v['payment_method'] ?? 'cash',
            notes: $v['notes'] ?? null,
        );
    }

    public function guests(): int
    {
        return $this->adults + $this->children;
    }
}
