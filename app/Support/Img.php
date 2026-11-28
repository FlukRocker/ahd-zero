<?php

namespace App\Support;

/**
 * Image URL helpers. Images are served straight from their origin — the Bunny
 * optimizer pull zone (img-cdn-proxy.shirokami.me) is no longer used. A URL
 * that already points at that proxy is mapped back to its origin.
 */
class Img
{
    private const LEGACY_PROXY_HOST = 'img-cdn-proxy.shirokami.me';

    private const ORIGIN_HOST = 'img-cdn.shirokami.me';

    /** @var list<int> */
    public const POSTER_WIDTHS = [240, 360, 480, 600];

    /** @var list<int> */
    public const LANDSCAPE_WIDTHS = [340, 520, 760, 1020];

    /** @var list<int> */
    public const HERO_WIDTHS = [800, 1200, 1600, 2000];

    public const POSTER_SIZES = '(max-width: 600px) 45vw, (max-width: 1200px) 25vw, 200px';

    public const LANDSCAPE_SIZES = '(max-width: 800px) 90vw, (max-width: 1400px) 45vw, 340px';

    public const HERO_SIZES = '100vw';

    /**
     * Nothing is proxied any more, so callers resolve Chevereto variants
     * (.md/.th) themselves to keep direct downloads small.
     */
    public static function isProxied(?string $url): bool
    {
        return false;
    }

    /**
     * Direct image URL. $opts is accepted for call-site compatibility and
     * ignored: there is no resizer in front of the origin.
     *
     * @param  array<string,mixed>  $opts
     */
    public static function url(?string $url, array $opts = []): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        $parsed = parse_url($url);
        if ($parsed === false || ($parsed['host'] ?? null) !== self::LEGACY_PROXY_HOST) {
            return $url;
        }

        // Old proxy URL: same path on the origin, optimizer params dropped.
        return 'https://'.self::ORIGIN_HOST.($parsed['path'] ?? '');
    }

    /**
     * No srcset without a resizer — every width would be the same file.
     *
     * @param  list<int>  $widths
     * @param  array<string,mixed>  $opts
     */
    public static function srcset(?string $url, array $widths, array $opts = []): ?string
    {
        return null;
    }
}
