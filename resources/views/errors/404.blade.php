<x-layouts::site title="Sayfa bulunamadı" :noindex="true">
    <x-container class="py-16 md:py-24">
        <div class="mx-auto max-w-2xl rounded-2xl bg-white p-8 shadow-card ring-1 ring-line-cool sm:p-12">
            <h1 class="font-serif text-4xl text-navy sm:text-5xl">Sayfa bulunamadı</h1>
            <p class="mt-5 text-lg text-ink-muted">Aradığınız sayfa taşınmış veya kaldırılmış olabilir.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <x-button :href="route('home', absolute: false)">Ana sayfaya dön</x-button>
                <x-button :href="route('haberler.index', absolute: false)" variant="outline">Haberleri gör</x-button>
            </div>
        </div>
    </x-container>
</x-layouts::site>
