<?php

namespace App\Services;

use App\DataTransferObjects\BookingData;
use App\Mail\BookingConfirmationMail;
use App\Mail\BookingStatusMail;
use App\Mail\NewBookingAdminMail;
use App\Models\Booking;
use App\Models\Tour;
use App\Repositories\Contracts\BookingRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Mail\PendingMail;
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
        $fallback = $this->pricePerPerson(); // used when a tour has no DB record

        // Look up the real tours (USD prices) from the database.
        $ids = array_values(array_filter(array_column($data->tours, 'id')));
        $dbTours = $ids
            ? Tour::query()->whereIn('id', $ids)->get()->keyBy('id')
            : collect();

        $lines = [];
        $subtotal = 0.0;         // after per-tour promo
        $originalSubtotal = 0.0; // list price, before any discount
        $discount = 0.0;         // group discount, summed per tour
        $addOnsTotal = 0.0;      // selected add-ons, summed per tour
        foreach ($data->tours as $t) {
            $tour = ($t['id'] ?? null) ? $dbTours->get($t['id']) : null;

            // Per-tour guest counts (each tour is booked independently).
            $lineAdults = max(1, (int) ($t['adults'] ?? 1));
            $lineChildren = max(0, (int) ($t['children'] ?? 0));
            $lineInfants = max(0, (int) ($t['infants'] ?? 0));
            $linePaying = $lineAdults + $lineChildren; // infants are free

            // Original (list) prices vs effective (post per-tour-promo) prices.
            $baseAdult = $tour ? (float) $tour->price_adult_usd : $fallback;
            $baseChild = $tour ? (float) $tour->price_child_usd : $fallback;
            $adultPrice = $tour ? $tour->effectiveAdultUsd() : $fallback;
            $childPrice = $tour ? $tour->effectiveChildUsd() : $fallback;

            $lineOriginal = $lineAdults * $baseAdult + $lineChildren * $baseChild;
            $lineTotal = $lineAdults * $adultPrice + $lineChildren * $childPrice;

            // Group-size discount uses THIS tour's own tiers + THIS tour's paying guests.
            $groupRate = $tour ? $tour->groupDiscountRate($linePaying) : 0;
            $lineGroup = round($lineTotal * $groupRate / 100, 2);

            // Selected add-ons — prices are re-read from the tour (never trust the client).
            $selectedAddOns = $this->resolveAddOns($tour, $t['add_ons'] ?? []);
            $lineAddOns = array_sum(array_column($selectedAddOns, 'price'));

            $subtotal += $lineTotal;
            $originalSubtotal += $lineOriginal;
            $discount += $lineGroup;
            $addOnsTotal += $lineAddOns;
            $lines[] = [
                'id' => $t['id'] ?? null,
                'name' => $tour?->name ?? $t['name'],
                'date' => $t['date'] ?? $data->tourDate,
                'backup_date' => $t['backup_date'] ?? null,
                'tour_time' => $t['tour_time'] ?? $data->tourTime,
                'adults' => $lineAdults,
                'children' => $lineChildren,
                'infants' => $lineInfants,
                'adult_price' => $adultPrice,
                'child_price' => $childPrice,
                'original_total' => $lineOriginal,
                'total' => $lineTotal,
                'group_percent' => $groupRate,
                'add_ons' => $selectedAddOns,
                'add_ons_total' => $lineAddOns,
                'final' => round($lineTotal - $lineGroup + $lineAddOns, 2),
                'discount_percent' => $tour && $tour->isOnSale() ? (int) $tour->discount_percent : 0,
            ];
        }

        $tourPromo = round($originalSubtotal - $subtotal, 2);
        $discount = round($discount, 2);
        $addOnsTotal = round($addOnsTotal, 2);
        // Blended group-discount rate (for display), since tiers can differ per tour.
        $rate = $subtotal > 0 ? (int) round($discount / $subtotal * 100) : 0;

        $booking = $this->bookings->create([
            'reference' => $this->bookings->uniqueReference(),
            'title' => $data->title,
            'customer_name' => $data->customerName,
            'customer_email' => $data->customerEmail,
            'phone_code' => $data->phoneCode,
            'customer_phone' => $data->customerPhone,
            'nationality' => $data->nationality,
            'hotel' => $data->hotel,
            'tour_date' => $data->tourDate,
            'backup_date' => $data->backupDate,
            'tour_time' => $data->tourTime,
            'adults' => $data->adults,
            'children' => $data->children,
            'infants' => $data->infants,
            'tours' => $lines,
            'price_per_person' => $fallback,
            'discount_rate' => $rate,
            'original_subtotal' => $originalSubtotal,
            'tour_promo' => $tourPromo,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'add_ons_total' => $addOnsTotal,
            'total' => $subtotal - $discount + $addOnsTotal,
            'pay_option' => $data->payOption,
            'payment_method' => $data->paymentMethod,
            'notes' => $data->notes,
            'status' => 'pending',
        ]);

        $this->sendEmails($booking);

        return $booking;
    }

    /**
     * Match the client's chosen add-on names against the tour's real add-ons,
     * returning [{name, price}] with server-side prices (never trust the client).
     *
     * @param  list<string>  $chosen
     * @return list<array{name: string, price: int}>
     */
    private function resolveAddOns(?Tour $tour, array $chosen): array
    {
        if (! $tour || empty($chosen)) {
            return [];
        }

        $available = collect($tour->add_ons ?? [])->keyBy(fn ($a) => $a['name'] ?? '');
        $out = [];
        foreach (array_unique($chosen) as $name) {
            $name = trim((string) $name);
            if ($name !== '' && $available->has($name)) {
                $out[] = ['name' => $name, 'price' => (int) ($available[$name]['price'] ?? 0)];
            }
        }

        return $out;
    }

    public function updateStatus(Booking $booking, string $status): Booking
    {
        $previous = $booking->status;
        $updated = $this->bookings->update($booking, ['status' => $status]);

        // Notify the customer when the status actually changes to a
        // customer-facing state (confirmed / completed / cancelled).
        if ($status !== $previous && EmailTemplateService::hasStatusEmail($status)) {
            $this->sendStatusEmail($updated, $status);
        }

        return $updated;
    }

    public function delete(Booking $booking): void
    {
        $this->bookings->delete($booking);
    }

    /**
     * Fire the confirmation (customer) and notification (admin) emails.
     * Failures are logged but never block the booking.
     */
    private function sendEmails(Booking $booking): void
    {
        try {
            $this->customerMail($booking)->send(new BookingConfirmationMail($booking));

            $admin = config('mail.admin_address');
            if ($admin) {
                Mail::to($admin)->send(new NewBookingAdminMail($booking));
            }
        } catch (\Throwable $e) {
            Log::error('Booking email failed: '.$e->getMessage(), ['booking' => $booking->reference]);
        }
    }

    /**
     * Mail addressed to the customer, with the shop's inbox in BCC (hidden from the customer).
     */
    private function customerMail(Booking $booking): PendingMail
    {
        $mail = Mail::to($booking->customer_email);
        $bcc = config('mail.customer_bcc');

        return $bcc ? $mail->bcc($bcc) : $mail;
    }

    /**
     * Send the customer a status-change email. Respects the master switch and
     * never blocks the status update on a mail failure.
     */
    private function sendStatusEmail(Booking $booking, string $status): void
    {
        if (! (bool) $this->settings->get('email', 'status_emails', true)) {
            return;
        }

        try {
            $this->customerMail($booking)->send(new BookingStatusMail($booking, $status));
        } catch (\Throwable $e) {
            Log::error('Booking status email failed: '.$e->getMessage(), [
                'booking' => $booking->reference,
                'status' => $status,
            ]);
        }
    }
}
