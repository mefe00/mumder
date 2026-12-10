@props(['target', 'contents', 'pageTitle' => null])

@php
    $sections = \App\Support\VisualSections::front($target);
    $styles = \App\Support\VisualSections::css($sections);
    $previewMode = request()->routeIs('visual-editor.preview') && request()->query('editor') === '1';
    $labels = \App\Support\VisualSections::labels($target);
@endphp

@if ($styles !== '')
    <style data-visual-styles>{!! $styles !!}</style>
@endif

@foreach ($sections as $section)
    @php
        $id = $section['id'];
        $native = $section['type'] === 'native';
        $hidden = (bool) $section['hidden'];
        $replace = (bool) ($section['replace'] ?? false);
        $source = $native ? $id : ($section['cloneOf'] ?? null);
        $usesOriginal = $source !== null && ! $replace;
        $markup = $contents[$source] ?? '';
        if ($source !== null && ! $native && $usesOriginal) {
            $markup = \App\Support\VisualSections::copyMarkup($markup, $id);
        }
        $empty = $usesOriginal && trim((string) $markup) === '';
    @endphp

    @if ($hidden || $empty)
        @if ($id === 'heading' && $pageTitle !== null)
            <h1 class="sr-only">{{ $pageTitle }}</h1>
        @endif
        @if ($previewMode)
            <div data-visual-section="{{ $id }}" class="border border-dashed border-navy/30 bg-paper px-6 py-4 text-sm text-navy">
                {{ $labels[$id] ?? ($section['title'] ?: 'Yeni bölüm') }}
                {{ $hidden ? '· Gizli' : '· Bu bölümün içeriği boş' }}
            </div>
        @endif
        @continue
    @endif

    @if ($previewMode || ! $native || ! $usesOriginal || filled($section['styles'] ?? []) || filled($section['parts'] ?? []))
        <div data-visual-section="{{ $id }}" class="relative">
            @if ($usesOriginal)
                {!! $markup !!}
            @else
                <x-visual.section-content :section="$section" :page-title="$id === 'heading' ? $pageTitle : null" />
            @endif
        </div>
    @else
        {!! $markup !!}
    @endif
@endforeach
