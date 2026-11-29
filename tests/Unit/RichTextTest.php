<?php

use App\Support\RichText;

it('keeps Filament RichEditor formatting', function () {
    $html = '<h2>Başlık</h2><p><strong>Kalın</strong> <em>eğik</em> <a href="https://mumder.org.tr">bağlantı</a></p><ul><li>bir</li></ul>';
    expect(RichText::clean($html))->toBe($html);
});

it('keeps Turkish letters as literal UTF-8', function () {
    $html = '<p>İstanbul ışık ğüşöç ŞÖĞÜÇ</p>';
    expect(RichText::clean($html))->toBe($html);
});

it('drops scripts, handlers and javascript links', function () {
    expect(RichText::clean('<p onclick="x()">a</p><script>x()</script><a href="javascript:alert(1)">b</a>'))
        ->toBe('<p>a</p><a>b</a>');
});

it('adds rel to new-tab links', function () {
    expect(RichText::clean('<a href="https://x.co" target="_blank">x</a>'))
        ->toBe('<a href="https://x.co" target="_blank" rel="noopener noreferrer">x</a>');
});

it('accepts mailto and tel links', function () {
    $html = '<p><a href="mailto:a@b.co">m</a><a href="tel:+902120000000">t</a></p>';
    // The sanitizer encodes '@' and '+' as numeric entities; browsers decode them back.
    expect(html_entity_decode(RichText::clean($html)))->toBe($html);
});

it('only keeps target=_blank', function () {
    expect(RichText::clean('<a href="https://x.co" target="_top">x</a>'))->toBe('<a href="https://x.co">x</a>');
});

it('returns an empty string for null', fn () => expect(RichText::clean(null))->toBe(''));

it('drops disallowed elements but keeps their text', function () {
    expect(RichText::clean('<p>a<img src="x" onerror="y()"><iframe src="https://x.co"></iframe></p>'))->toBe('<p>a</p>');
});

it('does not truncate large bodies', function () {
    $html = str_repeat('<p>Şişli ığdır çalışma İstanbul güneş</p>', 1500);
    expect(strlen($html))->toBeGreaterThan(50_000)
        ->and(RichText::clean($html))->toBe($html);
});

it('keeps subscript and superscript', function () {
    $html = '<p>H<sub>2</sub>O, m<sup>2</sup></p>';
    expect(RichText::clean($html))->toBe($html);
});

it('unwraps non-allowed wrappers and keeps their text', function () {
    expect(RichText::clean('<div>a</div><span>b</span>'))->toBe('a b')
        ->and(RichText::clean('<section><font color="red">c</font> <center>d</center></section>'))->toBe('c d')
        ->and(RichText::clean('<article><p>e</p></article>'))->toBe('<p>e</p>');
});

it('demotes h1 to h2', function () {
    expect(RichText::clean('<h1>x</h1>'))->toBe('<h2>x</h2>')
        ->and(RichText::clean('<H1 class="a">y</H1>'))->toBe('<h2>y</h2>');
});

it('removes dangerous elements together with their content', function () {
    $clean = RichText::clean('<p>a</p><script>alert(1)</script><style>p{x:y}</style><iframe>zzz</iframe><object>ooo</object><embed><svg><title>svgt</title></svg>');

    expect($clean)->toBe('<p>a</p>');
});

it('keeps words apart when unwrapping block elements', function (string $tag) {
    expect(strip_tags(RichText::clean("<{$tag}>a</{$tag}><{$tag}>b</{$tag}>")))->toMatch('/a\s+b/');
})->with(['div', 'section', 'article', 'header', 'footer', 'aside', 'figure', 'figcaption', 'address', 'center', 'dt', 'dd', 'h5', 'h6']);

it('does not add whitespace around inline elements', function () {
    expect(RichText::clean('<p>ab<span>cd</span>ef</p>'))->toBe('<p>abcdef</p>');
});
