{{--
    One alumni story: a dark header band (the date, big serif title), the framed whole cover and the story in a reading column, and
    a side card with the alumnus: the round portrait, the name, the position, the faculty and the year.

    $story        AlumniStory
    $alumnus      Alumnus
    $person       ?Person   null when the person was deleted
    $breadcrumbs  list<array{label, url}>
--}}
@php
    $day = $story->published_at?->timezone('Europe/Istanbul');
    $role = filled($alumnus->current_position) ? $alumnus->current_position : ($person !== null && filled($person->title) ? $person->title : null);
@endphp
<x-layouts::site :title="$story->seoTitle()" :description="$story->seoDescription()" :image="$story->ogImageUrl()"
    social-type="article" :breadcrumbs="$breadcrumbs">
    <x-content.detail-header :title="$story->title" :breadcrumbs="$breadcrumbs">
        <x-slot:meta>
            <x-content.badge tone="gold">Mezun hikâyesi</x-content.badge>
            @if ($day)
                <time datetime="{{ $day->toDateString() }}" class="font-semibold text-white">{{ $day->translatedFormat('j F Y') }}</time>
            @endif
        </x-slot:meta>
    </x-content.detail-header>

    <x-section tone="white" :sheet="true">
        <x-container>
            <div class="grid gap-x-12 gap-y-12 lg:grid-cols-12">
                <article class="min-w-0 lg:col-span-8">
                    <x-content.cover :src="$story->coverUrl('1440')" :srcset="$story->coverSrcset()" :alt="(string) $story->cover_alt" :title="$story->title" class="mb-10" />

                    <x-rich-text :html="$story->body" />
                </article>

                <div class="min-w-0 space-y-10 lg:col-span-4">
                    @if ($person !== null)
                        <aside aria-labelledby="mezun-baslik" class="rounded-xl bg-sky p-6 text-center md:p-8">
                            <h2 id="mezun-baslik" class="sr-only">Hikâyenin sahibi</h2>
                            <x-person-card
                                shape="round"
                                :name="$person->name"
                                :role="$role"
                                :photo-src="$person->photoUrl()"
                                :photo-srcset="$person->responsiveSrcset('photo')"
                                :photo-alt="filled($person->photo_alt) ? $person->photo_alt : $person->name"
                                class="h-auto"
                            />
                            @if (filled($alumnus->faculty) || $alumnus->graduation_year)
                                <p class="mt-4 text-base text-ink">
                                    {{ filled($alumnus->faculty) ? $alumnus->faculty : '' }}{{ filled($alumnus->faculty) && $alumnus->graduation_year ? ', ' : '' }}{{ $alumnus->graduation_year ? $alumnus->graduation_year.' mezunu' : '' }}
                                </p>
                            @endif
                        </aside>
                    @endif

                    <p>
                        <a href="{{ route('mezun-hikayeleri.index', absolute: false) }}" class="group inline-flex min-h-11 items-center gap-2 font-semibold text-navy transition-colors duration-200 hover:text-gold-deep">
                            <x-icon name="arrow-left" class="size-5" />
                            <span class="link-grow">Tüm hikâyeler</span>
                        </a>
                    </p>
                </div>
            </div>
        </x-container>
    </x-section>
</x-layouts::site>
