<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Verifies Google reCAPTCHA v3 tokens against the siteverify endpoint.
 * Configuration (enable + keys + score) lives in settings (managed in the CMS).
 * When disabled or unconfigured, verification is a no-op (returns true).
 */
class RecaptchaService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /** Whether spam protection is switched on and has a secret key. */
    public function enabled(): bool
    {
        $r = $this->settings->group('recaptcha');

        return (bool) ($r['enabled'] ?? false) && ! empty($r['secret_key']);
    }

    /**
     * Returns true when the request should be allowed through.
     */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return true; // not enforced
        }
        if (empty($token)) {
            return false;
        }

        $r = $this->settings->group('recaptcha');

        try {
            $result = Http::asForm()
                ->timeout(8)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $r['secret_key'],
                    'response' => $token,
                    'remoteip' => $ip,
                ])
                ->json();
        } catch (\Throwable) {
            return false;
        }

        if (! ($result['success'] ?? false)) {
            return false;
        }

        // v3 returns a score; v2 does not (no score => pass on success).
        if (isset($result['score'])) {
            $min = (float) ($r['min_score'] ?? 0.5);

            return (float) $result['score'] >= $min;
        }

        return true;
    }
}
