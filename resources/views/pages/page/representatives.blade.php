{{--
    Fixed page, template "representatives" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav, $representatives (list of {location, items[name, role, phone, email, photoUrl, photoSrcset, photoAlt, person]}).
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        @foreach ($representatives as $group)
            <section class="mt-10">
                <h2 class="font-serif text-2xl text-navy">{{ $group['location'] }}</h2>
                <ul class="mt-4 space-y-4">
                    @foreach ($group['items'] as $item)
                        <li>
                            <p class="font-semibold text-ink">{{ $item['name'] }}</p>
                            @if ($item['phone'])
                                <p class="text-ink-muted">{{ $item['phone'] }}</p>
                            @endif
                            @if ($item['email'])
                                <p class="text-ink-muted"><a href="mailto:{{ $item['email'] }}" class="underline">{{ $item['email'] }}</a></p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
