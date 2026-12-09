{{--
    Fixed page, template "board": the members of one board (Yönetim, Denetim, İstişare Kurulu).
    Data: $page, $body (cleaned HTML), $breadcrumbs, $sectionNav, $board (?Board), $members (list of name, role, isChair, termStart, termEnd,
    photoUrl, photoSrcset, photoAlt, person).
    The chair stands first on a wide card (portrait, name, role, term); the rest are a grid of portrait person cards (4 across from 1024 px, 3 from 768, 2 on a phone). A person without a photograph
    has initials on sky, never an empty box. The board's own description (rich text) opens the page under the page text.
--}}
@php
    // $hasBody comes from PageData (false for an empty body or the seeder's stand-in text): no body box then.
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));
    $hasIntro = $hasBody || filled($board?->description);
    $chairs = array_values(array_filter($members, fn (array $member): bool => $member['isChair']));
    $others = array_values(array_filter($members, fn (array $member): bool => ! $member['isChair']));
    $term = fn (array $member): ?string => ($member['termStart'] ?? null) ? $member['termStart'].' – '.($member['termEnd'] ?? 'günümüz') : null;
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    @if ($hasIntro)
        <div class="rounded-xl bg-white p-6 shadow-card ring-1 ring-line-cool md:p-10">
            @if ($hasBody)
                <x-rich-text :html="$body" :lead="true" />
            @endif
            @if (filled($board?->description))
                <div @class(['mt-6' => $hasBody])><x-rich-text :html="$board->description" /></div>
            @endif
        </div>
    @endif

    @if ($members === [])
        <div @class(['mt-8' => $hasIntro])>
            @include('pages.page.partials.empty', ['message' => 'Kurul üyeleri bu sayfada yayınlanacak.', 'linkUrl' => '/hakkimizda', 'linkLabel' => 'Hakkımızda'])
        </div>
    @else
        <section aria-labelledby="kurul-uyeleri" @class(['mt-10 md:mt-14' => $hasIntro])>
            <h2 id="kurul-uyeleri" class="font-serif text-2xl text-navy">{{ $board?->name ?? 'Kurul Üyeleri' }}</h2>

            @foreach ($chairs as $chair)
                <article data-chair class="relative mt-8 grid overflow-hidden rounded-xl bg-navy text-white shadow-panel md:grid-cols-12" data-surface="dark">
                    <div class="aspect-4/3 bg-navy-dark md:col-span-5 md:aspect-auto md:min-h-80">
                        @if (filled($chair['photoUrl']))
                            <x-image :src="$chair['photoUrl']" :srcset="$chair['photoSrcset']" sizes="(min-width: 64rem) 22rem, (min-width: 48rem) 40vw, 100vw" :alt="$chair['photoAlt']" :redundant-with="$chair['name']" :eager="$loop->first" class="size-full object-cover object-top" />
                        @else
                            <div aria-hidden="true" data-initials class="ground-deep flex size-full items-center justify-center font-serif text-glyph font-semibold text-gold-light"><x-initials :name="$chair['name']" /></div>
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-col justify-center p-6 md:col-span-7 md:p-10">
                        <x-person-biography :id="'kurul-baskan-ozgecmis-'.$loop->index" :name="$chair['name']" :biography="$chair['biography']" :heading="true"
                            class="font-serif text-2xl break-words text-white md:text-3xl [&>button]:after:absolute [&>button]:after:inset-0" />
                        @if (filled($chair['role']))
                            <p class="mt-2 text-lg font-semibold text-gold-light">{{ $chair['role'] }}</p>
                        @endif
                        @if ($term($chair))
                            <p class="mt-4 border-t border-white/20 pt-4 text-base text-navy-line">Görev dönemi: <span class="font-semibold text-white">{{ $term($chair) }}</span></p>
                        @endif
                    </div>
                </article>
            @endforeach

            @if ($others !== [])
                <x-grid cols="4" mobile="2" class="mt-10">
                    @foreach ($others as $member)
                        <li>
                            <x-person-card shape="portrait" :name="$member['name']" :role="$member['role']" :photo-src="$member['photoUrl']" :photo-srcset="$member['photoSrcset']" :photo-alt="$member['photoAlt']"
                                :biography="$member['biography']" :biography-id="'kurul-uye-ozgecmis-'.$loop->index" />
                        </li>
                    @endforeach
                </x-grid>
            @endif
        </section>
    @endif
</x-page-shell>
