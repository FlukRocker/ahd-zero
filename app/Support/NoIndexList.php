<?php

namespace App\Support;

use function array_map;
use function array_values;
use function config;
use function in_array;

/**
 * Series and episodes that config/noindex.php keeps out of search engines.
 * The pages and the sitemaps both read it, so a listed page is never submitted.
 */
class NoIndexList
{
    public static function hasAnime(int|string|null $catId): bool
    {
        return in_array((int) $catId, self::ids('anime'), true);
    }

    public static function hasEpisode(int|string|null $listId): bool
    {
        return in_array((int) $listId, self::episodes(), true);
    }

    /** @return list<int> */
    public static function episodes(): array
    {
        return self::ids('episodes');
    }

    /** @return list<int> */
    private static function ids(string $key): array
    {
        return array_values(array_map(intval(...), (array) config("noindex.{$key}", [])));
    }
}
