<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        $g = $this->settings->group('general');

        return response()->json([
            'site_name' => $g['site_name'] ?? null,
            'tagline' => $g['tagline'] ?? null,
            'contact_email' => $g['contact_email'] ?? null,
            'contact_phone' => $g['contact_phone'] ?? null,
            'address' => $g['address'] ?? null,
            'social' => $g['social'] ?? [],
        ]);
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
            'booking.currency' => ['sometimes', 'string', 'max:8'],
        ]);

        foreach (['general', 'mail', 'booking'] as $group) {
            if (isset($data[$group])) {
                $this->settings->save($group, $data[$group]);
            }
        }

        return response()->json($this->settings->all());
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

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin() ?? false, 403, 'Chỉ quản trị viên mới truy cập được cài đặt.');
    }
}
