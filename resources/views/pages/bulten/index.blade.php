{{--
    Bulletin issues (skeleton).

    $newsletters  LengthAwarePaginator<Newsletter>   12 per page, newest issue first
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Bülten" description="MÜMDER bülten arşivi.">
    <x-page-header title="Bülten" lead="Bülten arşivimiz." :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            @if ($newsletters->isEmpty())
                <p class="text-ink-muted">Henüz bülten yok.</p>
            @else
                <x-grid cols="4">
                    @foreach ($newsletters as $newsletter)
                        @php($pdf = $newsletter->pdfUrl())
                        <li>
                            <article class="flex h-full flex-col">
                                @if (filled($newsletter->coverUrl()))
                                    <x-image :src="$newsletter->coverUrl()" :srcset="$newsletter->coverSrcset()" :alt="(string) $newsletter->cover_alt" :redundant-with="$newsletter->title" class="w-full rounded-md" />
                                @endif
                                <h2 class="mt-3 font-serif text-lg font-semibold text-navy">{{ $newsletter->title }}</h2>
                                <p class="text-sm text-navy-soft"><time datetime="{{ $newsletter->issue_date->toDateString() }}">{{ $newsletter->issue_date->translatedFormat('j F Y') }}</time></p>
                                @if ($pdf !== null)
                                    <p class="mt-3"><x-button variant="outline" size="sm" :href="$pdf" target="_blank" rel="noopener noreferrer">PDF'i aç</x-button></p>
                                @endif
                            </article>
                        </li>
                    @endforeach
                </x-grid>

                <div class="mt-10">{{ $newsletters->links() }}</div>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
