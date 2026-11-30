{{--
    Result of a form: success (a polite status) or danger (an assertive alert). The word of the state, "Başarılı" or
    "Hata", always opens the message, so colour is never the only signal. The site draws no status icons: its icon set
    is limited to menu, arrows, close, play/pause and social media (SPEC §5).

    tone   success | danger (required).
    title  replaces the default "Başarılı" / "Hata".
    The slot is the message.
--}}
@props(['tone', 'title' => null])

@php
    [$role, $box, $heading, $defaultTitle] = match ($tone) {
        'success' => ['status', 'border-success', 'text-success', 'Başarılı'],
        'danger' => ['alert', 'border-danger', 'text-danger', 'Hata'],
        default => throw new \InvalidArgumentException("Unknown alert tone [{$tone}]."),
    };
@endphp

<div role="{{ $role }}" data-tone="{{ $tone }}" {{ $attributes->class(['rounded-md border border-l-8 bg-white px-4 py-3 text-base text-ink', $box]) }}>
    <p class="font-semibold {{ $heading }}">{{ filled($title) ? $title : $defaultTitle }}</p>
    <div class="mt-1">{{ $slot }}</div>
</div>
