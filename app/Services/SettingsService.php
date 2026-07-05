<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Grouped key-value settings (general / mail / booking) with sensible
 * defaults. Reads all rows once per request (memoised) and can push the
 * mail + app config into Laravel's runtime config.
 */
class SettingsService
{
    private static ?array $cache = null;

    /**
     * @return array<string, array<string, mixed>>
     */
    public function defaults(): array
    {
        return [
            'general' => [
                'site_name' => 'The Retro Paths',
                'tagline' => 'Saigon Vintage Tours',
                'contact_email' => 'hello@theretropaths.test',
                'contact_phone' => '+84 90 000 0000',
                'address' => 'District 1, Ho Chi Minh City',
                'social' => ['whatsapp' => '', 'instagram' => '', 'tripadvisor' => '', 'facebook' => ''],
            ],
            'mail' => [
                'mailer' => env('MAIL_MAILER', 'log'),
                'host' => env('MAIL_HOST', ''),
                'port' => (int) env('MAIL_PORT', 587),
                'username' => env('MAIL_USERNAME', ''),
                'password' => env('MAIL_PASSWORD', ''),
                'encryption' => 'tls',
                'from_address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
                'from_name' => env('MAIL_FROM_NAME', 'The Retro Paths'),
                'admin_address' => env('MAIL_ADMIN_ADDRESS', 'admin@tour.test'),
            ],
            'booking' => [
                'price_per_person' => 185,
                'currency' => 'USD',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $stored = [];
        try {
            if (Schema::hasTable('settings')) {
                foreach (Setting::all() as $row) {
                    $stored[$row->group] = $row->value ?? [];
                }
            }
        } catch (\Throwable) {
            // Table not ready (e.g. during migrate) — fall back to defaults.
        }

        $merged = [];
        foreach ($this->defaults() as $group => $defaults) {
            $merged[$group] = array_merge($defaults, $stored[$group] ?? []);
        }

        return self::$cache = $merged;
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        return $this->all()[$group] ?? [];
    }

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        return $this->group($group)[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function save(string $group, array $data): array
    {
        $merged = array_merge($this->group($group), $data);
        Setting::query()->updateOrCreate(['group' => $group], ['value' => $merged]);
        self::$cache = null;

        return $merged;
    }

    /**
     * Push the stored mail + site settings into runtime config.
     */
    public function applyToConfig(): void
    {
        try {
            $mail = $this->group('mail');
            $general = $this->group('general');

            config([
                'mail.from.address' => $mail['from_address'] ?: config('mail.from.address'),
                'mail.from.name' => $mail['from_name'] ?: config('mail.from.name'),
                'mail.admin_address' => $mail['admin_address'] ?: config('mail.admin_address'),
            ]);

            if (($mail['mailer'] ?? 'log') === 'smtp' && ! empty($mail['host'])) {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $mail['host'],
                    'mail.mailers.smtp.port' => (int) $mail['port'],
                    'mail.mailers.smtp.username' => $mail['username'] ?: null,
                    'mail.mailers.smtp.password' => $mail['password'] ?: null,
                    'mail.mailers.smtp.encryption' => ($mail['encryption'] ?? '') ?: null,
                ]);
            } elseif (($mail['mailer'] ?? '') === 'log') {
                config(['mail.default' => 'log']);
            }

            if (! empty($general['site_name'])) {
                config(['app.name' => $general['site_name']]);
            }
        } catch (\Throwable) {
            // Never let settings break the boot cycle.
        }
    }
}
