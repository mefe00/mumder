{{--
    One checkbox. The whole row (box and words) is the click target, at least 44 px high. Same contract as form/input
    (name, label, required, help, error, id); value is what is submitted (default "1"), checked the default state.
    Old input wins after a failed submit: an unchecked box is not submitted, so a flashed form without it means unchecked.
--}}
@props(['name', 'label', 'required' => false, 'help' => null, 'value' => '1', 'checked' => false, 'id' => null, 'error' => null])

@php
    $id = filled($id) ? $id : trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');
    $message = filled($error) ? $error : (isset($errors) ? $errors->first($name) : null);
    $describedBy = trim((filled($help) ? $id.'-help ' : '').(filled($message) ? $id.'-error' : ''));
    $isChecked = session()->hasOldInput() ? filled(old($name)) : (bool) $checked;
@endphp

<div>
    <label for="{{ $id }}" class="flex min-h-11 cursor-pointer items-start gap-3 py-2.5 text-base text-ink">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="checkbox"
            value="{{ $value }}"
            @checked($isChecked)
            @required($required)
            @if (filled($message)) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class(['mt-px size-6 shrink-0 cursor-pointer accent-navy']) }}
        >
        <span>{{ $label }} @if ($required)<span class="text-ink-muted">(zorunlu)</span>@endif</span>
    </label>
    @if (filled($help))
        <x-form.help :id="$id.'-help'" class="mt-0 pl-9">{{ $help }}</x-form.help>
    @endif
    <x-form.error :id="$id.'-error'" :message="$message" class="mt-1 pl-9" />
</div>
