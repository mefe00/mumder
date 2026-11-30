<?php

/**
 * SPEC §5 bans, enforced on every source file of the front end and on the compiled stylesheet: no forbidden blue,
 * emoji, extra font, scroll reveal, loader, background picture or arbitrary value, and only the CSP build
 * of Alpine.
 *
 * The scan reads whole files, not lines, so a tag split over several lines (<video\n autoplay>) is still caught.
 * Every pattern also has a "catches a bad example" test next to it: a ban that cannot fail is no ban.
 */

/**
 * Line numbers (1-based) of every match of the pattern in the text.
 *
 * @return list<int>
 */
function matchLines(string $text, string $pattern): array
{
    if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE) === 0) {
        return [];
    }

    return array_map(fn (array $match): int => substr_count($text, "\n", 0, $match[1]) + 1, $matches[0]);
}

/**
 * The home page design directions are experiments (local previews); the chosen one is moved into the real
 * components later, and those are scanned. Hence these two folders are left out.
 */
function isPreviewDirection(string $path): bool
{
    return str_starts_with($path, 'views/onizleme/ana-sayfa/') || str_starts_with($path, 'css/onizleme/');
}

/**
 * "path:line" of every match in the front-end sources.
 *
 * @param  list<string>  $directories  directories of resources/ to read
 * @param  string  $under  only files whose path (relative to resources/) starts with this
 * @return list<string>
 */
function scanFor(string $pattern, array $directories = ['views', 'css', 'js'], string $under = ''): array
{
    $hits = [];

    foreach ($directories as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path($directory), FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = str_replace(resource_path().'/', '', $file->getPathname());

            if (! $file->isFile() || ! str_starts_with($path, $under) || isPreviewDirection($path)) {
                continue;
            }

            foreach (matchLines((string) file_get_contents($file->getPathname()), $pattern) as $line) {
                $hits[] = $path.':'.$line;
            }
        }
    }

    return $hits;
}

const BAN_BLUE = '/#1565c0|rgb\(\s*21\s*,\s*101\s*,\s*192\s*\)/i';

// Emoji and pictograph blocks: U+1F000-1FAFF, misc symbols and dingbats, technical symbols (U+2300, clocks, play and
// pause buttons), arrows and stars (U+2B00), variation selector 16 and the zero-width joiner of emoji sequences.
const BAN_EMOJI = '/[\x{1F000}-\x{1FAFF}\x{2300}-\x{23FF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u';

const BAN_FONT_NAMES = '/Poppins|Playfair|Segoe UI|Outfit|Orbitron|Caveat|Georgia|Instrument Sans|fonts\.bunny|fonts\.googleapis/i';

const BAN_MOTION = '/IntersectionObserver|data-aos|@keyframes|(?<![\w-])animate-|preloader|particles|<video\b[^>]*\bautoplay/is';

// A background picture: this is where a "network" pattern or a stock texture would come in. (Gradients are allowed since
// 2026-11-30: the slider darkens its picture with one, for the white headline.)
const BAN_BACKGROUND = '/(?<![\w-])(?:[a-z0-9-]+:)*bg-\[url/i';

// A utility with an arbitrary value (p-[13px], bg-[#1a1a1a], text-[15px], font-[Georgia]). Variants such as
// max-[23rem]:, nth-[4n+1]: and in-data-[surface=dark]: end in a colon and are allowed: they are conditions, not values.
const BAN_ARBITRARY_VALUE = '/(?<![\w-])(?:[a-z0-9-]+:|[a-z0-9-]+-\[[^\]\s]+\]:)*-?[a-z][a-z0-9-]*-\[[^\]\s]+\](?![:\w-])/i';

// Transitions are 150 or 200 ms; anything else (duration-300, duration-[2s]) is out.
const BAN_DURATION = '/(?<![\w-])(?:[a-z0-9-]+:)*duration-(?!150(?![\w-])|200(?![\w-]))/';

const BAN_ALPINE_FULL = "/from\\s+'alpinejs'/";

// A danger or success utility class: text-danger, border-success, ring-danger/40, focus:border-danger ...
const BAN_STATUS_COLOUR = '/(?<![\w-])(?:[a-z-]+:)*(?:bg|text|border|ring|outline|fill|stroke|accent|decoration|divide|from|via|to|caret|shadow)-(?:danger|success)(?![\w-])/';

const BAN_INLINE_STYLE = '/\sstyle\s*=/i';

/**
 * Font families named by @font-face blocks, --font-* theme variables and font-family declarations.
 *
 * @return list<string>
 */
