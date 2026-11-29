{{-- Content column: at most 1200 px wide, 16 px side padding on mobile and 24 px from 768 px. Extra classes are merged. --}}
<div {{ $attributes->class(['mx-auto max-w-(--container-content) px-4 md:px-6']) }}>
    {{ $slot }}
</div>
