{{--
    Native select (no custom list: it works with every keyboard and screen reader). Same contract as form/input,
    plus options (value => text) and an optional placeholder, the first, empty option ("Seçiniz").
--}}
@props(['name', 'label', 'options', 'required' => false, 'help' => null, 'value' => null, 'id' => null, 'error' => null, 'placeholder' => null])

@php
    $id = filled($id) ? $id : trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');
    $message = filled($error) ? $error : (isset($errors) ? $errors->first($name) : null);
    $describedBy = trim((filled($help) ? $id.'-help ' : '').(filled($message) ? $id.'-error' : ''));
    $selected = (string) old($name, $value);
@endphp

<div>
    <x-form.label :for="$id" :required="$required">{{ $label }}</x-form.label>
    @if (filled($help))
        <x-form.help :id="$id.'-help'">{{ $help }}</x-form.help>
    @endif
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @required($required)
        @if (filled($message)) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['mt-2 block min-h-12 w-full rounded-md border border-ink-muted bg-white px-4 py-3 text-base text-ink transition-colors duration-150 not-aria-invalid:hover:border-navy aria-invalid:border-danger aria-invalid:ring-1 aria-invalid:ring-danger disabled:cursor-not-allowed disabled:bg-surface-muted disabled:text-ink-muted']) }}
    >
        @if (filled($placeholder))
            <option value="" @selected($selected === '')>{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    <x-form.error :id="$id.'-error'" :message="$message" />
</div>