function declaredFontFamilies(string $css): array
{
    $families = [];

    preg_match_all('/@font-face\s*\{[^}]*?font-family\s*:\s*([^;}]+)/i', $css, $faces);
    preg_match_all('/(?<![\w-])font-family\s*:\s*([^;}]+)/i', $css, $declarations);
    preg_match_all('/--font-([a-z0-9-]+)\s*:\s*([^;}]+)/i', $css, $variables, PREG_SET_ORDER);

    $lists = [...$faces[1], ...$declarations[1]];

    foreach ($variables as [, $name, $value]) {
        // --font-sans--font-feature-settings is a feature setting, not a family list.
        if (! str_contains($name, '--')) {
            $lists[] = $value;
        }
    }

    foreach ($lists as $list) {
        foreach (explode(',', $list) as $family) {
            $family = trim($family, " \t\n\r'\"");

            if ($family !== '') {
                $families[] = $family;
            }
        }
    }

    return array_values(array_unique($families));
}

/**
 * Families that are not Inter, Source Serif 4 or a generic fallback.
 *
 * @return list<string>
 */
function foreignFontFamilies(string $css): array
{
    $allowed = ['Inter', 'Source Serif 4', 'ui-sans-serif', 'system-ui', 'sans-serif', 'ui-serif', 'serif', 'initial', 'inherit'];

    return array_values(array_diff(declaredFontFamilies($css), $allowed));
}

/** Path of the compiled stylesheet, found through the Vite manifest (CI builds before it tests). */
function compiledCss(): string
{
    $manifest = public_path('build/manifest.json');

    if (! is_file($manifest)) {
        throw new RuntimeException('public/build/manifest.json is missing: run "npm run build" first.');
    }

    $file = json_decode((string) file_get_contents($manifest), true)['resources/css/app.css']['file'] ?? null;

    if ($file === null || ! is_file(public_path('build/'.$file))) {
        throw new RuntimeException('The manifest has no compiled resources/css/app.css: run "npm run build" first.');
    }

    return (string) file_get_contents(public_path('build/'.$file));
}

it('never uses the banned blue', fn () => expect(scanFor(BAN_BLUE))->toBe([]));

it('contains no emoji', fn () => expect(scanFor(BAN_EMOJI))->toBe([]));

it('catches emoji, pictograph, arrow-symbol and joiner characters', function (string $bad) {
    expect(matchLines("a\nb {$bad}", BAN_EMOJI))->toBe([2]);
})->with([
    'emoji' => ["\u{1F600}"],
    'pause button' => ["\u{23F8}"],
    'hourglass' => ["\u{231B}"],
    'check mark' => ["\u{2705}"],
    'big star' => ["\u{2B50}"],
    'arrow symbol' => ["\u{2B06}"],
    'zero-width joiner' => ["\u{200D}"],
    'variation selector' => ["\u{FE0F}"],
]);

it('uses only the two font families in the sources', fn () => expect(scanFor(BAN_FONT_NAMES))->toBe([]));

it('names only Inter and Source Serif 4 in @font-face rules and --font-* variables', function () {
    $css = '';

    foreach (new DirectoryIterator(resource_path('css')) as $file) {
        $css .= $file->isFile() && $file->getExtension() === 'css' ? (string) file_get_contents($file->getPathname())."\n" : '';
    }

    expect(declaredFontFamilies($css))->toContain('Inter', 'Source Serif 4')
        ->and(foreignFontFamilies($css))->toBe([]);
});

it('catches a third font family', function (string $css) {
    expect(foreignFontFamilies($css))->toBe(['Roboto']);
})->with([
    'font-face' => ["@font-face { font-family: 'Roboto'; src: url(a.woff2); }"],
    'theme variable' => ["@theme { --font-sans: 'Inter', 'Roboto', sans-serif; }"],
    'declaration' => ['body { font-family: Roboto, sans-serif; }'],
]);

it('does not mistake a font feature setting for a family', function () {
    expect(foreignFontFamilies('@theme { --font-sans: "Inter", sans-serif; --font-sans--font-feature-settings: "cv05"; }'))->toBe([]);
});

it('has no scroll reveal, loader or intro video', fn () => expect(scanFor(BAN_MOTION))->toBe([]));

it('catches an autoplay video even when the tag spans several lines', function (string $bad) {
    expect(matchLines("<p>x</p>\n{$bad}", BAN_MOTION))->not->toBe([]);
})->with([
    'one line' => ['<video autoplay muted></video>'],
    'several lines' => ["<video\n    class=\"w-full\"\n    autoplay\n    muted\n></video>"],
    'keyframes' => ['@keyframes spin { to { rotate: 1turn } }'],
    'animate class' => ['<div class="animate-pulse"></div>'],
]);

it('has no background picture or generated pattern', fn () => expect(scanFor(BAN_BACKGROUND))->toBe([]));

