{{-- Temporary preview page; replaced by the real site templates in phase 5. --}}
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Önizleme: {{ $title }}</title>
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; line-height: 1.6; color: #1f2937; }
        .preview-ribbon { background: #f59e0b; color: #111827; padding: .5rem 1rem; font-weight: 600; text-align: center; }
        main { max-width: 48rem; margin: 2rem auto; padding: 0 1rem; }
    </style>
</head>
<body>
    <div class="preview-ribbon">Önizleme: bu sayfa henüz yayında değil</div>
    <main>
        <h1>{{ $title }}</h1>
        <article>{!! $body !!}</article>
    </main>
</body>
</html>
