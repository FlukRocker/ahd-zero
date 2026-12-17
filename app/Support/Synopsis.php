<?php

namespace App\Support;

/**
 * Picks and flattens the admin-entered synopsis HTML (`cat_desc` on a series,
 * `list_desc` on an episode). The episode page, its VideoObject and the
 * episode sitemap all go through here, so they agree on which text an
 * episode gets.
 */
final class Synopsis
{
    /**
     * The first candidate with visible text, as stored HTML. A blank one such
     * as "<p>&nbsp;</p>" is skipped, so an episode with no real synopsis of
     * its own falls back to its series'.
     */
    public static function pick(?string ...$candidates): ?string
    {
        foreach ($candidates as $html) {
            if (self::text($html) !== '') {
                return $html;
            }
        }

        return null;
    }

    /**
     * Plain text: tags stripped and entities decoded (the imported synopses
     * carry "&nbsp;" and friends), with the edges trimmed. trim() alone keeps
     * U+00A0 and zero-width spaces, which would make a blank synopsis count
     * as text.
     */
    public static function text(?string $html): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/^[\s\x{00A0}\x{200B}]+|[\s\x{00A0}\x{200B}]+$/u', '', $text) ?? '';
    }

    /**
     * At most $max characters, cut between whole Thai characters: \X keeps a
     * consonant with its vowel and tone marks, where mb_substr() could strand
     * a tone mark at the end. A cut text ends in "…" (counted in $max).
     */
    public static function excerpt(string $text, int $max): string
    {
        // Code points never undercount characters, so this skips the regex
        // for most text; Thai with vowel/tone marks needs the real count.
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $characters = preg_match_all('/\X/u', $text);
        if ($characters !== false && $characters <= $max) {
            return $text;
        }

        if (preg_match('/^\X{0,'.($max - 1).'}/u', $text, $m) !== 1) {
            return mb_substr($text, 0, $max - 1).'…';
        }

        return rtrim($m[0]).'…';
    }
}
