{{--
    Değerli Mezunlarımız (SPEC §5: a 4-5 column grid of equal cards): a white card per person with the round portrait of the home
    page, the name, the position and, when there is one, the faculty and the year of graduation. Two columns on a phone.

    $alumni       list<array{name, position, faculty, department, graduationYear, photoUrl, photoSrcset, photoAlt}>
    $breadcrumbs  list<array{label, url}>
--}}
<x-layouts::site title="Değerli Mezunlarımız" description="MÜMDER'in değerli mezunları.">
    <x-page-header title="Değerli Mezunlarımız" lead="Marmara'dan çıkıp alanında iz bırakan mezunlarımız." :breadcrumbs="$breadcrumbs" />

    <x-section tone="sand" :sheet="true" labelledby="mezun-listesi">
        <x-container>
            <h2 id="mezun-listesi" class="sr-only">Mezunlar</h2>

            @if ($alumni === [])
                <x-content.empty-state title="Henüz kayıt yok" text="Değerli mezunlarımız yayımlandığında burada tanıtılacak.">
                    <x-button href="/mezunlar/mezun-hikayeleri">Mezun hikâyeleri</x-button>
                </x-content.empty-state>
            @else
                <x-grid cols="5" mobile="2" class="gap-x-3 gap-y-4 sm:gap-x-4 sm:gap-y-6 lg:gap-x-5">
                    @foreach ($alumni as $alumnus)
                        <li class="flex min-w-0">
                            <div data-alumnus class="flex w-full flex-col items-center rounded-lg bg-white px-3 py-6 text-center shadow-card ring-1 ring-line-cool sm:px-4">
                                <x-person-card
                                    shape="round"
                                    :name="$alumnus['name']"
                                    :role="$alumnus['position']"
                                    :photo-src="$alumnus['photoUrl']"
                                    :photo-srcset="$alumnus['photoSrcset']"
                                    :photo-alt="$alumnus['photoAlt']"
                                    class="h-auto w-full"
                                />

                                @if ($alumnus['faculty'] !== null || $alumnus['graduationYear'])
                                    <div class="mt-auto pt-4">
                                        @if ($alumnus['faculty'] !== null)
                                            <p class="break-words text-sm text-ink">{{ $alumnus['faculty'] }}</p>
                                        @endif
                                        @if ($alumnus['graduationYear'])
                                            <p class="mt-2"><x-content.badge tone="sand">{{ $alumnus['graduationYear'] }} mezunu</x-content.badge></p>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </x-grid>
            @endif
        </x-container>
    </x-section>
</x-layouts::site>
