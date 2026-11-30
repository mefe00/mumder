{{--
    Fixed page, template "board" (skeleton; the design comes after F1).
    Data: $page, $body (cleaned HTML), $breadcrumbs (Ana Sayfa first, the page last), $sectionNav, $board (?Board), $members (list of name, role, isChair, termStart, termEnd, photoUrl, photoSrcset, photoAlt, person).
--}}
<x-layouts::site :title="$page->seoTitle()" :description="$page->seoDescription()">
    <x-page-header :title="$page->title" :breadcrumbs="array_slice($breadcrumbs, 1)" />

    <x-container class="py-10">
        <x-rich-text :html="$body" />

        @if ($members !== [])
            <x-grid cols="4" mobile="2" class="mt-10">
                @foreach ($members as $member)
                    <li>
                        <x-person-card :name="$member['name']" :role="$member['role']" :photo-src="$member['photoUrl']" :photo-srcset="$member['photoSrcset']" :photo-alt="$member['photoAlt']" />
                    </li>
                @endforeach
            </x-grid>
        @endif

        @include('pages.page.partials.section-nav')
    </x-container>
</x-layouts::site>
