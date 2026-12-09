@props(['section', 'pageTitle' => null])

@php
    $title = filled($section['title'] ?? '') ? $section['title'] : $pageTitle;
    $image = \App\Support\VisualSections::imageUrl($section['image'] ?? null);
@endphp

<section class="bg-paper py-10 text-ink md:py-14" data-surface="light">
    <x-container>
        <div class="max-w-3xl">
            @if (filled($title))
                @if ($pageTitle !== null)
                    <h1 class="font-serif text-4xl text-navy md:text-5xl">{{ $title }}</h1>
                @else
                    <h2 class="font-serif text-3xl text-navy md:text-4xl">{{ $title }}</h2>
                @endif
            @endif
            @if (filled($section['text'] ?? ''))
                <p class="mt-4 whitespace-pre-line text-lg leading-relaxed">{{ $section['text'] }}</p>
            @endif
            @if ($image !== null)
                <img src="{{ $image }}" alt="{{ $section['alt'] ?? '' }}" loading="lazy" decoding="async" class="mt-6 h-auto max-w-full rounded-lg">
            @endif
            @if (filled($section['buttonHref'] ?? '') && filled($section['buttonLabel'] ?? ''))
                <div class="mt-6">
                    <x-button :href="$section['buttonHref']" variant="primary">{{ $section['buttonLabel'] }}</x-button>
                </div>
            @endif
        </div>
    </x-container>
</section>
