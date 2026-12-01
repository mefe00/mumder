{{--
    Empty state of a list on a fixed page: a quiet sky card with a short text and one link, never a bare gap.
    Variables: $message (what is missing, in a sentence), $linkUrl, $linkLabel.
--}}
<div data-empty class="rounded-xl bg-sky p-8 md:p-10">
    <span aria-hidden="true" class="title-bar"></span>
    <p class="mt-4 max-w-xl font-serif text-xl text-navy">{{ $message }}</p>
    <div class="mt-6">
        <x-button :href="$linkUrl" variant="outline">{{ $linkLabel }}</x-button>
    </div>
</div>
