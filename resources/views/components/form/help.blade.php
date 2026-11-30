{{-- Hint under a field's label. The field points at it with aria-describedby, so give it the id "{field id}-help". --}}
@props(['id'])

<p id="{{ $id }}" {{ $attributes->class(['mt-1 text-sm text-ink-muted']) }}>{{ $slot }}</p>
