import { bunnyImg, bunnySrcset, chevSrcset } from '@/lib/img';
import { describe, expect, it } from 'vitest';

describe('bunnyImg (direct links)', () => {
    it('returns null for missing input', () => {
        expect(bunnyImg(null)).toBeNull();
        expect(bunnyImg(undefined)).toBeNull();
        expect(bunnyImg('')).toBeNull();
    });

    it('passes origin URLs through unchanged', () => {
        const u = 'https://img-cdn.shirokami.me/2024/abc.md.jpg';
        expect(bunnyImg(u, { width: 480, format: 'webp' })).toBe(u);
    });

    it('passes external origins through unchanged', () => {
        const u = 'https://cdn.myanimelist.net/images/anime/1/abc.jpg';
        expect(bunnyImg(u, { width: 360 })).toBe(u);
    });

    it('maps legacy proxy URLs back to the origin', () => {
        expect(
            bunnyImg(
                'https://img-cdn-proxy.shirokami.me/2024/abc.png?width=360&quality=80',
            ),
        ).toBe('https://img-cdn.shirokami.me/2024/abc.png');
    });
});

describe('srcset helpers', () => {
    it('return null', () => {
        expect(
            bunnySrcset('https://img-cdn.shirokami.me/x.jpg', [240, 480]),
        ).toBeNull();
        expect(chevSrcset('https://img-cdn.shirokami.me/x.jpg')).toBeNull();
    });
});
