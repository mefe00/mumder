<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Önizleme çerçevesi {{ $genislik }}</title>
</head>
<body>
    <h1>Önizleme çerçevesi: {{ $genislik }} px (geçici iskelet)</h1>
    <iframe src="{{ $yol }}" width="{{ $genislik }}" height="900" title="Önizleme {{ $genislik }} px"></iframe>
</body>
</html>
