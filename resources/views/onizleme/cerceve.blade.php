{{--
    Preview frame: shows a preview page in an iframe of a fixed width (375 / 768 / 1024 / 1366 / 1920 px), so
    the media queries answer for that width. When the window is narrower the iframe is scaled down (frame.js).
--}}
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Önizleme çerçevesi {{ $genislik }} | MÜMDER</title>
    @vite(['resources/css/onizleme/yon-a.css', 'resources/js/site.js'])
</head>
<body class="flex h-dvh flex-col bg-surface-muted font-sans text-base text-ink">
    <header class="border-b border-line bg-white">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 px-4 py-2">
            <h1 class="text-base font-semibold text-navy">Önizleme çerçevesi</h1>

            <nav aria-label="Genişlik">
                <ul class="flex flex-wrap items-center gap-1">
                    @foreach ([375, 768, 1024, 1366, 1920] as $width)
                        <li>
                            <a
                                href="{{ route('onizleme.cerceve', ['genislik' => $width, 'yol' => $yol], false) }}"
                                @if ($width === $genislik) aria-current="page" @endif
                                @class([
                                    'inline-flex h-9 min-w-14 items-center justify-center rounded-sm border px-3 text-sm font-medium transition-colors duration-150',
                                    'border-navy bg-navy text-white' => $width === $genislik,
                                    'border-line text-ink hover:bg-surface-muted' => $width !== $genislik,
                                ])
                            >{{ $width }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <a href="{{ $yol }}" class="text-sm text-navy underline underline-offset-2 hover:text-navy-dark">Sayfayı doğrudan aç</a>
        </div>
    </header>

    <div x-data="frame" data-width="{{ $genislik }}" class="flex min-h-0 flex-1 flex-col">
        <p class="px-4 py-1 text-sm text-ink-muted"><span>{{ $genislik }} px</span> · <span x-text="scaleLabel">Ölçek %100</span></p>

        <div x-ref="stage" class="min-h-0 flex-1 overflow-auto">
            <div x-ref="holder" class="mx-auto overflow-hidden border-x border-line bg-white">
                <iframe x-ref="frame" src="{{ $yol }}" width="{{ $genislik }}" height="900" title="Önizleme, {{ $genislik }} px genişlik" class="block border-0 bg-white"></iframe>
            </div>
        </div>
    </div>
</body>
</html>
