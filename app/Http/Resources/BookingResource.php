<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\Tour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $usd = fn ($n) => 'USD '.number_format((float) $n, 2);

        // VND total from the CMS-configured exchange rate (1 USD = N VND).
        $rate = (int) app(\App\Services\SettingsService::class)->get('booking', 'vnd_rate', 0);
        $totalVnd = $rate > 0 ? (int) round((float) $this->total * $rate) : null;

        // Enrich each stored tour line with the tour's current featured image.
        $lines = $this->tours ?? [];
        $ids = array_values(array_filter(array_column($lines, 'id')));
        $images = $ids
            ? Tour::query()->whereIn('id', $ids)->get()->mapWithKeys(fn ($t) => [$t->id => $t->imageUrl()])
            : collect();
        $tours = array_map(function ($line) use ($images) {
            $line['image_url'] = ! empty($line['id']) ? ($images[$line['id']] ?? null) : null;

            return $line;
        }, $lines);

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'title' => $this->title,
            'customer_name' => $this->customer_name,
            'hotel' => $this->hotel,
            'customer_email' => $this->customer_email,
            'phone' => $this->phone_code.' '.$this->customer_phone,
            'nationality' => $this->nationality,
            'tour_date' => $this->tour_date?->toDateString(),
            'tour_date_label' => $this->tour_date?->translatedFormat('l, d M Y'),
            'backup_date' => $this->backup_date?->toDateString(),
            'backup_date_label' => $this->backup_date?->translatedFormat('l, d M Y'),
            'tour_time' => $this->tour_time,
            'adults' => $this->adults,
            'children' => $this->children,
            'infants' => $this->infants,
            'guests' => $this->guests(),
            'tours' => $tours,
            'discount_rate' => $this->discount_rate,
            'original_subtotal' => (float) ($this->original_subtotal ?: $this->subtotal),
            'tour_promo' => (float) ($this->tour_promo ?? 0),
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'add_ons_total' => (float) ($this->add_ons_total ?? 0),
            'total' => (float) $this->total,
            'total_formatted' => $usd($this->total),
            'total_vnd' => $totalVnd,
            'total_vnd_formatted' => $totalVnd !== null ? number_format($totalVnd, 0, ',', '.').' ₫' : null,
            'pay_option' => $this->pay_option,
            'payment_method' => $this->payment_method,
            'notes' => $this->notes,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_label' => $this->created_at?->translatedFormat('d M Y H:i'),
        ];
    }
}
