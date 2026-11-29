<?php

use App\Import\Legacy\LegacyHtml;
use App\Support\RichText;

it('returns null for empty input', function (?string $html) {
    expect(LegacyHtml::toRichText($html))->toBeNull();
})->with([null, '', '   ', '<p>&nbsp;</p>', '<div> </div>']);

it('turns a div without block children into a paragraph', function () {
    expect(LegacyHtml::toRichText('<div>a</div><div>b</div>'))->toBe('<p>a</p><p>b</p>');
});

it('turns h5 and h6 into h4', function () {
    expect(LegacyHtml::toRichText('<h5>x</h5><h6>y</h6>'))->toBe('<h4>x</h4><h4>y</h4>');
});

it('keeps the paragraphs inside a div', function () {
    $result = LegacyHtml::toRichText('<div><p>a</p></div>');

    expect($result)->toContain('<p>a</p>')
        ->and($result)->not->toContain('<div');
});

it('converts nested divs from the inside out', function () {
    expect(LegacyHtml::toRichText('<div><div>a</div><div>b</div></div>'))->toBe('<p>a</p><p>b</p>');
});

it('normalizes non-breaking spaces', function () {
    expect(LegacyHtml::toRichText('<p>a&nbsp;b'."\u{00A0}".'c</p>'))->toBe('<p>a b c</p>');
});

it('sanitizes through RichText', function () {
    $result = LegacyHtml::toRichText('<p onclick="x()">a</p><script>alert(1)</script><a href="javascript:alert(1)">l</a>');

    expect($result)->not->toContain('script')
        ->and($result)->not->toContain('onclick')
        ->and($result)->not->toContain('javascript');
});

it('keeps a text that has no markup', function () {
    expect(LegacyHtml::toRichText('Sadece metin'))->toBe('Sadece metin');
});

it('cuts plain text at a word boundary within the limit', function () {
    $text = LegacyHtml::plainText(str_repeat('kelime ', 100), 300);

    expect(mb_strlen((string) $text))->toBeLessThanOrEqual(300)
        ->and($text)->toEndWith('…')
        ->and($text)->not->toContain('kelim…')
        ->and(mb_substr((string) $text, -7))->toBe('kelime…');
});

it('returns short plain text unchanged and strips tags and extra whitespace', function () {
    expect(LegacyHtml::plainText("<p>Merhaba   <b>dünya</b></p>\n<p>iki&nbsp;satır &amp; daha</p>", 300))
        ->toBe('Merhaba dünya iki satır & daha');
});

it('does not glue words across block tags', function () {
    expect(LegacyHtml::plainText('<p>bir</p><p>iki</p>', 300))->toBe('bir iki');
});

it('returns null plain text for empty input', function (?string $html) {
    expect(LegacyHtml::plainText($html, 300))->toBeNull();
})->with([null, '', '<p> </p>']);

it('cuts a single very long word hard', function () {
    $text = LegacyHtml::plainText(str_repeat('ş', 50), 10);

    expect(mb_strlen((string) $text))->toBe(10)
        ->and($text)->toEndWith('…');
});

it('detects text lost in cleaning', function () {
    $before = '<p>a <script>x</script></p>';

    expect(LegacyHtml::textLost($before, RichText::clean($before)))->toBeTrue();
});

it('does not flag a pure markup change as lost text', function (string $before) {
    expect(LegacyHtml::textLost($before, LegacyHtml::toRichText($before)))->toBeFalse();
})->with([
    'div to p' => '<div>a</div><div>b</div>',
    'heading level' => '<h5>x</h5>',
    'nbsp' => '<p>a&nbsp;b</p>',
    'whitespace' => "<p>a\n\n   b</p>",
    'entities' => '<p>a &amp; b</p>',
]);

it('handles null on either side of textLost', function () {
    expect(LegacyHtml::textLost(null, null))->toBeFalse()
        ->and(LegacyHtml::textLost('<p>a</p>', null))->toBeTrue();
});
