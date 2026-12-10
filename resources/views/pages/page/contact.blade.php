@php
    $hasBody = $hasBody ?? filled(trim(strip_tags($body)));
    $maps = 'https://www.google.com/maps?cid=9423813257929222916';
    $actions = [
        ['key' => 'location', 'label' => 'Yol tarifi al', 'value' => $contact['address'], 'href' => $maps],
        ['key' => 'phone', 'label' => 'Telefonla ara', 'value' => $contact['phone'], 'href' => $contact['phone'] ? 'tel:'.preg_replace('/[^\d+]/', '', $contact['phone']) : null],
        ['key' => 'mail', 'label' => 'E-posta gönder', 'value' => $contact['email'], 'href' => $contact['email'] ? 'mailto:'.$contact['email'] : null],
    ];
@endphp
<x-page-shell :page="$page" :breadcrumbs="$breadcrumbs" :section-nav="$sectionNav">
    <section aria-label="Konum ve iletişim bilgileri" class="space-y-6">
        <div data-visual-part="contact-map" data-visual-label="Konum haritası" class="h-72 overflow-hidden rounded-xl bg-sky shadow-card ring-1 ring-line-cool md:h-96">
            <iframe title="MÜMDER konumu, Google Haritalar"
                src="https://www.google.com/maps/embed?origin=mfe&amp;pb=!1m2!2m1!1sM%C3%9CMDER,+Kalenderhane,+Fatih,+%C4%B0stanbul!3m1!1str!5m1!1str"
                width="880" height="360" referrerpolicy="strict-origin-when-cross-origin"
                class="block size-full border-0"></iframe>
        </div>

        <div class="ground-deep rounded-xl p-5 text-white shadow-panel sm:p-7 lg:p-8" data-surface="dark">
            <h2 class="mb-5 font-serif text-2xl text-white">{{ $contact['name'] ?? 'İletişim bilgileri' }}</h2>
            <div class="contact-actions grid gap-3">
                @foreach ($actions as $action)
                    @continue(! $action['href'])
                    <a href="{{ $action['href'] }}" data-visual-part="contact-{{ $action['key'] }}" data-visual-label="{{ $action['label'] }}"
                        @if ($action['key'] === 'location') target="_blank" rel="noopener noreferrer" @endif
                        class="group flex min-h-20 min-w-0 items-center gap-3 rounded-lg bg-white px-4 py-3 text-navy transition-colors hover:bg-sky focus-visible:bg-sky"
                        data-surface="light">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sky text-navy transition-colors group-hover:bg-navy group-hover:text-white">
                            <x-icon :name="$action['key']" class="size-5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block font-semibold">{{ $action['label'] }}</span>
                            @if ($action['value'])
                                <span class="mt-0.5 block text-sm break-words text-ink-muted">{{ $action['value'] }}</span>
                            @endif
                            @if ($action['key'] === 'location')
                                <span class="sr-only">(Google Haritalar’da yeni sekmede açılır)</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>

            @if ($socials !== [])
                <ul aria-label="Sosyal medya" role="list" class="mt-5 flex flex-wrap gap-2">
                    @foreach ($socials as $social)
                        <li>
                            <x-button :href="$social['url']" variant="ghost" size="sm" rel="noopener noreferrer" target="_blank">
                                <x-icon :name="$social['key']" class="size-4" />
                                {{ $social['label'] }}
                                <span class="sr-only">(yeni sekmede açılır)</span>
                            </x-button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    @if ($hasBody)
        <div class="mt-10 md:mt-14"><x-rich-text :html="$body" :lead="true" /></div>
    @endif

    <x-application-form :page="$page" :type="\App\Enums\PageFormType::Contact" class="mt-10 md:mt-14" />
</x-page-shell>
