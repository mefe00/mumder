{{--
    Bulletin issues: issue cards (the cover as a printed page, the date, the title, "PDF'i aç" in a new tab).

    $newsletters  LengthAwarePaginator<Newsletter>   12 per page, newest issue first
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Bülten" description="MÜMDER bülten arşivi.">
    <x-page-header title="Bülten" lead="Bülten arşivimiz." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white" :sheet="true" labelledby="bulten-listesi">
        <x-container>
            <h2 id="bulten-listesi" class="sr-only">Bülten sayıları</h2>

            @if ($newsletters->isEmpty())
                <x-content.empty-state title="Bülten arşivi hazırlanıyor" text="Yayımlanan bülten sayıları PDF olarak burada yer alacak. Şimdilik derneğin son haberlerine göz atabilirsiniz.">
                    <x-button href="/medya/haberler">Haberler</x-button>
                    <x-button variant="outline" href="/medya/galeri">Galeri</x-button>
                </x-content.empty-state>
            @else
                <x-grid cols="4" class="gap-x-6 gap-y-8 lg:gap-x-8">
                    @foreach ($newsletters as $newsletter)
                        <li class="min-w-0"><x-content.issue-card :newsletter="$newsletter" /></li>
                    @endforeach
                </x-grid>

                <div class="mt-12 md:mt-16">{{ $newsletters->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
