<?php

namespace App\Http\Resources;

use App\Models\Booking;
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

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'phone' => $this->phone_code.' '.$this->customer_phone,
            'nationality' => $this->nationality,
            'tour_date' => $this->tour_date?->toDateString(),
            'tour_date_label' => $this->tour_date?->translatedFormat('l, d M Y'),
            'tour_time' => $this->tour_time,
            'adults' => $this->adults,
            'children' => $this->children,
            'guests' => $this->guests(),
            'tours' => $this->tours,
            'discount_rate' => $this->discount_rate,
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'total' => (float) $this->total,
            'total_formatted' => $usd($this->total),
            'payment_method' => $this->payment_method,
            'notes' => $this->notes,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_label' => $this->created_at?->translatedFormat('d M Y H:i'),
        ];
    }
}
