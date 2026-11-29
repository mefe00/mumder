{{--
    Social media links: only accounts with a valid http(s) address, inline SVG icons with an aria-label.
    A value that is still a placeholder is not shown at all. NSosyal has no icon: its name is the label.
--}}
@php
    $icons = [
        'instagram' => ['Instagram', '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.25" fill="currentColor"/>'],
        'facebook' => ['Facebook', '<path fill="currentColor" d="M13.5 21v-8h2.7l.4-3.2h-3.1V7.8c0-.9.3-1.5 1.6-1.5h1.7V3.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4.1 1.5-4.1 4.2v2.3H7.5V13h2.8v8z"/>'],
        'linkedin' => ['LinkedIn', '<path fill="currentColor" d="M6.5 9.5h-3V20h3zM5 4.5a1.8 1.8 0 1 0 0 3.6 1.8 1.8 0 0 0 0-3.6zM20.5 20h-3v-5.6c0-1.5-.6-2.4-1.9-2.4-1 0-1.7.7-1.9 1.4-.1.2-.1.6-.1.9V20h-3s.1-9.1 0-10.5h3V11c.4-.7 1.2-1.7 3-1.7 2.2 0 3.9 1.5 3.9 4.6z"/>'],
        'x' => ['X', '<path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>'],
        'youtube' => ['YouTube', '<path fill="currentColor" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.7 2 12 2 12s0 3.3.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.7 19 12 19 12 19s6.3 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8C22 15.3 22 12 22 12s0-3.3-.4-4.8zM10 15V9l5.2 3z"/>'],
        'nsosyal' => ['NSosyal', null],
    ];

    $links = collect($icons)
        ->map(fn ($icon, $key) => ['label' => $icon[0], 'svg' => $icon[1], 'url' => $social->{$key}])
        ->filter(fn ($link) => preg_match('/^https?:\/\/\S+$/i', (string) $link['url']) === 1);

    $itemClass = 'inline-flex h-9 min-w-9 items-center justify-center rounded-sm px-2 text-sm font-medium text-navy-tint transition-colors duration-150 hover:bg-navy hover:text-white';
@endphp

@if ($links->isNotEmpty())
    <ul class="flex flex-wrap items-center gap-1">
        @foreach ($links as $link)
            <li>
                <a href="{{ $link['url'] }}" aria-label="{{ $link['label'] }}" class="{{ $itemClass }}">
                    @if ($link['svg'])
                        <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" class="size-5">{!! $link['svg'] !!}</svg>
                    @else
                        {{ $link['label'] }}
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
