<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Tour;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

/**
 * Generates a real XML sitemap for search engines (static pages + tours + posts).
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [];

        // Static pages (path, changefreq, priority).
        foreach ([
            ['/', 'daily', '1.0'],
            ['/tours', 'weekly', '0.9'],
            ['/gallery', 'weekly', '0.6'],
            ['/blog', 'weekly', '0.7'],
            ['/about', 'monthly', '0.5'],
            ['/booking', 'monthly', '0.8'],
        ] as [$path, $freq, $priority]) {
            $urls[] = [
                'loc' => url($path),
                'changefreq' => $freq,
                'priority' => $priority,
            ];
        }

        // Tours.
        if (Schema::hasTable('tours')) {
            foreach (Tour::query()->get(['slug', 'updated_at']) as $tour) {
                $urls[] = [
                    'loc' => url('/tours/'.$tour->slug),
                    'lastmod' => $tour->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        }

        // Published blog posts.
        if (Schema::hasTable('posts')) {
            foreach (Post::query()->published()->get(['slug', 'updated_at']) as $post) {
                $urls[] = [
                    'loc' => url('/blog/'.$post->slug),
                    'lastmod' => $post->updated_at?->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.6',
                ];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url>'."\n";
            $xml .= '    <loc>'.htmlspecialchars($u['loc']).'</loc>'."\n";
            if (! empty($u['lastmod'])) {
                $xml .= '    <lastmod>'.$u['lastmod'].'</lastmod>'."\n";
            }
            $xml .= '    <changefreq>'.$u['changefreq'].'</changefreq>'."\n";
            $xml .= '    <priority>'.$u['priority'].'</priority>'."\n";
            $xml .= '  </url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
