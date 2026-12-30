@extends('layouts.app')

@section('title', $anime['cat_title'])
@section('title_prefix', 'ดูอนิเมะ ')
@section('title_suffix', ' - '.config('app.name', 'Anime HD Zero'))
@php
    // Lead with the title so a sub and a dub record don't ship the same
    // description — they share one synopsis, and the variant is the only thing
    // that differs. html_entity_decode because the imported synopses contain
    // entities: without it "&nbsp;" was escaped again and reached the SERP as
    // the literal text "&nbsp;".
    $animeSynopsis = trim(html_entity_decode(strip_tags((string) ($anime['cat_desc'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $animeSynopsis = trim(preg_replace('/\s+/u', ' ', $animeSynopsis));
    $animeDescription = 'ดู '.$anime['cat_title'].' ออนไลน์ฟรี HD'.($animeSynopsis !== '' ? ' — '.$animeSynopsis : '');
@endphp
@section('description', \Illuminate\Support\Str::limit($animeDescription, 200, ''))
@section('og_type', 'video.tv_show')
@if (\App\Support\NoIndexList::hasAnime($anime['cat_id']))
    @section('robots', 'noindex,follow')
@endif
@if (! empty($anime['cat_image']))
    @section('og_image', $anime['cat_image'])
@endif

@php
    use App\Support\CardPresenter;
    use App\Support\Img;
    use App\Support\Schema;

    // buildAnimeDetail returns Collections for these relation fields; normalize
    // to plain arrays so empty()/array_slice()/count() behave (an empty
    // Collection object is truthy under empty(), which would render blank
    // sections). Each item inside is already an associative array.
    foreach (['genres', 'episode_list', 'series_anime'] as $relKey) {
        $anime[$relKey] = collect($anime[$relKey] ?? [])->values()->all();
    }

    $firstEp = $anime['episode_list'][0] ?? null;
    $heroImg = $anime['banner_md'] ?: ($anime['banner_original'] ?? null) ?: ($anime['cat_image'] ?? null);
    $heroSrc = $heroImg ? (Img::url($heroImg, ['width' => 1600, 'format' => 'webp']) ?? $heroImg) : null;
    $poster = $anime['cover_md'] ?: ($anime['cat_image'] ?? null);
    $seriesCards = CardPresenter::collection($anime['series_anime'] ?? []);

    $tvSeries = Schema::tvSeries([
        'name' => $anime['cat_title'],
        'description' => $anime['cat_desc'] ? strip_tags($anime['cat_desc']) : null,
        'image' => $anime['cat_image'] ?? null,
        'url' => '/anime/' . $anime['cat_id'],
        'numberOfEpisodes' => $anime['episodes'] ?? null,
        'genre' => collect($anime['genres'] ?? [])->pluck('name')->all(),
    ]);
@endphp

@if ($heroSrc)
    @push('head')
        <link rel="preload" as="image" href="{{ $heroSrc }}" fetchpriority="high">
    @endpush
@endif

@section('content')
    <x-json-ld :data="$tvSeries" />
    <x-json-ld :data="\App\Support\Schema::breadcrumb([
        ['name' => 'หน้าแรก', 'url' => '/'],
        ['name' => $anime['cat_title'], 'url' => '/anime/' . $anime['cat_id']],
    ])" />

    <section class="relative overflow-hidden">
        @if ($heroSrc)
            <div class="absolute inset-0">
                {{-- Full-opacity image so it stays LCP-eligible (Lighthouse skips
                     opacity<1 images); the faded look comes from the scrim below.
                     This makes the fast (Bunny-optimized, preloaded) hero the LCP
                     instead of a heavier ad banner. --}}
                <img src="{{ $heroSrc }}" class="h-full w-full object-cover" alt="{{ $anime['cat_title'] }}" fetchpriority="high" decoding="async">
                <div class="absolute inset-0" style="background: hsl(var(--bg) / 0.45)"></div>
                <div class="grad-hero"></div>
            </div>
        @endif
        <div class="relative mx-auto grid max-w-[1440px] grid-cols-12 gap-8 px-6 pt-28 pb-16 lg:px-10">
            <div class="col-span-12 md:col-span-4 lg:col-span-3">
                <div class="poster-card" style="box-shadow: 0 40px 80px -30px rgba(0,0,0,0.5)">
                    @if ($poster)
                        <img src="{{ Img::url($poster, ['width' => 480, 'format' => 'webp']) ?? $poster }}" alt="{{ $anime['cat_title'] }}" width="300" height="450" decoding="async">
                    @endif
                </div>
            </div>
            <div class="col-span-12 md:col-span-8 lg:col-span-9">
                @if (! empty($anime['anime_type']))
                    <div class="mb-3 font-mono text-[11px] tracking-[0.25em] uppercase" style="color: hsl(var(--fg-muted))">{{ $anime['anime_type'] }}</div>
                @endif
                <h1 class="font-display mb-4 leading-[0.95] italic" style="font-size: clamp(42px, 6vw, 72px); text-wrap: balance;">{{ $anime['cat_title'] }}</h1>
                <div class="mb-6 flex flex-wrap items-center gap-3">
                    @if (! empty($anime['anime_status']))<span class="chip chip-accent font-mono">{{ $anime['anime_status'] }}</span>@endif
                    @if (! empty($anime['episodes']))<span class="chip font-mono">{{ $anime['episodes'] }} EP</span>@endif
                </div>

                @if (! empty($anime['cat_desc']))
                    {{-- cat_desc is trusted HTML from the admin/import pipeline. --}}
                    <div class="anime-desc mb-6 max-w-3xl text-[15px]" style="color: hsl(var(--fg-muted))">{!! $anime['cat_desc'] !!}</div>
                @endif

                <div class="mb-8 flex flex-wrap items-center gap-3">
                    @if ($firstEp)
                        <a href="#episodes" class="btn btn-primary">▶ รายชื่อตอน</a>
                    @endif
                    <x-bookmark-button :cat-id="$anime['cat_id']" :bookmarked="$bookmarked" />
                </div>

                @if (! empty($anime['genres']))
                    <dl class="text-[13px]" style="color: hsl(var(--fg-muted))">
                        <div><dt class="font-mono text-[10px] tracking-widest uppercase opacity-70">หมวดหมู่</dt><dd class="mt-1 flex flex-wrap gap-2">@foreach ($anime['genres'] as $g)<span class="chip font-mono">{{ $g['name'] }}</span>@endforeach</dd></div>
                    </dl>
                @endif
            </div>
        </div>
    </section>

    {{-- Ads below the hero so the preloaded hero image is the LCP; the ad
         creatives (many, heavy, third-party) then load lazily below the fold
         and can't dominate LCP. --}}
    {{-- Everything below the hero shares the sidebar column; the hero above
         keeps the full width so its preloaded LCP image is unaffected. --}}
    <x-content-with-sidebar>
    @if (! empty($adsBanners))
        <section class="mt-8">
            <x-ads-banner :banners="$adsBanners" />
        </section>
    @endif

    @if (! empty($anime['episode_list']))
        <section id="episodes" class="mt-10 scroll-mt-24">
            <x-section-header eyebrow="สตรีม" :title="'ตอนทั้งหมด (' . count($anime['episode_list']) . ')'" />
            <div class="grid gap-2" style="grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));">
                @foreach ($anime['episode_list'] as $ep)
                    <a href="/anime/{{ $anime['cat_id'] }}/episode/{{ $ep['list_id'] }}" class="ep-row flex items-center gap-3 rounded-lg p-3" style="background: hsl(var(--bg-elev)); border: 1px solid hsl(var(--border-ahd));">
                        <span aria-hidden="true">▶</span>
                        <span class="text-[13px]">{{ $ep['list_title'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if (! empty($seriesCards))
        <section class="mt-20">
            <x-section-header eyebrow="ซีรีส์" title="ภาคอื่นในซีรีส์" />
            <x-rail :items="$seriesCards" />
        </section>
    @endif

    <div id="comments" class="mt-20 mb-20">
        <x-comment-section type="anime" :id="$anime['cat_id']" />
    </div>
    </x-content-with-sidebar>

    <x-ads-floating :payload="$floatingAds ?? null" />
@endsection
