<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Support\ApiCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /**
     * Public subset used by the storefront (site name, contact, socials).
     */
    public function publicSettings(): JsonResponse
    {
        // Cached until settings are saved (or the admin clears the cache).
        $payload = Cache::rememberForever(ApiCache::SETTINGS, function () {
            $g = $this->settings->group('general');

            return [
                'site_name' => $g['site_name'] ?? null,
                'tagline' => $g['tagline'] ?? null,
                'contact_email' => $g['contact_email'] ?? null,
                'contact_phone' => $g['contact_phone'] ?? null,
                'address' => $g['address'] ?? null,
                'social' => $g['social'] ?? [],
                'lazy_load' => (bool) ($g['lazy_load'] ?? true),
                'booking' => $this->bookingPublic(),
                'seo' => $this->settings->group('seo'),
                'recaptcha' => [
                    // Public subset only — the secret key is never exposed.
                    'enabled' => (bool) ($this->settings->get('recaptcha', 'enabled', false)),
                    'site_key' => (string) ($this->settings->get('recaptcha', 'site_key', '')),
                ],
            ];
        });

        return response()->json($payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingPublic(): array
    {
        $b = $this->settings->group('booking');

        return [
            'tour_time' => $b['tour_time'] ?? '6:30 PM – 10:00 PM',
            'pickup' => $b['pickup'] ?? 'District 1',
            'vnd_rate' => (int) ($b['vnd_rate'] ?? 0),
            'bank' => [
                'name' => $b['bank_name'] ?? '',
                'account_name' => $b['bank_account_name'] ?? '',
                'account_number' => $b['bank_account_number'] ?? '',
                'note' => $b['bank_note'] ?? '',
            ],
        ];
    }

    /**
     * Full settings (admin only).
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json($this->settings->all());
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'general' => ['sometimes', 'array'],
            'general.site_name' => ['sometimes', 'string', 'max:255'],
            'general.tagline' => ['sometimes', 'nullable', 'string', 'max:255'],
            'general.contact_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'general.contact_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'general.address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'general.social' => ['sometimes', 'array'],
            'general.lazy_load' => ['sometimes', 'boolean'],

            'mail' => ['sometimes', 'array'],
            'mail.mailer' => ['sometimes', 'in:log,smtp'],
            'mail.host' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mail.port' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'],
            'mail.username' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mail.password' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mail.encryption' => ['sometimes', 'nullable', 'in:tls,ssl,none,'],
            'mail.from_address' => ['sometimes', 'nullable', 'email', 'max:255'],
            'mail.from_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mail.admin_address' => ['sometimes', 'nullable', 'email', 'max:255'],

            'booking' => ['sometimes', 'array'],
            'booking.price_per_person' => ['sometimes', 'numeric', 'min:0'],
            'booking.vnd_rate' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'booking.currency' => ['sometimes', 'string', 'max:8'],
            'booking.tour_time' => ['sometimes', 'nullable', 'string', 'max:100'],
            'booking.pickup' => ['sometimes', 'nullable', 'string', 'max:255'],
            'booking.bank_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'booking.bank_account_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'booking.bank_account_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'booking.bank_note' => ['sometimes', 'nullable', 'string', 'max:500'],

            'general.ga_id' => ['sometimes', 'nullable', 'string', 'max:50'],

            'seo' => ['sometimes', 'array'],
            'seo.title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo.description' => ['sometimes', 'nullable', 'string', 'max:320'],
            'seo.keywords' => ['sometimes', 'nullable', 'string', 'max:255'],
            'seo.image' => ['sometimes', 'nullable', 'string', 'max:2048'],

            'email' => ['sometimes', 'array'],
            'email.confirm_subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email.admin_subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email.confirm_html' => ['sometimes', 'nullable', 'string', 'max:60000'],
            'email.admin_html' => ['sometimes', 'nullable', 'string', 'max:60000'],
            // Status-change customer emails.
            'email.status_emails' => ['sometimes', 'boolean'],
            'email.confirmed_subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email.confirmed_html' => ['sometimes', 'nullable', 'string', 'max:60000'],
            'email.completed_subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email.completed_html' => ['sometimes', 'nullable', 'string', 'max:60000'],
            'email.cancelled_subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email.cancelled_html' => ['sometimes', 'nullable', 'string', 'max:60000'],

            'recaptcha' => ['sometimes', 'array'],
            'recaptcha.enabled' => ['sometimes', 'boolean'],
            'recaptcha.site_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'recaptcha.secret_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'recaptcha.min_score' => ['sometimes', 'numeric', 'min:0', 'max:1'],
        ]);

        foreach (['general', 'mail', 'booking', 'seo', 'email', 'recaptcha'] as $group) {
            if (isset($data[$group])) {
                $this->settings->save($group, $data[$group]);
            }
        }

        // Storefront public settings (site name, socials, SEO) may have changed.
        Cache::forget(ApiCache::SETTINGS);

        return response()->json($this->settings->all());
    }

    /**
     * Flush the public API response caches (admin action from the CMS).
     */
    public function clearCache(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        ApiCache::flushPublic();

        return response()->json(['message' => 'Đã xoá cache API. Nội dung sẽ được tải mới ở lần truy cập tiếp theo.']);
    }

    /**
     * Send a test email using the current (saved) mail configuration.
     */
    public function testEmail(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate(['to' => ['required', 'email']]);

        try {
            Mail::raw(
                "Đây là email thử từ ".config('app.name').".\n\nNếu bạn nhận được email này, cấu hình SMTP đã hoạt động.",
                fn ($m) => $m->to($validated['to'])->subject('✅ Email thử — '.config('app.name')),
            );

            return response()->json([
                'message' => "Đã gửi email thử tới {$validated['to']} (mailer: ".config('mail.default').').',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Gửi thất bại: '.$e->getMessage()], 422);
        }
    }

    /**
     * Render an email template (against a sample/latest booking) for live preview.
     */
    public function emailPreview(Request $request, \App\Services\EmailTemplateService $mail): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'type' => ['required', 'in:confirm,admin,confirmed,completed,cancelled'],
            'template' => ['nullable', 'string', 'max:60000'],
        ]);

        $booking = $mail->sampleBooking();
        $type = $data['type'];

        // Defaults + subject config per preview type.
        $defaults = [
            'confirm' => [\App\Services\EmailTemplateService::DEFAULT_CONFIRM_HTML, 'confirm_subject', \App\Services\EmailTemplateService::DEFAULT_SUBJECT],
            'admin' => [\App\Services\EmailTemplateService::DEFAULT_ADMIN_HTML, 'admin_subject', \App\Services\EmailTemplateService::DEFAULT_SUBJECT],
        ];
        foreach (\App\Services\EmailTemplateService::STATUS_EMAILS as $status => $cfg) {
            $defaults[$status] = [$cfg['default_html'], $cfg['subject_key'], $cfg['default_subject']];
        }

        [$defaultHtml, $subjectKey, $defaultSubject] = $defaults[$type];
        $template = $data['template'] ?: $defaultHtml;

        return response()->json([
            'html' => $mail->render($template, $booking),
            'subject' => $mail->subject($booking, $subjectKey, $defaultSubject),
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin() ?? false, 403, 'Chỉ quản trị viên mới truy cập được cài đặt.');
    }
}
