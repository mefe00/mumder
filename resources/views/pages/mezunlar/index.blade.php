{{--
    Değerli Mezunlarımız (skeleton; SPEC §5: 4-5 column equal cards, designed later).

    $alumni       list<array{name, position, faculty, department, graduationYear, photoUrl, photoSrcset, photoAlt}>
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Değerli Mezunlarımız" description="MÜMDER'in değerli mezunları.">
    <x-page-header title="Değerli Mezunlarımız" :breadcrumbs="$breadcrumbs" />

    <x-section tone="white">
        <x-container>
            @if ($alumni === [])
                <p class="text-ink-muted">Henüz kayıt yok.</p>
            @else
                <x-grid cols="5" mobile="2">
                    @foreach ($alumni as $alumnus)
                        <li>
                            <x-person-card :name="$alumnus['name']" :role="$alumnus['position']" :photo-src="$alumnus['photoUrl']" :photo-srcset="$alumnus['photoSrcset']" :photo-alt="$alumnus['photoAlt']" />
                        </li>
                    @endforeach
                </x-grid>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
