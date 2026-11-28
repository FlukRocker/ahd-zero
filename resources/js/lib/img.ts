/**
 * Image URL helpers. Images are served straight from their origin
 * (img-cdn.shirokami.me) — the Bunny optimizer pull zone is no longer used.
 * Function names are kept so existing callers keep working; a URL that still
 * points at the old proxy is mapped back to its origin.
 */

const LEGACY_PROXY_HOST = 'img-cdn-proxy.shirokami.me';
const ORIGIN_HOST = 'img-cdn.shirokami.me';

interface BunnyOptions {
    width?: number;
    height?: number;
    quality?: number;
    format?: 'auto' | 'webp' | 'avif' | 'jpeg' | 'png';
    aspect?: string;
    crop?: string;
    sharpen?: number;
}

/** Direct image URL. Options are accepted and ignored (no resizer). */
export function bunnyImg(
    url: string | null | undefined,
    _opts: BunnyOptions = {},
): string | null {
    void _opts;
    if (!url) return null;
    try {
        const parsed = new URL(url);
        if (parsed.hostname === LEGACY_PROXY_HOST) {
            return `https://${ORIGIN_HOST}${parsed.pathname}`;
        }
    } catch {
        // not an absolute URL — pass through
    }
    return url;
}

/** No srcset without a resizer — every width would be the same file. */
export function bunnySrcset(
    _url: string | null | undefined,
    _widths: number[],
    _opts: Omit<BunnyOptions, 'width'> = {},
): string | null {
    void _opts;
    return null;
}

export function bunnyDefault(
    url: string | null | undefined,
    width: number,
    opts: Omit<BunnyOptions, 'width'> = {},
): string | null {
    return bunnyImg(url, { ...opts, width });
}

export interface ImgOptions {
    loading?: 'lazy' | 'eager';
    decoding?: 'async' | 'auto' | 'sync';
    sizes?: string;
    width?: number | string;
    height?: number | string;
}

// Width sets calibrated to the card aspect ratios + DPR up to 3x.
export const POSTER_WIDTHS = [240, 360, 480, 600];
export const LANDSCAPE_WIDTHS = [340, 520, 760, 1020];
export const HERO_WIDTHS = [800, 1200, 1600, 2000];

export const POSTER_SIZES =
    '(max-width: 600px) 45vw, (max-width: 1200px) 25vw, 200px';
export const LANDSCAPE_SIZES =
    '(max-width: 800px) 90vw, (max-width: 1400px) 45vw, 340px';
export const HERO_SIZES = '100vw';

// Backward-compat alias — older callers used chevSrcset(url) with the
// hard-coded th/md/original triple.
export function chevSrcset(url: string | null | undefined): string | null {
    return bunnySrcset(url, POSTER_WIDTHS);
}
