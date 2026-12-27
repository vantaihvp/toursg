<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'reference', 'title', 'customer_name', 'customer_email', 'phone_code', 'customer_phone', 'nationality', 'hotel',
    'tour_date', 'backup_date', 'tour_time', 'adults', 'children', 'infants', 'tours',
    'price_per_person', 'discount_rate', 'original_subtotal', 'tour_promo', 'subtotal', 'discount', 'add_ons_total', 'total',
    'pay_option', 'payment_method', 'notes', 'status',
])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'tour_date' => 'date',
            'backup_date' => 'date',
            'tours' => 'array',
            'price_per_person' => 'decimal:2',
            'original_subtotal' => 'decimal:2',
            'tour_promo' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'add_ons_total' => 'decimal:2',
            'total' => 'decimal:2',
            'adults' => 'integer',
            'children' => 'integer',
            'infants' => 'integer',
            'discount_rate' => 'integer',
        ];
    }

    /** Paying guests (used for group-discount tiers). Infants are free. */
    public function payingGuests(): int
    {
        return $this->adults + $this->children;
    }

    /** All people on the tour, including infants. */
    public function guests(): int
    {
        return $this->adults + $this->children + $this->infants;
    }
}
