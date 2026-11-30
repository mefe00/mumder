{{--
    Fixed page, template "contact" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav, $contact {name, address, phone, email; null when empty or a placeholder}, $socials (list of {key, label, url}). The form comes in F6.
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        <section aria-labelledby="iletisim-bilgileri" class="mt-10">
            <h2 id="iletisim-bilgileri" class="font-serif text-2xl text-navy">İletişim Bilgileri</h2>
            <dl class="mt-4 space-y-3">
                @if ($contact['name'])
                    <div><dt class="sr-only">Kurum</dt><dd class="font-semibold text-ink">{{ $contact['name'] }}</dd></div>
                @endif
                @if ($contact['address'])
                    <div><dt class="font-semibold text-ink">Adres</dt><dd class="whitespace-pre-line text-ink-muted">{{ $contact['address'] }}</dd></div>
                @endif
                @if ($contact['phone'])
                    <div><dt class="font-semibold text-ink">Telefon</dt><dd class="text-ink-muted">{{ $contact['phone'] }}</dd></div>
                @endif
                @if ($contact['email'])
                    <div><dt class="font-semibold text-ink">E-posta</dt><dd class="text-ink-muted"><a href="mailto:{{ $contact['email'] }}" class="underline">{{ $contact['email'] }}</a></dd></div>
                @endif
            </dl>

            @if ($socials !== [])
                <ul class="mt-6 flex flex-wrap gap-4">
                    @foreach ($socials as $social)
                        <li><a href="{{ $social['url'] }}" rel="noopener noreferrer" class="underline">{{ $social['label'] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
