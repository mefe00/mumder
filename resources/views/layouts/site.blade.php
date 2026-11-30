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
@props(['title', 'fullTitle' => null, 'description' => null, 'noindex' => false])

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ filled($fullTitle) ? $fullTitle : ($title === 'MÜMDER' ? 'MÜMDER' : $title.' | MÜMDER') }}</title>
    @if (filled($description))
        <meta name="description" content="{{ $description }}">
    @endif
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @vite(['resources/css/app.css', 'resources/js/site.js'])
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#icerik" class="sr-only rounded-full bg-navy px-5 py-3 font-semibold text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50">İçeriğe atla</a>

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
