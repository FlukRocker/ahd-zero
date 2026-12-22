<?php

namespace App\Support;

use function array_filter;
use function array_map;
use function array_values;
use function explode;
use function is_string;
use function parse_url;
use function rtrim;
use function strtolower;
use function trim;

/**
 * APP_URL may list several domains served by this one app, comma-separated.
 * The first is the primary: used by the console, mail and unknown hosts.
 */
class AppUrls
{
    /**
     * Called from config files, so it must not touch the container.
     *
     * @return non-empty-list<string>
     */
    public static function parse(?string $value): array
    {
        $urls = array_values(array_filter(array_map(
            static fn (string $url): string => rtrim(trim($url), '/'),
            explode(',', (string) $value),
        ), static fn (string $url): bool => $url !== ''));

        return $urls === [] ? ['http://localhost'] : $urls;
    }

    /**
     * The configured URL for a request host, or the primary when the host is
     * not one of ours: a forged Host header must never become our URL.
     *
     * @param  non-empty-list<string>  $urls
     */
    public static function forHost(array $urls, string $host): string
    {
        foreach ($urls as $url) {
            if (self::host($url) === strtolower($host)) {
                return $url;
            }
        }

        return $urls[0];
    }

    public static function host(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : '';
    }
}
