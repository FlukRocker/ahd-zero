<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use App\Models\Bookmark;
use App\Models\Episode;
use App\Models\Member;
use App\Models\Tag;
use App\Support\AdsBanner;
use App\Support\AdsFloating;
use App\Support\AdsPlayer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Throwable;

use function abort_unless;
use function app;
use function collect;
use function redirect;

class AnimeController extends Controller
{
    public function show(int $id): \Illuminate\View\View
    {
        // 60s TTL — keeps episode count fresh against upstream kurokami
        // updates. Was 600s (10 min) and users hit stale episode lists.
        // Anime detail runs several relation queries, so don't drop below
        // 60s without checking DB CPU.
        /** @var array<string, mixed> $animeData */
        $animeData = Cache::remember("anime:detail:v3:{$id}", 60, fn () => $this->buildAnimeDetail($id));

        // Deliberately outside the cache above: that key caches anime data and
        // is shared by every visitor. Member state must never enter it.
        /** @var Member|null $member */
        $member = Auth::guard('member')->user();
        $bookmarked = $member !== null && Bookmark::query()
            ->where('member_id', $member->id)
            ->where('cat_id', $id)
            ->exists();

        return view('anime', [
            'anime' => $animeData,
            'adsBanners' => AdsBanner::all(),
            'floatingAds' => AdsFloating::all(),
            'bookmarked' => $bookmarked,
        ]);
    }

    /**
     * Safely load a relation. Returns empty collection if the underlying
     * pivot/relation table is missing or any other DB error occurs — better
     * than nuking the whole detail page over a missing aux table.
     */
    private function safe(callable $fn): Collection
    {
        try {
            $result = $fn();

            if ($result instanceof Collection) {
                return $result;
            }

            return collect();
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAnimeDetail(int $id): array
    {
        $anime = Anime::query()->findOrFail($id);

        // Eager load episodes (cheap, same DB) — fail-soft if list table absent
        $episodeList = $this->safe(fn () => $anime->episodeList()->get());

        $genres = $this->safe(fn () => $anime->genres()->get())->map(fn (Tag $g): array => [
            'id' => $g->id,
            'name' => $g->name,
            'name_th' => $g->name_th,
            'slug' => $g->slug,
        ])->values();

        $seriesAnime = $this->safe(function () use ($anime): Collection {
            $series = $anime->series;
            if ($series === null) {
                return collect();
            }

            return $series->anime->map(fn (Anime $a): array => [
                'cat_id' => $a->cat_id,
                'cat_title' => $a->cat_title,
                'cat_image' => $a->cat_image,
                'cat_type' => $a->cat_type,
                'series_order' => $a->series_order,
            ])->values();
        });

        return [
            'cat_id' => $anime->cat_id,
            'cat_title' => $anime->cat_title,
            'cat_desc' => $anime->cat_desc,
            'cat_image' => $anime->cat_image,
            'cat_type' => $anime->cat_type,
            'cat_update' => $anime->cat_update,
            'banner_original' => $anime->banner_original,
            'banner_md' => $anime->banner_md,
            'cover_md' => $anime->cover_md,
            'cover_th' => $anime->cover_th,
            'anime_type' => $anime->anime_type,
            'episodes' => $anime->episodes,
            'anime_status' => $anime->anime_status,
            'cat_update_iso' => $anime->cat_update?->toIso8601String(),
            'review_url' => $anime->review_url,
            'anime_slug' => $anime->anime_slug,
            'genres' => $genres,
            'episode_list' => $episodeList->map(fn (Episode $ep): array => [
                'list_id' => $ep->list_id,
                'list_title' => $ep->list_title,
                'uuid' => $ep->uuid,
            ])->values(),
            'series_anime' => $seriesAnime,
        ];
    }

    public function episode(int $id, int $listId): \Illuminate\View\View
    {
        $anime = Anime::query()->findOrFail($id);
        $currentEpisodeRow = Episode::query()
            ->where('list_id', $listId)
            ->where('catagory_id', $id)
            ->first();
        abort_unless($currentEpisodeRow !== null, 404);

        // Drive ID / video UUID → app.akuma-stream.com/watch/{uuid}.
        // Prefer the URL `player:backfill` already resolved: that turns the
        // common case into a local read instead of an akuma-stream round trip.
        // A row with a null watch_url means the API has answered "nothing ready"
        // recently, so fall through and let PlayerService re-check.
        // rebase() pins the row's path to the configured akuma-stream host and
        // discards anything that is not a URL, so an old hostname or pre-guard
        // junk in the column cannot reach the iframe.
        $playerUrl = \App\Models\EpisodePlayerUrl::rebase(
            \App\Models\EpisodePlayerUrl::query()
                ->whereKey($currentEpisodeRow->list_id)
                ->value('watch_url')
        );

        if ($playerUrl === null) {
            $playerService = app(\App\Services\PlayerService::class);
            $playerUrl = $playerService->getPlayerUrl($currentEpisodeRow->list_url ?? null)
                ?? $playerService->getPlayerUrl($currentEpisodeRow->file_src ?? null);
        }

        $latestAnime = Anime::query()
            ->where('cat_id', '!=', $anime->cat_id)
            ->select('cat_id', 'cat_title', 'cat_image', 'cat_type')
            ->orderByDesc('cat_update')
            ->limit(6)
            ->get()
            ->toArray();

        $episodes = $this->safe(fn () => $anime->episodeList()->get())
            ->map(fn (Episode $ep): array => [
                'list_id' => $ep->list_id,
                'list_title' => $ep->list_title,
                'uuid' => $ep->uuid,
            ])->values();

        return view('episode', [
            'anime' => [
                'cat_id' => $anime->cat_id,
                'cat_title' => $anime->cat_title,
                'cat_image' => $anime->cat_image,
                'cat_type' => $anime->cat_type,
                'cat_desc' => $anime->cat_desc,
                'anime_type' => $anime->anime_type,
                'anime_status' => $anime->anime_status,
                'banner_md' => $anime->banner_md,
                'cover_md' => $anime->cover_md,
            ],
            'currentEpisode' => [
                'list_id' => $currentEpisodeRow->list_id,
                'list_title' => $currentEpisodeRow->list_title,
                'uuid' => $currentEpisodeRow->uuid,
                'list_desc' => $currentEpisodeRow->list_desc,
                'player_url' => $playerUrl,
                'upload_date_iso' => $currentEpisodeRow->adddate?->toIso8601String(),
            ],
            'episodes' => $episodes,
            'latestAnime' => $latestAnime,
            'adsBanners' => AdsBanner::all(),
            'floatingAds' => AdsFloating::all(),
            'playerAds' => AdsPlayer::all(),
        ]);
    }

    /**
     * Legacy v1 redirect: /watch/{list_id} → /anime/{cat_id}/episode/{list_id}
     *
     * Tolerates v1 shortlink garbage like /watch/12345&mirror=true — pulls
     * the numeric prefix out of whatever segment was passed.
     */
    public function legacyWatch(string $listId): \Illuminate\Http\RedirectResponse
    {
        if (! preg_match('/^(\d+)/', $listId, $m)) {
            abort(404);
        }
        $id = (int) $m[1];

        $episode = Episode::where('list_id', $id)->firstOrFail();

        return redirect("/anime/{$episode->catagory_id}/episode/{$episode->list_id}", 301);
    }
}
