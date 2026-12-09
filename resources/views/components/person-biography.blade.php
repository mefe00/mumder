@props(['id', 'name', 'biography', 'heading' => false])

@php($tag = $heading ? 'h3' : 'p')

<{{ $tag }} {{ $attributes }}>
    @if ($biography !== null)
        <button type="button" data-person-biography aria-controls="{{ $id }}" aria-haspopup="dialog"
            class="cursor-pointer text-start underline decoration-current/45 decoration-2 underline-offset-4 transition-colors hover:decoration-current">
            {{ $name }}
        </button>
    @else
        {{ $name }}
    @endif
</{{ $tag }}>

@if ($biography !== null)
    <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-name" data-surface="light"
        class="person-biography-dialog fixed inset-0 m-auto max-w-2xl overflow-auto overscroll-contain rounded-xl bg-white p-0 text-ink shadow-panel backdrop:bg-navy-deep/75">
        <div class="p-6 md:p-9">
            <div class="mb-6 flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink-muted">Özgeçmiş</p>
                    <h2 id="{{ $id }}-name" class="mt-1 font-serif text-2xl break-words text-navy">{{ $name }}</h2>
                </div>
                <form method="dialog" class="shrink-0">
                    <button type="submit" autofocus class="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-full bg-sky text-navy hover:bg-line-cool" aria-label="Özgeçmişi kapat">
                        <x-icon name="close" class="size-5" />
                    </button>
                </form>
            </div>
            <x-rich-text :html="$biography" />
        </div>
    </dialog>
@endif
