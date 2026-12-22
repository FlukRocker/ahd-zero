<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use App\Models\FeaturedAnime;
use App\Services\AnalyticsService;
use Illuminate\Support\Facades\Cache;

class IndexController extends Controller
{
    public function renderIndex(AnalyticsService $analytics)
    {
        /** @var int $page */
        $page = request()->input('page', 1);
        $cacheKey = "index:page:{$page}";

        // 60s TTL — admin updates from kurokami land within a minute. Was
        // 300s; users were seeing stale episode counts on the listing.
        $anime = Cache::remember($cacheKey, 60, function () {
            $result = Anime::query()->select('cat_id', 'cat_title', 'cat_image', 'cat_type', 'cat_update', 'anime_status', 'episodes', 'anime_type', 'cat_banner')
                ->withCount('episodeList')
                ->orderByDesc('cat_update')
                ->paginate(24);

            $result->getCollection()->transform(function (Anime $item): Anime {
                $item->setAttribute('banner_md', $item->banner_md);
                $item->setAttribute('cover_md', $item->cover_md);

                return $item;
            });

            return $result;
        });
        // The cached paginator remembers the host that filled the cache.
        $anime->withPath(request()->url());

        $recommended = Cache::remember('featured:recommended', 60, fn () => $this->getFeatured('recommended'));

        // 600s, not the 60s used above: trending is a rolling aggregate that
        // barely moves, and a refresh may republish this site's network
        // snapshot. Central setting changes land within this TTL.
        $trending = Cache::remember('trending:cards', 600, fn (): array => $analytics->getNetworkTrendingCards(12));

        return view('index', [
            'anime' => $anime,
            'recommended' => $recommended,
            'trending' => $trending,
        ]);
    }

    /**
     * @return list<array{cat_id: int, cat_title: string, cat_image: string|null, cat_type: int, anime_status: string|null, episodes: int|null, anime_type: string|null, banner_md: string|null, cover_md: string|null}>
     */
    private function getFeatured(string $type): array
    {
        return FeaturedAnime::query()
            ->where('type', $type)
            ->active()
            ->orderBy('sort_order')
            ->with('anime:cat_id,cat_title,cat_image,cat_type,anime_status,episodes,anime_type,cat_banner')
            ->get()
            ->filter(fn (FeaturedAnime $f): bool => $f->anime !== null)
            ->map(fn (FeaturedAnime $f): array => [
                'cat_id' => $f->anime->cat_id,
                'cat_title' => $f->anime->cat_title,
                'cat_image' => $f->anime->cat_image,
                'cat_type' => $f->anime->cat_type,
                'anime_status' => $f->anime->anime_status,
                'episodes' => $f->anime->episodes,
                'anime_type' => $f->anime->anime_type,
                'banner_md' => $f->anime->banner_md,
                'cover_md' => $f->anime->cover_md,
            ])
            ->values()
            ->all();
    }
}
