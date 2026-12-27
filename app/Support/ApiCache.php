<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Central cache keys + helpers for the public read-only API responses.
 * Responses are cached "forever" (data rarely changes) and invalidated on any
 * CMS write, or flushed manually by an admin from Settings.
 */
class ApiCache
{
    public const MOMENTS = 'moments:public';

    public const SLIDES = 'slides:public';

    public const SETTINGS = 'settings:public';

    public const TOURS_VERSION = 'tours:version';

    /** Current version stamp used in every tours cache key. */
    public static function toursVersion(): int
    {
        return (int) Cache::get(self::TOURS_VERSION, 1);
    }

    /** Invalidate every cached tours response (list + detail, all query variants). */
    public static function bumpTours(): void
    {
        Cache::forever(self::TOURS_VERSION, self::toursVersion() + 1);
    }

    /** Flush all public API caches (used by the manual "clear cache" action). */
    public static function flushPublic(): void
    {
        Cache::forget(self::MOMENTS);
        Cache::forget(self::SLIDES);
        Cache::forget(self::SETTINGS);
        self::bumpTours();
    }
}
