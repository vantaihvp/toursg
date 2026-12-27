<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stored email settings override the code defaults, so move saved subjects to
 * the new shared format. Subjects customised in the CMS are left untouched.
 */
return new class extends Migration
{
    private const NEW_SUBJECT = '[The Retro Paths] TOUR BOOKING INFORMATION #{{reference}}';

    private const OLD_SUBJECTS = [
        'confirm_subject' => 'Booking confirmed #{{reference}} — The Retro Paths',
        'admin_subject' => '🔔 New booking #{{reference}}',
        'confirmed_subject' => 'Your booking is confirmed #{{reference}} — The Retro Paths',
        'completed_subject' => 'Thank you for travelling with us #{{reference}} 🎉',
        'cancelled_subject' => 'Your booking #{{reference}} has been cancelled',
    ];

    public function up(): void
    {
        $this->replace(fn (string $key, string $old) => [$old, self::NEW_SUBJECT]);
    }

    public function down(): void
    {
        $this->replace(fn (string $key, string $old) => [self::NEW_SUBJECT, $old]);
    }

    private function replace(callable $pair): void
    {
        $row = DB::table('settings')->where('group', 'email')->first();
        $value = $row ? json_decode((string) $row->value, true) : null;
        if (! is_array($value)) {
            return;
        }

        foreach (self::OLD_SUBJECTS as $key => $old) {
            [$from, $to] = $pair($key, $old);
            if (($value[$key] ?? null) === $from) {
                $value[$key] = $to;
            }
        }

        DB::table('settings')->where('group', 'email')->update([
            'value' => json_encode($value, JSON_UNESCAPED_UNICODE),
        ]);
    }
};
