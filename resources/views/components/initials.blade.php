{{--
    The initials of a person's name, as plain text: first letter of the first and the last word; words that end in "."
    ("Av.", "Dr.") are titles and are skipped. Turkish capitals: i becomes İ and ı becomes I (mb_strtoupper alone gives I for
    both). The one place where this rule lives; <x-person-card> and <x-quote> put it in their own round or square frame.
--}}
@props(['name'])

@php
    $words = collect(preg_split('/\s+/u', trim($name)))
        ->filter(fn ($word) => $word !== '' && ! str_ends_with($word, '.'))
        ->values();

    $letters = $words->count() > 1
        ? mb_substr($words->first(), 0, 1).mb_substr($words->last(), 0, 1)
        : mb_substr((string) $words->first(), 0, 1);
@endphp
{{ mb_strtoupper(str_replace(['i', 'ı'], ['İ', 'I'], $letters)) }}