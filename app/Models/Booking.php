<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'reference', 'customer_name', 'customer_email', 'phone_code', 'customer_phone', 'nationality',
    'tour_date', 'tour_time', 'adults', 'children', 'tours',
    'price_per_person', 'discount_rate', 'subtotal', 'discount', 'total',
    'payment_method', 'notes', 'status',
])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'tour_date' => 'date',
            'tours' => 'array',
            'price_per_person' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'adults' => 'integer',
            'children' => 'integer',
            'discount_rate' => 'integer',
        ];
    }

    public function guests(): int
    {
        return $this->adults + $this->children;
    }
}