it('catches background pictures', function (string $bad) {
    expect(matchLines("<div class=\"x\n  {$bad}\">", BAN_BACKGROUND))->toBe([2]);
})->with([
    'url' => ['bg-[url(/a.svg)]'],
    'variant url' => ['md:bg-[url(/a.svg)]'],
]);

it('lets the plain background colours and gradients through', function () {
    expect(matchLines('class="bg-navy bg-white hover:bg-navy-dark bg-surface-muted bg-navy-tint bg-linear-to-t from-navy-dark/85 to-transparent"', BAN_BACKGROUND))->toBe([]);
});

it('uses no arbitrary value in a utility class', fn () => expect(scanFor(BAN_ARBITRARY_VALUE, ['views']))->toBe([]));

it('catches arbitrary values and lets variants through', function (string $class, bool $caught) {
    expect(matchLines("<div class=\"mt-2 {$class} flex\">", BAN_ARBITRARY_VALUE) !== [])->toBe($caught);
})->with([
    'colour' => ['dark:bg-[#1a1a1a]', true],
    'text size' => ['text-[15px]', true],
    'padding' => ['p-[13px]', true],
    'margin' => ['md:m-[3px]', true],
    'width' => ['w-[40rem]', true],
    'height' => ['h-[300px]', true],
    'negative' => ['-mt-[5px]', true],
    'min height' => ['min-h-[var(--x)]', true],
    'scale' => ['scale-[1.03]', true],
    'variant with value' => ['max-[23rem]:text-3xl', false],
    'nth variant' => ['lg:nth-[4n+1]:border-l-0', false],
    'data variant' => ['in-data-[surface=dark]:has-focus-visible:outline-white', false],
    'plain' => ['text-navy md:p-6 scale-103', false],
]);

it('keeps every transition at 150 or 200 ms', fn () => expect(scanFor(BAN_DURATION, ['views']))->toBe([]));

it('catches other transition durations', function (string $class, bool $caught) {
    expect(matchLines("<a class=\"transition-colors {$class}\">", BAN_DURATION) !== [])->toBe($caught);
})->with([
    '300' => ['duration-300', true],
    '75' => ['hover:duration-75', true],
    '1000' => ['duration-1000', true],
    'arbitrary' => ['duration-[2s]', true],
    '150' => ['duration-150', false],
    '200' => ['group-hover:duration-200', false],
]);

it('uses only the CSP build of Alpine', fn () => expect(scanFor(BAN_ALPINE_FULL))->toBe([]));

it('uses status colours only in form components', function () {
    // The showcase is allowed too: its colour swatches have to show the two status colours.
    $allowed = fn (string $path): bool => str_starts_with($path, 'views/components/form/')
        || in_array($path, ['views/components/alert.blade.php', 'views/onizleme/bilesenler.blade.php'], true);

    $hits = array_filter(
        scanFor(BAN_STATUS_COLOUR),
        fn (string $hit): bool => ! $allowed(explode(':', $hit)[0]),
    );

    expect(array_values($hits))->toBe([]);
});

it('has no inline style attributes in views', fn () => expect(scanFor(BAN_INLINE_STYLE))->toBe([]));

describe('compiled stylesheet', function () {
    it('has no banned blue, arbitrary colour class or dark variant', function () {
        $css = compiledCss();

        expect($css)->not->toBeEmpty()
            ->and(matchLines($css, '/1565c0/i'))->toBe([])
            // An arbitrary-colour class compiles to a selector such as .bg-\[\#1a1a1a\].
            ->and(matchLines($css, '/\\\\\[\\\\#/'))->toBe([])
            ->and(matchLines($css, '/dark\\\\:/'))->toBe([]);
    });

    it('catches the three leaks in a bad stylesheet', function (string $bad) {
        $css = ".ok{color:#003366}\n{$bad}";

        $hits = [
            ...matchLines($css, '/1565c0/i'),
            ...matchLines($css, '/\\\\\[\\\\#/'),
            ...matchLines($css, '/dark\\\\:/'),
        ];

        expect($hits)->not->toBe([]);
    })->with([
        'banned blue' => ['.x{color:#1565C0}'],
        'arbitrary colour' => ['.dark\:bg-\[\#1a1a1a\]{background-color:#1a1a1a}'],
        'arbitrary colour without dark' => ['.bg-\[\#fff\]{background-color:#fff}'],
        'dark variant' => ['.dark\:text-white{color:#fff}'],
    ]);

    it('loads only Inter and Source Serif 4', function () {
        // Only the @font-face rules: Tailwind's reset names its own system-font fallback lists, which load nothing.
        preg_match_all('/@font-face\s*\{[^}]*\}/i', compiledCss(), $faces);

        expect($faces[0])->not->toBeEmpty()
            ->and(declaredFontFamilies(implode("\n", $faces[0])))->toBe(['Inter', 'Source Serif 4']);
    });
});
