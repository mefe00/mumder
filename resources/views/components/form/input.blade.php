{{--
    One-line text field (text, email, tel, url, number, password ...) with its visible label, optional hint and error.

    name      field name; also the source of the id when no id is given.
    label     visible name (a placeholder never replaces it).
    required  adds "(zorunlu)" to the label and the required attribute.
    help      hint under the label.
    value     default value; old($name) wins after a failed submit. Never echoed for type="password".
    error     message to show; without it the error comes from $errors->first($name).

    Extra attributes (autocomplete, inputmode, maxlength, class ...) go on the <input>. 48 px high, 16 px text (iOS does not zoom).
--}}
@props(['name', 'label', 'type' => 'text', 'required' => false, 'help' => null, 'value' => null, 'id' => null, 'error' => null])

@php
    $id = filled($id) ? $id : trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');
    $message = filled($error) ? $error : (isset($errors) ? $errors->first($name) : null);
    $describedBy = trim((filled($help) ? $id.'-help ' : '').(filled($message) ? $id.'-error' : ''));
@endphp

<div>
    <x-form.label :for="$id" :required="$required">{{ $label }}</x-form.label>
    @if (filled($help))
        <x-form.help :id="$id.'-help'">{{ $help }}</x-form.help>
    @endif
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @required($required)
        @if (filled($message)) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['mt-2 block min-h-12 w-full rounded-md border border-ink-muted bg-white px-4 py-3 text-base text-ink transition-colors duration-150 placeholder:text-ink-muted not-aria-invalid:hover:border-navy aria-invalid:border-danger aria-invalid:ring-1 aria-invalid:ring-danger disabled:cursor-not-allowed disabled:bg-surface-muted disabled:text-ink-muted']) }}
    >
    <x-form.error :id="$id.'-error'" :message="$message" />
</div>
