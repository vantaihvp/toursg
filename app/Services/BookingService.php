<?php

namespace App\Services;

use App\DataTransferObjects\BookingData;
use App\Mail\BookingConfirmationMail;
use App\Mail\NewBookingAdminMail;
use App\Models\Booking;
use App\Models\Tour;
use App\Repositories\Contracts\BookingRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Booking business logic: authoritative pricing (never trust the client),
 * reference generation, and the automatic confirmation/notification emails.
 */
class BookingService
{
    /** Default price per person per tour (USD) when no setting is stored. */
    public const PRICE_PER_PERSON = 185;

    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
        private readonly SettingsService $settings,
    ) {}

    private function pricePerPerson(): float
    {
        return (float) $this->settings->get('booking', 'price_per_person', self::PRICE_PER_PERSON);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->bookings->paginate($filters, $perPage);
    }

    public function create(BookingData $data): Booking
    {
        $guests = max(1, $data->guests());
        $rate = $this->discountRate($guests);
        $fallback = $this->pricePerPerson(); // used when a tour has no DB record

        // Look up the real tours (USD prices) from the database.
        $ids = array_values(array_filter(array_column($data->tours, 'id')));
        $dbTours = $ids
            ? Tour::query()->whereIn('id', $ids)->get()->keyBy('id')
            : collect();

        $lines = [];
        $subtotal = 0.0;
        foreach ($data->tours as $t) {
            $tour = ($t['id'] ?? null) ? $dbTours->get($t['id']) : null;
            $adultPrice = $tour ? (float) $tour->price_adult_usd : $fallback;
            $childPrice = $tour ? (float) $tour->price_child_usd : $fallback;
            $lineTotal = $data->adults * $adultPrice + $data->children * $childPrice;
            $subtotal += $lineTotal;
            $lines[] = [
                'id' => $t['id'] ?? null,
                'name' => $tour?->name ?? $t['name'],
                'adult_price' => $adultPrice,
                'child_price' => $childPrice,
                'total' => $lineTotal,
            ];
        }

        $discount = round($subtotal * $rate / 100, 2);

        $booking = $this->bookings->create([
            'reference' => $this->bookings->uniqueReference(),
            'customer_name' => $data->customerName,
            'customer_email' => $data->customerEmail,
            'phone_code' => $data->phoneCode,
            'customer_phone' => $data->customerPhone,
            'nationality' => $data->nationality,
            'tour_date' => $data->tourDate,
            'tour_time' => $data->tourTime,
            'adults' => $data->adults,
            'children' => $data->children,
            'tours' => $lines,
            'price_per_person' => $fallback,
            'discount_rate' => $rate,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
            'payment_method' => $data->paymentMethod,
            'notes' => $data->notes,
            'status' => 'pending',
        ]);

        $this->sendEmails($booking);

        return $booking;
    }

    public function updateStatus(Booking $booking, string $status): Booking
    {
        return $this->bookings->update($booking, ['status' => $status]);
    }

    public function delete(Booking $booking): void
    {
        $this->bookings->delete($booking);
    }

    /**
     * Group discount tiers — the more guests, the bigger the discount.
     */
    public function discountRate(int $guests): int
    {
        return match (true) {
            $guests >= 5 => 50,
            $guests >= 3 => 25,
            $guests >= 2 => 10,
            default => 0,
        };
    }

    /**
     * Fire the confirmation (customer) and notification (admin) emails.
     * Failures are logged but never block the booking.
     */
    private function sendEmails(Booking $booking): void
    {
        try {
            Mail::to($booking->customer_email)->send(new BookingConfirmationMail($booking));

            $admin = config('mail.admin_address');
            if ($admin) {
                Mail::to($admin)->send(new NewBookingAdminMail($booking));
            }
        } catch (\Throwable $e) {
            Log::error('Booking email failed: '.$e->getMessage(), ['booking' => $booking->reference]);
        }
    }
}
