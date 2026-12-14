@php
    $defaultTitle = config('app.name', 'Anime HD Zero');
    $defaultDescription = 'ดูอนิเมะออนไลน์ฟรี ทั้งซับไทย พากย์ไทย เดอะมูฟวี่ คุณภาพ HD อัปเดตทุกวัน รับชมได้ทุกอุปกรณ์ผ่าน Anime HD Zero';

    $seoTitle = trim($__env->yieldContent('title', $defaultTitle));
    $seoDescription = trim($__env->yieldContent('description', $defaultDescription));
    // Anime and episode pages yield the cover; everything else falls back to
    // the logo card. A page that yields an empty value (an anime with no
    // artwork) must fall back too, or og:image ships blank.
    $ogFallback = asset('og-default.jpg');
    $seoImage = trim($__env->yieldContent('og_image', $ogFallback));
    if ($seoImage === '') {
        $seoImage = $ogFallback;
    }
    // Crawlers require an absolute URL; a relative one is silently dropped.
    if (! str_starts_with($seoImage, 'http://') && ! str_starts_with($seoImage, 'https://')) {
        $seoImage = url($seoImage);
    }
    $seoType = trim($__env->yieldContent('og_type', 'website'));
    $seoRobots = trim($__env->yieldContent('robots', 'index,follow,max-image-preview:large,max-snippet:-1'));
    $seoUrl = url()->current();

    // <title> trimmed for SERP, but from the MIDDLE so the tail survives.
    // Series titles end in the variant — ซับไทย / พากย์ไทย / มูฟวี่ — which is
    // both the highest-volume keyword set in Search Console and the only thing
    // telling a sub and a dub record apart. Cutting from the right dropped it,
    // which made long sub/dub pairs collide on an identical <title>.
    $titleTag = $seoTitle;
    if (mb_strlen($seoTitle) > 60) {
        $tail = mb_substr($seoTitle, -12);
        $titleTag = mb_substr($seoTitle, 0, 47).'…'.$tail;
    }
    // Optional wording around the <title> only ("ดูอนิเมะ … - Anime HD Zero").
    // Added after the cut so the variant stays the tail of the trimmed name,
    // and kept off og:/twitter:title, which read better as the bare name.
    $titleTag = $__env->yieldContent('title_prefix').$titleTag.$__env->yieldContent('title_suffix');
@endphp

<title>{{ $titleTag }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $seoUrl }}">

<meta property="og:type" content="{{ $seoType }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:image" content="{{ $seoImage }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
