@extends('layouts.app')

@php
    use App\Support\CardPresenter;
    use App\Support\Schema;
    use App\Support\Synopsis;

    $pageTitle = $anime['cat_title'] . ' — ' . $currentEpisode['list_title'];

    // The episode's own synopsis when it has one, else the series'. The
    // sitemap's <video:description> picks the same way, so both agree.
    $synopsis = Synopsis::pick($currentEpisode['list_desc'] ?? null, $anime['cat_desc'] ?? null);

    $eps = collect($episodes)->values()->all();
    $curIdx = collect($eps)->search(fn ($e) => $e['list_id'] == $currentEpisode['list_id']);
    $prev = ($curIdx !== false && $curIdx > 0) ? $eps[$curIdx - 1] : null;
    $next = ($curIdx !== false && $curIdx < count($eps) - 1) ? $eps[$curIdx + 1] : null;

    $relatedCards = CardPresenter::collection($relatedAnime ?? []);

    // Server-compute both player URLs (no client base64 needed). Force https so
    // a misconfigured http env can't trigger a mixed-content block.
    $playerUrl = $currentEpisode['player_url'] ?? null;
    $adsEmbed = preg_replace('#^http://#i', 'https://', $playerConfig['adsEmbedUrl'] ?? 'https://animehdzero.net/player/embed.php');
    $srcAds = $playerUrl ? $adsEmbed . '?link=' . urlencode(base64_encode($playerUrl)) : null;
    // Loaded only after the cover's play button, so the wrapper starts the
    // pre-roll itself instead of waiting for a second press on JW's cover.
    $srcAdsStart = $srcAds ? $srcAds . '&autostart=1' : null;
    $srcDirect = $playerUrl ? preg_replace('#^http://#i', 'https://', $playerUrl) : null;

    // PlayerService returns null when it can't resolve a watch URL, and the page
    // then renders a "can't play" placeholder. Such a page has no video, so it
    // must not claim one: a VideoObject without embedUrl/contentUrl is invalid
    // and Search Console reports it as an unprocessable video.
    $videoObject = $srcDirect
        ? Schema::videoObject([
            'name' => $pageTitle,
            // Plain text: the imported synopses carry entities, which would
            // otherwise reach the JSON-LD as literal "&nbsp;".
            'description' => $synopsis !== null ? Synopsis::text($synopsis) : null,
            'thumbnailUrl' => $anime['cat_image'] ?? null,
            'uploadDate' => $currentEpisode['upload_date_iso'] ?? null,
            // Use the https-normalised URL so embedUrl matches the iframe src exactly.
            'embedUrl' => $srcDirect,
            'partOfSeries' => ['name' => $anime['cat_title'], 'url' => '/anime/' . $anime['cat_id']],
        ])
        : null;
@endphp

@section('title', $pageTitle)
@section('description', 'ดู ' . $anime['cat_title'] . ' — ' . $currentEpisode['list_title'] . ' ออนไลน์ฟรี HD ที่ Anime HD Zero')
@section('og_type', 'video.episode')
@if (! empty($anime['cat_image']))
    @section('og_image', $anime['cat_image'])
@endif
@if (! $srcDirect || \App\Support\NoIndexList::hasEpisode($currentEpisode['list_id']))
    {{-- No resolvable player: the page is a placeholder, so keep it out of the
         index (a 200 with nothing to watch reads as a soft 404) while still
         letting crawlers follow through to the series and sibling episodes.
         It flips back to indexable on its own once PlayerService resolves.
         Episodes listed in config/noindex.php stay out for good. --}}
    @section('robots', 'noindex,follow')
@endif

