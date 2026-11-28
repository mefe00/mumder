<?php

use App\Support\SafeUrl;

it('allows http, https, mailto and tel only', fn (string $in, ?string $out) => expect(SafeUrl::clean($in))->toBe($out))
    ->with([
        ['https://a.co/b', 'https://a.co/b'],
        ['tel:+902120000000', 'tel:+902120000000'],
        ['mailto:a@b.co', 'mailto:a@b.co'],
        ['javascript:alert(1)', null],
        ['JaVaScRiPt:alert(1)', null],
        ['data:text/html;base64,AAAA', null],
        ['//evil.com', null],
        ['/medya/haberler', null],
        ['ftp://x', null],
        ['', null],
    ]);

it('allows site-relative paths when asked', function () {
    expect(SafeUrl::clean('/medya/haberler', allowRelative: true))->toBe('/medya/haberler');
    expect(SafeUrl::clean('//evil.com', allowRelative: true))->toBeNull();
    expect(SafeUrl::clean('/\\evil.com', allowRelative: true))->toBeNull();
    expect(SafeUrl::clean('medya', allowRelative: true))->toBeNull();
});

it('rejects control characters and null', function () {
    expect(SafeUrl::clean(null))->toBeNull();
    expect(SafeUrl::clean("https://a.co/\n<script>"))->toBeNull();
    expect(SafeUrl::clean("java\tscript:alert(1)"))->toBeNull();
});

it('trims surrounding whitespace', fn () => expect(SafeUrl::clean('  https://a.co  '))->toBe('https://a.co'));
