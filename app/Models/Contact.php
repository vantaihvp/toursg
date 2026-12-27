<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A message sent through the public contact form.
 */
#[Fillable(['name', 'email', 'phone', 'subject', 'message', 'is_read'])]
class Contact extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_read' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }
}
