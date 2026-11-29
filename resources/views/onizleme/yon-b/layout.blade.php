{{--
    Direction B, "Akademik Sade": page frame (preview label, single-row header, mega menu, mobile menu, footer).
    Pages extend it with @section('title'), optional @section('current-path') and @section('content').
--}}
@php
    $currentPath = trim($__env->yieldContent('current-path'));
    $buttons = $headerMenu->filter(fn ($node) => $node->isButton);
    $links = $headerMenu->reject(fn ($node) => $node->isButton);
    $phone = filled($general->phone) ? $general->phone : null;
    $email = filled($general->email) ? $general->email : null;

    $buttonClass = fn ($node) => $node->buttonStyle === \App\Enums\ButtonStyle::Solid
        ? 'bg-navy text-white hover:bg-navy-dark'
        : 'border border-navy text-navy hover:bg-navy-tint';

    $legal = $footerMenu->filter(fn ($node) => in_array(basename((string) $node->url), ['kvkk', 'cerez-politikasi'], true));
    $quickLinks = $footerMenu->reject(fn ($node) => $legal->contains($node));
    $about = $headerMenu->first(fn ($node) => $node->children->contains(fn ($child) => $child->children->isNotEmpty()));
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | MÜMDER</title>
    @vite(['resources/css/onizleme/yon-b.css', 'resources/js/site.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-base text-ink">
    <a href="#icerik" class="sr-only rounded-sm bg-navy px-4 py-3 font-medium text-white focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50">İçeriğe atla</a>

    <div data-preview-label class="border-b border-line bg-surface-muted text-sm text-ink-muted">
        <div class="mx-auto flex max-w-site flex-wrap items-center justify-between gap-x-6 px-4 py-1 md:px-6">
            <p class="font-semibold text-ink">Önizleme · Yön B</p>
            <nav aria-label="Önizleme sayfaları">
                <ul class="flex flex-wrap gap-x-4">
                    <li><a href="{{ route('onizleme.ana', 'yon-b', false) }}" class="underline underline-offset-2 hover:text-navy">Ana sayfa</a></li>
                    <li><a href="{{ route('onizleme.yonetim-kurulu', 'yon-b', false) }}" class="underline underline-offset-2 hover:text-navy">Yönetim Kurulu</a></li>
                    <li><a href="{{ route('onizleme.ana', 'yon-a', false) }}" class="underline underline-offset-2 hover:text-navy">Yön A</a></li>
                </ul>
            </nav>
        </div>
    </div>

    {{-- Single row, no info strip: contact data lives in the footer. --}}
    <header class="relative z-40 border-b border-line bg-white">
        <div class="mx-auto flex h-16 max-w-site items-center justify-between gap-4 px-4 md:px-6 lg:h-20">
            <x-logo tone="dark" class="shrink-0" />

            <nav aria-label="Ana menü" class="hidden h-full lg:block">
                <ul class="flex h-full items-stretch">
                    @foreach ($links as $node)
                        @php
                            $isMega = $node->children->contains(fn ($child) => $child->children->isNotEmpty());
                            $active = $currentPath !== '' && $node->containsCurrent($currentPath);
                            $panelId = 'menu-panel-'.$loop->iteration;
                            $itemClass = 'inline-flex h-full items-center gap-1 border-b-2 px-2 text-base font-medium transition-colors duration-150 hover:text-navy '.($active ? 'border-navy text-navy' : 'border-transparent text-ink');
                        @endphp
                        @if ($node->children->isEmpty())
                            <li class="flex">
                                <{{ $node->url ? 'a' : 'span' }} @if ($node->url) href="{{ $node->url }}" @endif @if ($active) aria-current="page" @endif class="{{ $itemClass }}">{{ $node->label }}</{{ $node->url ? 'a' : 'span' }}>
                            </li>
                        @else
                            <li x-data="bNavItem" x-bind="root" class="relative flex">
                                <button type="button" x-ref="trigger" x-bind="trigger" aria-expanded="false" aria-controls="{{ $panelId }}" class="group {{ $itemClass }}">
                                    {{ $node->label }}
                                    <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-4 group-aria-expanded:rotate-180"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>

                                @if ($isMega)
                                    {{-- Mega menu: 720 px panel under the item. Links on the left, intro box on the right. --}}
                                    <div id="{{ $panelId }}" x-bind="panel" x-cloak class="absolute left-0 top-full z-50 flex w-180 overflow-hidden rounded-b-sm border border-t-0 border-line bg-white shadow-panel">
                                        <div class="grid flex-1 grid-cols-3 gap-6 p-6">
                                            @foreach ($node->children->chunk((int) ceil($node->children->count() / 3)) as $column)
                                                <ul class="space-y-5">
                                                    @foreach ($column as $child)
                                                        <li>
                                                            @if ($child->url)
                                                                <{{ $child->url ? 'a' : 'span' }} @if ($child->url) href="{{ $child->url }}" @endif @if ($currentPath !== '' && $child->isCurrent($currentPath)) aria-current="page" @endif class="font-serif text-base font-semibold text-navy hover:underline">{{ $child->label }}</{{ $child->url ? 'a' : 'span' }}>
                                                            @else
                                                                <span class="font-serif text-base font-semibold text-navy">{{ $child->label }}</span>
                                                            @endif
                                                            @if ($child->children->isNotEmpty())
                                                                <ul class="mt-1">
                                                                    @foreach ($child->children as $grandchild)
                                                                        @php($current = $currentPath !== '' && $grandchild->isCurrent($currentPath))
                                                                        <li>
                                                                            <{{ $grandchild->url ? 'a' : 'span' }} @if ($grandchild->url) href="{{ $grandchild->url }}" @endif @if ($current) aria-current="page" @endif @class([
                                                                                'inline-block py-1 text-base hover:text-navy hover:underline',
                                                                                'font-semibold text-navy' => $current,
                                                                                'text-ink' => ! $current,
                                                                            ])>{{ $grandchild->label }}</{{ $grandchild->url ? 'a' : 'span' }}>
                                                                        </li>
                                                                    @endforeach
                                                                </ul>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endforeach
                                        </div>
                                        <div class="flex w-56 shrink-0 flex-col justify-center bg-navy-tint p-6">
                                            <p class="font-serif text-lg font-semibold text-navy">{{ $node->label }}</p>
                                            <p class="mt-2 text-base text-ink">Derneğimizin tarihçesi, değerleri, kurulları ve temsilcilikleri.</p>
                                            @if ($node->url)
                                                <{{ $node->url ? 'a' : 'span' }} @if ($node->url) href="{{ $node->url }}" @endif class="mt-4 inline-flex items-center gap-1 text-base font-medium text-navy hover:underline">
                                                    {{ $node->label }} sayfası
                                                    <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-4"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                </{{ $node->url ? 'a' : 'span' }}>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <ul id="{{ $panelId }}" x-bind="panel" x-cloak class="absolute left-0 top-full z-50 min-w-64 rounded-b-sm border border-t-0 border-line bg-white py-2 shadow-panel">
                                        @foreach ($node->children as $child)
                                            <li>
                                                <{{ $child->url ? 'a' : 'span' }} @if ($child->url) href="{{ $child->url }}" @endif @if ($currentPath !== '' && $child->isCurrent($currentPath)) aria-current="page" @endif class="block px-4 py-2 text-base text-ink hover:bg-navy-tint hover:text-navy">{{ $child->label }}</{{ $child->url ? 'a' : 'span' }}>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            </nav>

            <div class="hidden shrink-0 items-center gap-2 lg:flex">
                @foreach ($buttons as $node)
                    <{{ $node->url ? 'a' : 'span' }} @if ($node->url) href="{{ $node->url }}" @endif class="inline-flex h-11 items-center whitespace-nowrap rounded-sm px-4 text-base font-semibold transition-colors duration-150 {{ $buttonClass($node) }}">{{ $node->label }}</{{ $node->url ? 'a' : 'span' }}>
                @endforeach
            </div>

            {{-- Mobile and tablet: menu button, drawer and the solid button. --}}
            <div class="flex items-center gap-2 lg:hidden">
                <div x-data="bMobileMenu">
                    <button type="button" x-ref="opener" x-bind="opener" aria-expanded="false" aria-controls="mobil-menu" class="inline-flex h-11 items-center gap-2 rounded-sm border border-line px-3 text-base font-medium text-ink transition-colors duration-150 hover:bg-navy-tint">
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 20 20" class="size-5"><path d="M3 5h14M3 10h14M3 15h14" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                        Menü
                    </button>

                    <div id="mobil-menu" x-ref="drawer" x-bind="drawer" x-cloak role="dialog" aria-modal="true" aria-label="Menü" class="fixed inset-0 z-50 overflow-y-auto bg-white">
                        <div class="mx-auto flex h-16 max-w-site items-center justify-between border-b border-line px-4 md:px-6">
                            <x-logo tone="dark" />
                            <button type="button" x-ref="close" x-bind="closer" class="inline-flex h-11 items-center gap-2 rounded-sm border border-line px-3 text-base font-medium text-ink transition-colors duration-150 hover:bg-navy-tint">
                                <svg aria-hidden="true" focusable="false" viewBox="0 0 20 20" class="size-5"><path d="M5 5l10 10M15 5L5 15" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                                Kapat
                            </button>
                        </div>

                        <nav aria-label="Mobil menü" class="mx-auto max-w-site px-4 py-4 md:px-6">
                            <ul class="divide-y divide-line">
                                @foreach ($links as $node)
                                    <li>
                                        @if ($node->children->isEmpty())
                                            <{{ $node->url ? 'a' : 'span' }} @if ($node->url) href="{{ $node->url }}" @endif class="flex h-14 items-center font-serif text-lg font-semibold text-navy hover:underline">{{ $node->label }}</{{ $node->url ? 'a' : 'span' }}>
                                        @else
                                            <details class="group" @if ($currentPath !== '' && $node->containsCurrent($currentPath)) open @endif>
                                                <summary class="flex h-14 cursor-pointer list-none items-center justify-between font-serif text-lg font-semibold text-navy [&::-webkit-details-marker]:hidden">
                                                    {{ $node->label }}
                                                    <svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" class="size-5 group-open:rotate-180"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                </summary>
                                                <ul class="space-y-1 pb-4">
                                                    @foreach ($node->children as $child)
                                                        <li>
                                                            <{{ $child->url ? 'a' : 'span' }} @if ($child->url) href="{{ $child->url }}" @endif class="flex min-h-11 items-center text-base font-semibold text-ink hover:text-navy hover:underline">{{ $child->label }}</{{ $child->url ? 'a' : 'span' }}>
                                                            @if ($child->children->isNotEmpty())
                                                                <ul class="border-l border-line pl-4">
                                                                    @foreach ($child->children as $grandchild)
                                                                        <li><{{ $grandchild->url ? 'a' : 'span' }} @if ($grandchild->url) href="{{ $grandchild->url }}" @endif class="flex min-h-11 items-center text-base text-ink hover:text-navy hover:underline">{{ $grandchild->label }}</{{ $grandchild->url ? 'a' : 'span' }}></li>
                                                                    @endforeach
                                                                </ul>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                                @foreach ($buttons as $node)
                                    <{{ $node->url ? 'a' : 'span' }} @if ($node->url) href="{{ $node->url }}" @endif class="inline-flex h-12 shrink-0 items-center justify-center sm:flex-1 rounded-sm px-4 text-base font-semibold transition-colors duration-150 {{ $buttonClass($node) }}">{{ $node->label }}</{{ $node->url ? 'a' : 'span' }}>
                                @endforeach
                            </div>
                        </nav>
                    </div>
                </div>

                @foreach ($buttons->filter(fn ($node) => $node->buttonStyle === \App\Enums\ButtonStyle::Solid) as $node)
                    <{{ $node->url ? 'a' : 'span' }} @if ($node->url) href="{{ $node->url }}" @endif class="inline-flex h-11 items-center whitespace-nowrap rounded-sm px-3 text-base font-semibold transition-colors duration-150 {{ $buttonClass($node) }}">{{ $node->label }}</{{ $node->url ? 'a' : 'span' }}>
                @endforeach
            </div>
        </div>
    </header>

    <main id="icerik" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('content')
    </main>

    <footer class="border-t-4 border-navy bg-surface-muted text-ink">
        <div class="mx-auto max-w-site px-4 py-12 md:px-6 md:py-16">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-logo tone="dark" />
                    <p class="mt-4 text-base font-semibold text-ink">{{ $general->org_full_name }}</p>
                    <address class="mt-2 text-base not-italic">{{ $general->address }}</address>
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-navy">Hızlı Linkler</h2>
                    <ul class="mt-4 space-y-1">
                        @foreach ($quickLinks as $node)
                            <li>
                                @if ($node->url)
                                    <a href="{{ $node->url }}" class="inline-flex min-h-8 items-center text-base hover:text-navy hover:underline">{{ $node->label }}</a>
                                @else
                                    <span class="inline-flex min-h-8 items-center text-base">{{ $node->label }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    @if ($about)
                        <h2 class="text-sm font-semibold text-navy">Kurumsal</h2>
                        <ul class="mt-4 space-y-1">
                            @foreach ($about->children as $node)
                                <li>
                                    @if ($node->url)
                                        <a href="{{ $node->url }}" class="inline-flex min-h-8 items-center text-base hover:text-navy hover:underline">{{ $node->label }}</a>
                                    @else
                                        <span class="inline-flex min-h-8 items-center text-base">{{ $node->label }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-navy">İletişim</h2>
                    <ul class="mt-4 space-y-1 text-base">
                        @if ($phone)
                            <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex min-h-8 items-center hover:text-navy hover:underline">{{ $phone }}</a></li>
                        @endif
                        @if ($email)
                            <li><a href="mailto:{{ $email }}" class="inline-flex min-h-8 items-center hover:text-navy hover:underline">{{ $email }}</a></li>
                        @endif
                    </ul>
                    <div class="mt-4 -ml-2">
                        @include('onizleme.yon-b.partials.social')
                    </div>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-4 border-t border-line pt-6 text-sm md:flex-row md:items-center md:justify-between">
                <p>© {{ now('Europe/Istanbul')->year }} {{ $footer->copyright_holder }}@if (filled($footer->footer_text)) · {{ $footer->footer_text }}@endif</p>
                <ul class="flex flex-wrap gap-x-6 gap-y-1">
                    @foreach ($legal as $node)
                        <li>
                            @if ($node->url)
                                <a href="{{ $node->url }}" class="inline-flex min-h-8 items-center hover:text-navy hover:underline">{{ $node->label }}</a>
                            @else
                                <span class="inline-flex min-h-8 items-center">{{ $node->label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </footer>
</body>
</html>
