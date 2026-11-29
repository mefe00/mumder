<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Ön izleme: Yön B</title>
</head>
<body>
    <nav aria-label="Üst menü">
        <ul>
            @foreach ($headerMenu as $node)
                <li>{{ $node->label }}
                    @if ($node->children->isNotEmpty())
                        <ul>
                            @foreach ($node->children as $child)
                                <li>{{ $child->label }}</li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
    <main>
        <h1>Önizleme Yön B: Ana sayfa (geçici iskelet)</h1>

        <h2>Kayan alan</h2>
        <ul>
            @foreach ($content->sliderPosts() as $post)
                <li>{{ $post->title }}</li>
            @endforeach
        </ul>

        <h2>Son haberler</h2>
        <ul>
            @foreach ($content->latestPosts(4) as $post)
                <li>{{ $post->title }}</li>
            @endforeach
        </ul>

        <h2>Sayılarla {{ $general->org_full_name }}</h2>
        <ul>
            @foreach ($content->stats() as $stat)
                <li>@if ($stat['placeholder'])Yer tutucu: @endif{{ $stat['label'] }} {{ $stat['value'] }}{{ $stat['suffix'] }}</li>
            @endforeach
        </ul>

        <h2>Neler sunuyoruz</h2>
        <ul>
            @foreach ($content->services() as $service)
                <li>@if ($service['placeholder'])Yer tutucu: @endif{{ $service['title'] }}</li>
            @endforeach
        </ul>

        @php($president = $content->president())
        <h2>Başkan mesajı</h2>
        <p>@if ($president['placeholder'])Yer tutucu: @endif{{ $president['name'] }}, {{ $president['title'] }}</p>
        <blockquote>{{ $president['quote'] }}</blockquote>

        <h2>Kamu yararı</h2>
        <p>{{ $content->publicBenefitText() }}</p>
    </main>
</body>
</html>
