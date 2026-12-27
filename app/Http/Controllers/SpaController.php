<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Serves the Vue SPA shell with server-rendered SEO meta in the initial HTML,
 * so non-JS crawlers (Facebook / Zalo / Twitter / etc.) get proper title,
 * description, Open Graph, canonical and JSON-LD — not just the JS-injected tags.
 */
class SpaController extends Controller
{
    public function __invoke(Request $request, SettingsService $settings): View
    {
        $seo = $settings->group('seo');
        $general = $settings->group('general');

        $siteName = $general['site_name'] ?: 'The Retro Paths';
        $tagline = $general['tagline'] ?: 'Saigon Vintage Tours';

        $title = $seo['title'] ?: trim("{$siteName} — {$tagline}");
        $description = $seo['description'] ?: ($tagline.'. '.($general['address'] ?? ''));
        $description = trim($description) ?: 'Explore Saigon the retro way — timeless rides, unforgettable memories.';
        $keywords = $seo['keywords'] ?? '';

        $imagePath = $seo['image'] ?: '/images/home/sl1.webp';
        $image = Str::startsWith($imagePath, ['http://', 'https://']) ? $imagePath : url($imagePath);

        $canonical = url($request->path() === '/' ? '/' : $request->path());

        $social = $general['social'] ?? [];
        $sameAs = array_values(array_filter([
            $social['facebook'] ?? null,
            $social['instagram'] ?? null,
            $social['tripadvisor'] ?? null,
            $social['whatsapp'] ?? null,
        ]));

        $jsonLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            'name' => $siteName,
            'description' => $description,
            'url' => url('/'),
            'logo' => url('/images/home/logo.webp'),
            'image' => $image,
            'telephone' => $general['contact_phone'] ?? null,
            'email' => $general['contact_email'] ?? null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $general['address'] ?? null,
                'addressLocality' => 'Ho Chi Minh City',
                'addressCountry' => 'VN',
            ]),
            'sameAs' => $sameAs ?: null,
        ]);

        return view('app', [
            'seoTitle' => $title,
            'seoDescription' => $description,
            'seoKeywords' => $keywords,
            'seoImage' => $image,
            'seoCanonical' => $canonical,
            'seoSiteName' => $siteName,
            'seoJsonLd' => json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'gaId' => trim((string) ($general['ga_id'] ?? '')),
        ]);
    }
}
