<?php

use App\Support\ApiCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Stored settings override the code defaults: set the shop's real contact info
 * and refresh the thank-you sentence in a saved confirmation template.
 */
return new class extends Migration
{
    private const OLD_TEXT = 'A confirmation email has been sent to <strong style="color:#c34a24;">{{customer_email}}</strong>. If you have any questions, feel free to contact us.';

    private const NEW_TEXT = 'We will try to reply and confirm your booking soonest. It can take up to 24 hours as we are sometimes busy on the street with other guests. Should you need an instant confirmation, please feel free to reach us at';

    public function up(): void
    {
        $this->change('general', fn (array $v) => array_merge($v, [
            'contact_phone' => '+84 813.50.60.13',
            'contact_email' => 'theretropaths@gmail.com',
        ]));

        $this->change('email', function (array $v) {
            if (is_string($v['confirm_html'] ?? null)) {
                $v['confirm_html'] = str_replace(self::OLD_TEXT, self::NEW_TEXT, $v['confirm_html']);
            }

            return $v;
        });

        // The public settings API response is cached forever.
        Cache::forget(ApiCache::SETTINGS);
    }

    public function down(): void
    {
        // Content update only: the previous values are not kept.
    }

    private function change(string $group, callable $update): void
    {
        $row = DB::table('settings')->where('group', $group)->first();
        $value = $row ? json_decode((string) $row->value, true) : null;
        if (is_array($value)) {
            DB::table('settings')->where('group', $group)->update([
                'value' => json_encode($update($value), JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
};
