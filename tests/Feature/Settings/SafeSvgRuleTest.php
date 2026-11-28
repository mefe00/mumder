<?php

use App\Rules\SafeSvg;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

function svgPasses(string $content): bool
{
    $file = UploadedFile::fake()->createWithContent('logo.svg', $content);

    return Validator::make(['logo' => $file], ['logo' => [new SafeSvg]])->passes();
}

const CLEAN_SVG = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10"><defs><linearGradient id="g"/></defs><rect width="10" height="10" fill="url(#g)"/><use xlink:href="#g"/></svg>';

it('accepts a clean SVG', function () {
    expect(svgPasses(CLEAN_SVG))->toBeTrue();
});

it('rejects an SVG with a script element', function () {
    expect(svgPasses('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'))->toBeFalse();
});

it('rejects an SVG with an event handler attribute', function () {
    expect(svgPasses('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect/></svg>'))->toBeFalse()
        ->and(svgPasses('<svg xmlns="http://www.w3.org/2000/svg"><rect onclick="x()"/></svg>'))->toBeFalse();
});

it('rejects javascript: URLs, foreignObject and external references', function () {
    $ns = 'xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"';

    expect(svgPasses("<svg {$ns}><a xlink:href=\"javascript:alert(1)\"><rect/></a></svg>"))->toBeFalse()
        ->and(svgPasses("<svg {$ns}><a href=\" JaVa\tscript:alert(1)\"><rect/></a></svg>"))->toBeFalse()
        ->and(svgPasses("<svg {$ns}><foreignObject><div/></foreignObject></svg>"))->toBeFalse()
        ->and(svgPasses("<svg {$ns}><image href=\"https://evil.test/x.png\"/></svg>"))->toBeFalse()
        ->and(svgPasses("<svg {$ns}><image xlink:href=\"data:image/png;base64,AAAA\"/></svg>"))->toBeFalse()
        ->and(svgPasses("<svg {$ns}><style>@import url(https://evil.test/a.css);</style></svg>"))->toBeFalse();
});

it('rejects entity declarations, malformed XML and non-SVG roots', function () {
    expect(svgPasses('<!DOCTYPE svg [<!ENTITY a "b">]><svg xmlns="http://www.w3.org/2000/svg"/>'))->toBeFalse()
        ->and(svgPasses('<svg xmlns="http://www.w3.org/2000/svg"><rect></svg>'))->toBeFalse()
        ->and(svgPasses('<html><body/></html>'))->toBeFalse();
});

it('leaves non-SVG files to the other upload rules', function () {
    $png = UploadedFile::fake()->image('logo.png');

    expect(Validator::make(['logo' => $png], ['logo' => [new SafeSvg]])->passes())->toBeTrue();
});

it('rejects an entity-hidden script in a UTF-16 SVG with a byte order mark', function () {
    $svg = '<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE svg [<!ENTITY x "&lt;script xmlns=\'http://www.w3.org/2000/svg\'&gt;alert(1)&lt;/script&gt;">]>'
        .'<svg xmlns="http://www.w3.org/2000/svg">&x;</svg>';

    expect(svgPasses("\xFF\xFE".mb_convert_encoding($svg, 'UTF-16LE', 'UTF-8')))->toBeFalse()
        ->and(svgPasses("\xFE\xFF".mb_convert_encoding($svg, 'UTF-16BE', 'UTF-8')))->toBeFalse();
});

it('rejects any DOCTYPE, internal or external', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>';

    expect(svgPasses('<!DOCTYPE svg [<!ENTITY a "b">]>'.$svg))->toBeFalse()
        ->and(svgPasses('<!DOCTYPE svg SYSTEM "file:///etc/passwd">'.$svg))->toBeFalse()
        ->and(svgPasses('<!DOCTYPE svg SYSTEM "http://evil.test/x.dtd">'.$svg))->toBeFalse()
        ->and(svgPasses('<!DOCTYPE svg>'.$svg))->toBeFalse();
});

it('accepts a clean UTF-8 SVG with and without the XML declaration', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><title>Logo ğüşiöç</title><rect width="1" height="1"/></svg>';

    expect(svgPasses($svg))->toBeTrue()
        ->and(svgPasses('<?xml version="1.0" encoding="UTF-8"?>'.$svg))->toBeTrue();
});

it('rejects CSS escapes in style elements and style attributes', function () {
    $ns = 'xmlns="http://www.w3.org/2000/svg"';

    expect(svgPasses("<svg {$ns}><style>@\\69mport 'https://evil.test/a.css';</style></svg>"))->toBeFalse()
        ->and(svgPasses("<svg {$ns}><rect style=\"fill:\\75rl(https://evil.test/a.png)\"/></svg>"))->toBeFalse()
        ->and(svgPasses("<svg {$ns}><style>rect { fill: #fff; }</style><rect style=\"fill:#000\"/></svg>"))->toBeTrue();
});

it('accepts an Illustrator-style SVG 1.1 file with the standard public DOCTYPE', function () {
    $svg = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
        .'<!-- Generator: Adobe Illustrator 28.0.0, SVG Export Plug-In -->'."\n"
        .'<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">'."\n"
        .'<svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><path d="M0 0h10v10z"/></svg>';

    expect(svgPasses($svg))->toBeTrue();

    foreach (['-//W3C//DTD SVG 1.0//EN', '-//W3C//DTD SVG 1.1 Basic//EN', '-//W3C//DTD SVG 1.1 Tiny//EN'] as $publicId) {
        expect(svgPasses("<!DOCTYPE svg PUBLIC \"{$publicId}\" \"http://example.test/x.dtd\"><svg xmlns=\"http://www.w3.org/2000/svg\"/>"))->toBeTrue();
    }
});

it('rejects the standard DOCTYPE with an internal subset or an unknown public id', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg">&x;</svg>';
    $public = '<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd"';

    expect(svgPasses($public.' [ <!ENTITY x "<script>alert(1)</script>"> ]>'.$svg))->toBeFalse()
        ->and(svgPasses('<!DOCTYPE svg PUBLIC "-//EVIL//DTD//EN" "http://evil.test/x.dtd"><svg xmlns="http://www.w3.org/2000/svg"/>'))->toBeFalse()
        ->and(svgPasses('<!DOCTYPE html PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://x.test/x.dtd"><svg xmlns="http://www.w3.org/2000/svg"/>'))->toBeFalse();
});

it('still rejects a UTF-16 SVG that uses the standard DOCTYPE', function () {
    $svg = '<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd"><svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>';

    expect(svgPasses("\xFF\xFE".mb_convert_encoding($svg, 'UTF-16LE', 'UTF-8')))->toBeFalse();
});
