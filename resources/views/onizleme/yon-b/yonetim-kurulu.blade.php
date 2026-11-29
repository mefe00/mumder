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
        <h1>Önizleme Yön B: Yönetim Kurulu (geçici iskelet)</h1>
        <ul>
            @foreach ($content->boardMembers() as $member)
                <li>{{ $member->person->name }}, {{ $member->role }}</li>
            @endforeach
        </ul>
    </main>
</body>
</html>
