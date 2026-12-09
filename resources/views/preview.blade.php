<x-layouts::site :title="$title">
    <x-container class="py-12 md:py-20">
        <h1 class="font-serif text-4xl text-navy">{{ $title }}</h1>
        <x-rich-text :html="$body" class="mt-8" />
    </x-container>
</x-layouts::site>
