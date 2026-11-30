{{--
    A set of radio buttons in a <fieldset> whose <legend> is the question. Each row (button and words) is a click
    target at least 44 px high. Same contract as form/input (name, label, required, help, value, error, id), plus
    options (value => text). Errors and hints are tied to the fieldset, which is exposed as a radiogroup.
--}}
@props(['name', 'label', 'options', 'required' => false, 'help' => null, 'value' => null, 'id' => null, 'error' => null])

@php
    $id = filled($id) ? $id : trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $name), '-');
    $message = filled($error) ? $error : (isset($errors) ? $errors->first($name) : null);
    $describedBy = trim((filled($help) ? $id.'-help ' : '').(filled($message) ? $id.'-error' : ''));
    $selected = (string) old($name, $value);
@endphp

<fieldset
    role="radiogroup"
    @if ($required) aria-required="true" @endif
    @if (filled($message)) aria-invalid="true" @endif
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->class(['min-w-0']) }}
>
    <x-form.label as="legend" :required="$required">{{ $label }}</x-form.label>
    @if (filled($help))
        <x-form.help :id="$id.'-help'">{{ $help }}</x-form.help>
    @endif
    <div class="mt-1">
        @foreach ($options as $optionValue => $optionLabel)
            @php($optionId = $id.'-'.trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $optionValue), '-'))
            <label for="{{ $optionId }}" class="flex min-h-11 cursor-pointer items-start gap-3 py-2.5 text-base text-ink">
                <input
                    id="{{ $optionId }}"
                    name="{{ $name }}"
                    type="radio"
                    value="{{ $optionValue }}"
                    @checked($selected === (string) $optionValue)
                    @required($required)
                    class="mt-px size-6 shrink-0 cursor-pointer accent-navy"
                >
                <span>{{ $optionLabel }}</span>
            </label>
        @endforeach
    </div>
    <x-form.error :id="$id.'-error'" :message="$message" />
</fieldset>
