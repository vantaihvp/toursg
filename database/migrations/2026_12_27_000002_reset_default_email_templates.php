<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Saving the email settings stores a copy of the built-in templates, which then
 * hides later improvements (e.g. the responsive layout). Drop stored copies that
 * are identical to a former default so the built-in template applies again.
 * Templates customised in the CMS do not match and are kept.
 */
return new class extends Migration
{
    /** md5 of former default templates, whitespace removed. */
    private const FORMER_DEFAULTS = [
        'confirm_html' => ['fda44e3daf4529596eef385b340dd913', '3dac0aea579bc19e2abcecb424dd5d05'],
        'admin_html' => ['de176ddb228ced58badd9ff7b64fd81d', 'ef8e8c8737be9792148dbb62acd2d9ec'],
        'confirmed_html' => ['22c0ebc6eceab5833cda29d8bff91ae3'],
        'completed_html' => ['e4cda650e0da3d8667f2376d77a78ee9'],
        'cancelled_html' => ['7847e4f53901b77310f403e2eee9471a'],
    ];

    public function up(): void
    {
        $row = DB::table('settings')->where('group', 'email')->first();
        $value = $row ? json_decode((string) $row->value, true) : null;
        if (! is_array($value)) {
            return;
        }

        foreach (self::FORMER_DEFAULTS as $key => $hashes) {
            $html = $value[$key] ?? null;
            if (is_string($html) && in_array(md5(preg_replace('/\s+/', '', $html)), $hashes, true)) {
                $value[$key] = null; // null => built-in default
            }
        }

        DB::table('settings')->where('group', 'email')->update([
            'value' => json_encode($value, JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function down(): void
    {
        // Nothing to restore: the built-in templates remain in use.
    }
};