@section('content')

    @if (! empty($adsBanners))
        <section class="mx-auto mt-8 max-w-[1440px] px-6 lg:px-10">
            <x-ads-banner :banners="$adsBanners" />
        </section>
    @endif

    @if ($videoObject)
        <x-json-ld :data="$videoObject" />
    @endif
    <x-json-ld :data="\App\Support\Schema::breadcrumb([
        ['name' => 'หน้าแรก', 'url' => '/'],
        ['name' => $anime['cat_title'], 'url' => '/anime/' . $anime['cat_id']],
        ['name' => $currentEpisode['list_title'], 'url' => '/anime/' . $anime['cat_id'] . '/episode/' . $currentEpisode['list_id']],
    ])" />

    <section class="mx-auto max-w-[1440px] px-6 pt-10 pb-16 lg:px-10">
        <div class="mb-6">
            <a href="/anime/{{ $anime['cat_id'] }}" class="u-grow inline-flex items-center gap-2 font-mono text-[13px] tracking-widest uppercase" style="color: hsl(var(--fg-muted))">‹ {{ $anime['cat_title'] }}</a>
            <h1 class="font-display mt-3 leading-tight italic" style="font-size: clamp(32px, 4vw, 52px)">{{ $currentEpisode['list_title'] }}</h1>
        </div>

        <div class="grid grid-cols-12 gap-6" x-data="{ mode: (localStorage.getItem('ahd.playerMode') === 'direct' ? 'direct' : 'ads'), started: false, set(m) { if (m !== this.mode) this.started = false; this.mode = m; try { localStorage.setItem('ahd.playerMode', m); } catch (e) {} } }">
            <div class="col-span-12 lg:col-span-8">
                @if (! empty($playerAds['top']))
                    <x-player-ad-slot :ads="$playerAds['top']" class="mb-3" />
                @endif

                <div class="relative w-full overflow-hidden rounded-2xl" style="aspect-ratio: 16/9; background: #000">
                    @if ($srcAds)
                        <iframe
                            {{-- The page frames the player itself until the viewer presses play:
                                 that is what Google renders (it never clicks), so it must stay in
                                 sync with the VideoObject embedUrl above. Only the cover's button
                                 swaps it to the ads wrapper, which frames the player again after
                                 the pre-roll. Identical for every visitor — no crawler branch. --}}
                            src="{{ $srcDirect }}"
                            :src="mode === 'ads' && started ? @js($srcAdsStart) : @js($srcDirect)"
                            title="{{ $anime['cat_title'] }} — {{ $currentEpisode['list_title'] }}"
                            referrerpolicy="strict-origin-when-cross-origin"
                            class="absolute inset-0 h-full w-full"
                            scrolling="no"
                            frameborder="0"
                            allowfullscreen
                            allow="accelerometer *; autoplay *; clipboard-write *; encrypted-media *; fullscreen *; gyroscope *; picture-in-picture *"
                        ></iframe>
                        {{-- Main-player cover. x-cloak: with no JS there is no switch to make,
                             so the plain player underneath stays usable. --}}
                        <button
                            type="button"
                            data-player-cover
                            x-cloak
                            x-show="mode === 'ads' && !started"
                            @click="started = true"
                            class="absolute inset-0 z-10 flex h-full w-full cursor-pointer items-center justify-center"
                            style="background: #000"
                            aria-label="เล่น {{ $anime['cat_title'] }} — {{ $currentEpisode['list_title'] }}"
                        >
                            @if (! empty($anime['cat_image']))
                                <img src="{{ $anime['cat_image'] }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60" decoding="async">
                            @endif
                            <span class="relative flex h-20 w-20 items-center justify-center rounded-full" style="background: hsl(var(--accent)); color: #fff">
                                <svg viewBox="0 0 24 24" class="ml-1 h-9 w-9" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
                            </span>
                        </button>
                    @else
                        <div class="absolute inset-0 flex items-center justify-center text-white/60">ไม่สามารถเล่นได้</div>
                    @endif
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    @if ($prev)
                        <a href="/anime/{{ $anime['cat_id'] }}/episode/{{ $prev['list_id'] }}" class="btn btn-ghost">‹ ก่อนหน้า</a>
                    @endif
                    @if ($next)
                        <a href="/anime/{{ $anime['cat_id'] }}/episode/{{ $next['list_id'] }}" class="btn btn-primary">ถัดไป ›</a>
                    @endif

                    <div class="seg ml-auto">
                        <button type="button" :class="mode === 'ads' ? 'on' : ''" @click="set('ads')">ตัวเล่นหลัก</button>
                        <button type="button" :class="mode === 'direct' ? 'on' : ''" @click="set('direct')">ตัวเล่นสำรอง</button>
                    </div>
                </div>

                @if (! empty($playerAds['bottom']))
                    <x-player-ad-slot :ads="$playerAds['bottom']" class="mt-4" />
                @endif

                @if ($synopsis !== null)
                    <div class="mt-8">
                        <div class="mb-2 font-mono text-[10px] tracking-[0.22em] uppercase" style="color: hsl(var(--fg-faint))">เรื่องย่อ</div>
                        {{-- list_desc / cat_desc are trusted HTML from the admin/import pipeline. --}}
                        <div class="anime-desc max-w-3xl text-[14px]" style="color: hsl(var(--fg-muted))">{!! $synopsis !!}</div>
                    </div>
                @endif
            </div>

            <aside class="col-span-12 lg:col-span-4">
                <div class="rounded-2xl p-4" style="background: hsl(var(--bg-elev)); border: 1px solid hsl(var(--border-ahd)); max-height: 640px; overflow: auto;">
                    <div class="mb-3 font-mono text-[10px] tracking-[0.22em] uppercase" style="color: hsl(var(--fg-faint))">รายการตอน</div>
                    <ul class="space-y-1">
                        @foreach ($eps as $ep)
                            <li>
                                <a href="/anime/{{ $anime['cat_id'] }}/episode/{{ $ep['list_id'] }}" class="ep-row flex min-h-[44px] items-center gap-3 rounded-lg p-2 text-[13px]" style="{{ $ep['list_id'] == $currentEpisode['list_id'] ? 'background: hsl(var(--accent) / 0.15); color: hsl(var(--fg));' : '' }}">
                                    <span aria-hidden="true">▶</span>
                                    <span class="truncate">{{ $ep['list_title'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </section>

    {{-- Everything below the player shares the sidebar column; the 16:9 player
         above keeps the full width so its LCP tuning is unaffected. --}}
    <x-content-with-sidebar>

    @if (! empty($relatedCards))
        <section class="mt-8">
            <x-section-header eyebrow="คุณอาจชอบ" title="อนิเมะที่เกี่ยวข้อง" />
            <x-rail :items="$relatedCards" />
        </section>
    @endif

    <div id="comments" class="mt-12 mb-20">
        <x-comment-section type="episode" :id="$currentEpisode['list_id']" />
    </div>
    </x-content-with-sidebar>

    <x-ads-floating :payload="$floatingAds ?? null" />
@endsection
