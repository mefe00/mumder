{{--
    Page frame of every public page: <x-layouts::site title="…"> … </x-layouts::site>
    (registered in AppServiceProvider as the "layouts" anonymous component namespace).

    title        required. The tab reads "{title} | MÜMDER"; passing "MÜMDER" gets just that.
    full-title   optional. Printed as the whole tab title instead (the home page: "MÜMDER | Marmara Üniversitesi Mezun ve Mensupları Derneği").
    description  optional meta description.
    noindex      adds <meta name="robots" content="noindex, nofollow"> (local previews).
    header slot: the site header. Empty, it is <x-site-header> with the header menu and the current path; a filled slot replaces it.
    footer slot: the site footer. Empty, it is <x-site-footer> (it reads its own data and the footer menu); a filled slot replaces it.
--}}
@props([
    'title', 'fullTitle' => null, 'description' => null, 'noindex' => false,
    'image' => null, 'socialType' => 'website', 'structuredData' => null, 'breadcrumbs' => [],
])
@php
    $settings = app(\App\Settings\SeoSettings::class);
    $suffix = trim($settings->title_suffix) ?: 'MÜMDER';
    $tabTitle = filled($fullTitle) ? $fullTitle : ($title === $suffix ? $title : $title.' | '.$suffix);
    $isPreview = request()->routeIs('preview');
    $noindex = $noindex || $isPreview;
    $description = filled($description) ? $description : $settings->default_description;
    $canonical = \App\Support\SiteMetadata::canonical(request());
    $image = $image ?? (filled($settings->default_og_image_path)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($settings->default_og_image_path) : null);
    $graph = $noindex ? null : \App\Support\SiteMetadata::graph($structuredData, $breadcrumbs);
    $favicon = app(\App\Settings\GeneralSettings::class)->favicon_path;
    $iconVersion = $favicon === null ? [] : ['v' => substr(hash('sha256', $favicon), 0, 12)];
@endphp

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tabTitle }}</title>
    <link rel="icon" href="{{ route('site.favicon', $iconVersion, absolute: false) }}">
    @if (filled($description))
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="{{ $socialType }}">
        <meta property="og:locale" content="tr_TR">
        <meta property="og:site_name" content="MÜMDER">
        <meta property="og:title" content="{{ $tabTitle }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta name="twitter:card" content="{{ filled($image) ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $tabTitle }}">
        @if (filled($description))
            <meta property="og:description" content="{{ $description }}">
            <meta name="twitter:description" content="{{ $description }}">
        @endif
        @if (filled($image))
            <meta property="og:image" content="{{ $image }}">
            <meta name="twitter:image" content="{{ $image }}">
        @endif
        @if ($graph !== null)
            <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        @endif
    @endif
    @vite(['resources/css/app.css', 'resources/js/site.js'])
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#icerik" class="sr-only rounded-full bg-navy px-5 py-3 font-semibold text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50">İçeriğe atla</a>

    @if ($isPreview)
        <p class="bg-sky px-4 py-2 text-center text-sm font-semibold text-navy" data-content-preview>Önizleme</p>
    @endif

    @if (isset($header) && trim((string) $header) !== '')
        {{ $header }}
    @else
        <x-site-header :menu="\App\Support\SiteMenu::tree(\App\Enums\MenuLocation::Header)" :current-path="request()->path()" />
    @endif

    <main id="icerik" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

    @if (isset($footer) && trim((string) $footer) !== '')
        {{ $footer }}
    @else
        <x-site-footer :current-path="request()->path()" />
    @endif
</body>
</html>
