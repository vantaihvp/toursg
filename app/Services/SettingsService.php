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
                'contact_email' => 'theretropaths@gmail.com',
                'contact_phone' => '+84 813.50.60.13',
                'address' => 'District 1, Ho Chi Minh City',
                'social' => ['whatsapp' => '', 'instagram' => '', 'tripadvisor' => '', 'facebook' => ''],
                'lazy_load' => true, // lazy-load public images
                'ga_id' => '', // Google Analytics 4 measurement ID (G-XXXXXXX)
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
                'vnd_rate' => 25000, // 1 USD = N VND (for the VND total on the booking page)
                'tour_time' => '6:30 PM – 10:00 PM',
                'pickup' => 'District 1',
                // Bank transfer instructions shown when "bank" is chosen.
                'bank_name' => '',
                'bank_account_name' => '',
                'bank_account_number' => '',
                'bank_note' => '',
            ],
            'recaptcha' => [
                'enabled' => false,
                'site_key' => '',
                'secret_key' => '',
                'min_score' => 0.5, // v3 score threshold (0..1)
            ],
            'seo' => [
                'title' => '',
                'description' => '',
                'keywords' => '',
                'image' => '',
            ],
            'email' => [
                // Subjects support {{reference}} (and any other token).
                'confirm_subject' => \App\Services\EmailTemplateService::DEFAULT_SUBJECT,
                'admin_subject' => \App\Services\EmailTemplateService::DEFAULT_SUBJECT,
                // Full HTML templates (admin-editable). Empty => built-in default.
                'confirm_html' => \App\Services\EmailTemplateService::DEFAULT_CONFIRM_HTML,
                'admin_html' => \App\Services\EmailTemplateService::DEFAULT_ADMIN_HTML,
                // Customer emails sent when the admin changes a booking's status.
                'status_emails' => true, // master switch for status-change emails
                'confirmed_subject' => \App\Services\EmailTemplateService::DEFAULT_SUBJECT,
                'confirmed_html' => \App\Services\EmailTemplateService::DEFAULT_CONFIRMED_HTML,
                'completed_subject' => \App\Services\EmailTemplateService::DEFAULT_SUBJECT,
                'completed_html' => \App\Services\EmailTemplateService::DEFAULT_COMPLETED_HTML,
                'cancelled_subject' => \App\Services\EmailTemplateService::DEFAULT_SUBJECT,
                'cancelled_html' => \App\Services\EmailTemplateService::DEFAULT_CANCELLED_HTML,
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
