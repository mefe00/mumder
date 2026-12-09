{{--
    Fixed page, template "default": a reading page (Tarihçemiz, Değerlerimiz, Biz Kimiz, Burs Programı, KVKK, Çerez …).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav; on "baskandan-mesaj" also $president
    (?array{name, title, quote, photoUrl, url}; null while the settings are empty; the variable does not exist on other pages).
    The text sits on a white sheet at a reading measure (65 characters) beside the section menu; its first paragraph is the lead.
    The president's message (slug "baskandan-mesaj") is set as a letter. With $president: the portrait on a gold block (as on the home page)
    beside the short quotation, then the letter (never cut), and under a gold line the name and title from the settings, only when the
    body does not name the president itself. Without $president: a gold quotation mark over the letter. $president['url'] is this page
    itself: no link. $hasBody comes from PageData (false for an empty body or the seeder's stand-in text).
    A page without a body of its own shows the empty state: the only template that does, unless it is a group page (a top-level
    page with pages under it, such as Hakkımızda or Burs): then the pages under it stand as a grid of white cards in a nav, full
    width and without the section menu (it would repeat the same links). A card is the page's title in serif (the whole card is
    one link, it lifts on hover), the item's optional "description" when the section nav carries one, and an arrow at the bottom right.
    The empty state stays for a page with neither a body nor pages under it.
--}}
@php
    $letter = $page->slug === 'baskandan-mesaj';
    $president = $letter ? ($president ?? null) : null;
    $hasNav = count($sectionNav) > 1;
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));

    // The signature from the settings is printed only when the body does not name the president itself: no double signature, and the
    // body is never cut.
    $hubItems = (! $hasBody && $president === null && count($breadcrumbs) === 2)
        ? array_values(array_filter($sectionNav, fn (array $item): bool => $item['url'] !== '/'.$page->slug))
        : [];
    $hub = $hubItems !== [];

    $hasQuote = filled($president['quote'] ?? null);
    $signed = $hasQuote && $hasBody && mb_stripos(strip_tags($body), $president['name']) === false;
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$hub ? [] : $sectionNav">
    @if ($hub)
        <nav data-hub aria-label="{{ $page->title }} bölümü sayfaları">
            <ul role="list" class="grid items-stretch gap-5 md:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                @foreach ($hubItems as $item)
                    <li class="flex min-w-0">
                        <div class="group relative flex min-h-40 w-full flex-col rounded-lg bg-white p-6 shadow-card ring-1 ring-line-cool lift md:p-7">
                            <p class="mt-4 font-serif text-xl font-semibold break-words text-navy">
                                <a href="{{ $item['url'] }}" class="stretch focus-visible:outline-none">{{ $item['label'] }}</a>
                            </p>
                            @if (filled($item['description'] ?? null))
                                <p class="mt-2 text-base break-words text-ink-muted">{{ $item['description'] }}</p>
                            @endif
                            <span aria-hidden="true" class="mt-auto flex justify-end pt-5 text-navy">
                                <x-icon name="arrow-right" class="nudge size-6" />
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </nav>
    @elseif ($hasBody || $president !== null)
        <article @class(['rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10 lg:p-12', 'mx-auto max-w-4xl' => ! $hasNav])>
            @if ($president !== null)
                <div data-president class="grid items-center gap-8 md:grid-cols-12 md:gap-10">
                    <div class="relative mx-auto w-full max-w-60 pr-3 pb-3 md:col-span-4 md:max-w-none">
                        <div aria-hidden="true" class="absolute top-4 right-0 bottom-0 left-4 rounded-full bg-gold"></div>
                        <div data-president-photo class="relative aspect-square overflow-hidden rounded-full bg-navy-dark shadow-lift">
                            @if (filled($president['photoUrl']))
                                <x-image :src="$president['photoUrl']" sizes="(min-width: 48rem) 15rem, 15rem" :alt="$president['name'].', '.$president['title']" :eager="true" class="size-full scale-110 object-cover object-center" />
                            @else
                                <div data-initials aria-hidden="true" class="ground-deep flex size-full items-center justify-center font-serif text-glyph font-semibold text-gold-light"><x-initials :name="$president['name']" /></div>
                            @endif
                        </div>
                    </div>

                    @if ($hasQuote)
                        <blockquote class="md:col-span-8">
                            <span aria-hidden="true" class="block h-12 font-serif text-4xl leading-none font-semibold text-gold">“</span>
                            <p class="font-serif text-xl break-words text-navy md:text-xl">{{ $president['quote'] }}</p>
                        </blockquote>
                    @else
                        <div class="md:col-span-8">
                            <h2 class="font-serif text-2xl break-words text-navy">{{ $president['name'] }}</h2>
                            <p class="mt-2 text-base text-ink-muted">{{ $president['title'] }}</p>
                        </div>
                    @endif
                </div>

                @if ($hasBody)
                    <div class="mt-10 border-t border-line pt-10 md:mt-12 md:pt-12"><x-rich-text :html="$body" :letter="true" /></div>
                @endif

                @if ($signed)
                    <div data-signature class="mt-10 border-t-2 border-gold pt-6">
                        <p class="font-serif text-xl font-semibold break-words text-navy">{{ $president['name'] }}</p>
                        <p class="text-base break-words text-ink-muted">{{ $president['title'] }}</p>
                    </div>
                @endif
            @else
                @if ($letter)
                    <span aria-hidden="true" class="mb-2 block h-14 font-serif text-glyph leading-none font-semibold text-gold md:h-16">“</span>
                @endif
                <x-rich-text :html="$body" :lead="true" :letter="$letter" />
            @endif
        </article>
    @else
        <div @class(['mx-auto max-w-4xl' => ! $hasNav])>
            @include('pages.page.partials.empty', ['message' => 'Bu sayfanın içeriği yakında yayınlanacak.', 'linkUrl' => '/', 'linkLabel' => 'Ana sayfaya dön'])
        </div>
    @endif
</x-page-shell>
