{{--
    Multi-line text field. Same contract as form/input (name, label, required, help, value, error, id);
    rows defaults to 5. Extra attributes go on the <textarea>.
--}}
@props(['name', 'label', 'required' => false, 'help' => null, 'value' => null, 'id' => null, 'error' => null, 'rows' => 5])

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
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if (filled($message)) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class(['mt-2 block min-h-12 w-full rounded-md border border-ink-muted bg-white px-4 py-3 text-base text-ink transition-colors duration-150 placeholder:text-ink-muted not-aria-invalid:hover:border-navy aria-invalid:border-danger aria-invalid:ring-1 aria-invalid:ring-danger disabled:cursor-not-allowed disabled:bg-surface-muted disabled:text-ink-muted']) }}
    >{{ old($name, $value) }}</textarea>
    <x-form.error :id="$id.'-error'" :message="$message" />
</div>
