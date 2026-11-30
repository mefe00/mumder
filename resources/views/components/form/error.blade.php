{{--
    Error text right under its field. It starts with the word "Hata:", so the red colour is never the only signal.
    The field points at it with aria-describedby: give it the id "{field id}-error". Prints nothing without a message.
--}}
@props(['id', 'message' => null])

@if (filled($message))
    <p id="{{ $id }}" {{ $attributes->class(['mt-2 text-sm text-danger']) }}><span class="font-semibold">Hata:</span> {{ $message }}</p>
@endif
