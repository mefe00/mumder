@props(['page', 'type'])

@php
    $form = new \App\Forms\PublicApplication($type);
    $closed = $form->closedMessage();
@endphp
<section id="basvuru-formu" aria-labelledby="basvuru-basligi" {{ $attributes->class(['scroll-mt-28 rounded-xl bg-sky p-5 md:p-10']) }}>
    <h2 id="basvuru-basligi" class="mt-4 font-serif text-2xl text-navy">{{ $type->getLabel() }}</h2>

    @if (request()->routeIs('preview', 'visual-editor.preview'))
        <p class="mt-4 text-ink-muted">Önizlemede başvuru gönderimi kapalıdır.</p>
    @elseif (session('application_received') === $page->id)
        <x-alert tone="success" title="Gönderiminiz alındı" class="mt-6">
            Teşekkür ederiz. İlgili ekibimiz gönderiminizi inceleyecek.
        </x-alert>
    @elseif ($closed !== null)
        <p class="mt-4 text-ink-muted">{{ $closed }}</p>
    @else
        @if ($form->period !== null)
            <p class="mt-3 text-ink-muted">{{ $form->period->title }} · Son başvuru {{ $form->period->closes_at->format('d.m.Y H:i') }}</p>
        @endif
        @if ($errors->any())
            <x-alert tone="danger" title="Formu kontrol edin" class="mt-6">
                {{ $errors->first('form') ?: 'İşaretlenen alanları düzeltip tekrar gönderin. Varsa özel bilgileri ve belgeleri yeniden ekleyin.' }}
            </x-alert>
        @endif
        <form method="POST" action="{{ route('applications.store', $page) }}" @if ($type === \App\Enums\PageFormType::Scholarship) enctype="multipart/form-data" @endif class="mt-6 space-y-6">
            @csrf
            <input type="hidden" name="submission_token" value="{{ $form->token($page, session()->getId()) }}">
            <div hidden>
                <label>Web sitesi <input type="text" name="company_website" tabindex="-1" autocomplete="off"></label>
            </div>

            @include(match ($type) {
                \App\Enums\PageFormType::Contact, \App\Enums\PageFormType::Donation => 'pages.page.partials.application-message',
                default => 'pages.page.partials.application-person',
            })

            <div class="rounded-lg border border-line-cool bg-white p-4 md:p-6">
                <details class="mb-3">
                    <summary class="cursor-pointer font-semibold text-navy underline underline-offset-4">KVKK aydınlatma metni</summary>
                    <div class="mt-4">
                        <x-rich-text :html="$form->notice->body" />
                    </div>
                </details>
                <x-form.checkbox name="notice_read" label="KVKK aydınlatma metnini okudum." required />
            </div>

            <x-button type="submit">{{ $type === \App\Enums\PageFormType::Contact ? 'Mesajı gönder' : 'Gönder' }}</x-button>
        </form>
    @endif
</section>
