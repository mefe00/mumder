<?php

namespace App\Support;

use App\Models\Page;
use App\Models\User;
use App\Models\VisualLayout;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class VisualSections
{
    public const HOME = 'home';

    private const HOME_SECTIONS = [
        'hero' => 'Manşet',
        'welcome' => 'Karşılama',
        'stats' => 'Sayılarla MÜMDER',
        'news' => 'Son Haberler ve Etkinlikler',
        'membership_band' => 'Aramıza Katılın',
        'gallery' => 'Fotoğraflarla MÜMDER',
        'services' => 'Neler Sunuyoruz',
        'president' => 'Başkan’dan Mesaj',
        'alumni' => 'Değerli Mezunlarımız',
        'partners' => 'İş Birliği Kurumlarımız',
        'public_benefit' => 'Kamu Yararı',
    ];

    private const PAGE_SECTIONS = [
        'heading' => 'Sayfa Başlığı',
        'body' => 'Sayfa İçeriği',
    ];

    public const FONTS = [
        'sans' => 'Inter',
        'serif' => 'Source Serif 4',
        'system' => 'Sistem yazı tipi',
    ];

    private const FONT_VALUES = [
        'sans' => 'var(--font-sans)',
        'serif' => 'var(--font-serif)',
        'system' => 'system-ui, sans-serif',
    ];

    public const DEVICES = [
        'desktop' => 'Bilgisayar',
        'tablet' => 'Tablet',
        'mobile' => 'Telefon',
    ];

    public const NUMERIC_FIELDS = [
        'width' => ['Genişlik', 40, 2400],
        'height' => ['Yükseklik', 40, 4000],
        'fontSize' => ['Yazı boyutu', 10, 160],
        'paddingTop' => ['İç boşluk üst', 0, 240],
        'paddingRight' => ['İç boşluk sağ', 0, 240],
        'paddingBottom' => ['İç boşluk alt', 0, 240],
        'paddingLeft' => ['İç boşluk sol', 0, 240],
        'marginTop' => ['Dış boşluk üst', 0, 240],
        'marginRight' => ['Dış boşluk sağ', 0, 240],
        'marginBottom' => ['Dış boşluk alt', 0, 240],
        'marginLeft' => ['Dış boşluk sol', 0, 240],
        'borderRadius' => ['Köşe yuvarlaklığı', 0, 240],
    ];

    private const PART_ID_PATTERN = '/^[a-z][a-z0-9_-]{0,63}$/D';

    /** @return array<string, string> */
    public static function labels(string $target): array
    {
        return $target === self::HOME ? self::HOME_SECTIONS : self::PAGE_SECTIONS;
    }

    /** @return list<array<string, mixed>> */
    public static function defaults(string $target): array
    {
        return array_map(
            static fn (string $section): array => [
                'id' => $section, 'type' => 'native', 'hidden' => false, 'replace' => false,
                'title' => '', 'text' => '', 'image' => null, 'alt' => '',
                'buttonLabel' => '', 'buttonHref' => '', 'styles' => [],
            ],
            array_keys(self::labels($target)),
        );
    }

    public static function keyFor(Page $page): string
    {
        return 'page-'.$page->id;
    }

    public static function pageFor(string $target): ?Page
    {
        return preg_match('/^page-([1-9][0-9]{0,18})$/D', $target, $match) === 1
            ? Page::query()->find($match[1])
            : null;
    }

    public static function allows(User $user, string $target, string $ability): bool
    {
        if ($target === self::HOME) {
            return $user->can('pages.'.$ability);
        }

        $page = self::pageFor($target);

        return $page !== null && Gate::forUser($user)->allows($ability, $page);
    }

    /** @return list<array<string, mixed>> */
    public static function front(string $target): array
    {
        $preview = request()->attributes->get('visual-editor.sections');

        if (is_array($preview) && request()->attributes->get('visual-editor.target') === $target) {
            return $preview;
        }

        return VisualLayout::query()->where('target', $target)->first(['published'])->published ?? self::defaults($target);
    }

    /**
     * @param  array<mixed>  $sections
     * @return list<array<string, mixed>>
     */
    public static function validate(string $target, array $sections): array
    {
        $rules = [
            'sections' => ['required', 'array', 'list', 'max:40'],
            'sections.*' => ['required', 'array:id,type,hidden,replace,title,text,image,alt,buttonLabel,buttonHref,styles,cloneOf,parts'],
            'sections.*.id' => ['required', 'string', 'distinct', 'regex:/^[a-z][a-z0-9_-]{0,63}$/D'],
            'sections.*.type' => ['required', 'in:native,custom'],
            'sections.*.hidden' => ['required', 'boolean'],
            'sections.*.replace' => ['sometimes', 'boolean'],
            'sections.*.cloneOf' => ['nullable', 'in:'.implode(',', array_keys(self::labels($target)))],
            'sections.*.title' => ['nullable', 'string', 'max:180'],
            'sections.*.text' => ['nullable', 'string', 'max:5000'],
            'sections.*.image' => self::imageRule(),
            'sections.*.alt' => ['nullable', 'string', 'max:180'],
            'sections.*.buttonLabel' => ['nullable', 'string', 'max:80'],
            'sections.*.buttonHref' => ['nullable', 'string', 'max:800', self::linkRule(...)],
            'sections.*.styles' => ['sometimes', 'array:desktop,tablet,mobile'],
            'sections.*.styles.*' => 'sometimes|array:'.implode(',', [
                ...array_keys(self::NUMERIC_FIELDS), 'font', 'color', 'backgroundColor', 'backgroundImage',
            ]),
            'sections.*.styles.*.font' => ['nullable', 'in:'.implode(',', array_keys(self::FONTS))],
            'sections.*.styles.*.color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'sections.*.styles.*.backgroundColor' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/D'],
            'sections.*.styles.*.backgroundImage' => self::imageRule(),
            'sections.*.parts' => ['sometimes', 'bail', 'array', 'max:80', static function (string $attribute, array $parts, Closure $fail): void {
                foreach (array_keys($parts) as $part) {
                    if (preg_match(self::PART_ID_PATTERN, (string) $part) !== 1) {
                        $fail('Öğe kimliği geçersiz.');

                        return;
                    }
                }
            }],
            'sections.*.parts.*' => ['array:desktop,tablet,mobile'],
            'sections.*.parts.*.*' => ['array:width,height'],
        ];

        foreach (self::NUMERIC_FIELDS as $name => [, $min, $max]) {
            $rules['sections.*.styles.*.'.$name] = ['nullable', 'integer', "between:{$min},{$max}"];
            if ($name === 'width' || $name === 'height') {
                $rules['sections.*.parts.*.*.'.$name] = $rules['sections.*.styles.*.'.$name];
            }
        }

        /** @var list<array<string, mixed>> $validated */
        $validated = Validator::make(['sections' => $sections], $rules, [
            'sections.required' => 'Sayfanın bölümleri yüklenemedi.',
            'sections.max' => 'Bir sayfaya en fazla 40 bölüm eklenebilir.',
            '*.between' => 'Ölçü, alanda gösterilen piksel aralığında olmalı.',
            '*.integer' => 'Ölçü tam sayı olmalı.',
        ])->validate()['sections'];

        $expected = array_keys(self::labels($target));
        $native = [];
        foreach ($validated as $section) {
            if ($section['type'] === 'native') {
                $native[] = $section['id'];
            } elseif (! str_starts_with($section['id'], 'custom-')) {
                throw ValidationException::withMessages(['sections' => 'Özel bölüm kimliği geçersiz.']);
            }

            if (filled($section['image'] ?? null) && blank($section['alt'] ?? null)) {
                throw ValidationException::withMessages(['sections' => 'Fotoğraf için alternatif metin yazın.']);
            }

            if (filled($section['buttonHref'] ?? null) !== filled($section['buttonLabel'] ?? null)) {
                throw ValidationException::withMessages(['sections' => 'Düğme metni ve adresi birlikte doldurulmalı.']);
            }
        }

        if (array_diff($expected, $native) !== [] || array_diff($native, $expected) !== []) {
            throw ValidationException::withMessages(['sections' => 'Var olan bölümler silinemez. Gizleme seçeneğini kullanın.']);
        }

        return $validated;
    }

    /**
     * CSS values are rebuilt from the same allowlist used by the editor.
     *
     * @param  list<array<string,mixed>>  $sections
     */
    public static function css(array $sections): string
    {
        $sheets = [];
        foreach (self::DEVICES as $device => $_) {
            $sheet = '';
            foreach ($sections as $section) {
                if (preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $section['id']) !== 1) {
                    continue;
                }

                $style = $section['styles'][$device] ?? [];
                $selector = '[data-visual-section="'.$section['id'].'"]';
                $sheet .= self::sectionCss($selector, $style);

                foreach ($section['parts'] ?? [] as $part => $viewports) {
                    if (preg_match(self::PART_ID_PATTERN, (string) $part) === 1) {
                        $sheet .= self::partCss($selector.' [data-visual-part="'.$part.'"]', $viewports[$device] ?? []);
                    }
                }
            }

            if ($sheet !== '') {
                $sheets[] = match ($device) {
                    'tablet' => '@media (max-width:1023px){'.$sheet.'}',
                    'mobile' => '@media (max-width:767px){'.$sheet.'}',
                    default => $sheet,
                };
            }
        }

        return implode("\n", $sheets);
    }

    public static function imageUrl(?string $path): ?string
    {
        return is_string($path) && preg_match('~^visual-layouts/[a-zA-Z0-9]+\.(jpg|jpeg|png|webp)$~D', $path) === 1
            ? '/storage/'.$path
            : null;
    }

    public static function copyMarkup(string $html, string $sectionId): string
    {
        // The section is already rendered from the native Blade template. Namespace any IDs and their references
        // so two copies of a carousel, gallery or panel on the same page stay independent.
        $ids = [];
        $html = (string) preg_replace_callback('/(?<![\w-])id=(["\'])([a-zA-Z][a-zA-Z0-9_.:-]*)\1/', static function (array $match) use (&$ids, $sectionId): string {
            $ids[$match[2]] = $match[2].'-'.$sectionId;

            return 'id='.$match[1].$ids[$match[2]].$match[1];
        }, $html);
        $html = (string) preg_replace_callback('/(?<![\w-])(for|href|aria-labelledby|aria-describedby|aria-controls|headers)=(["\'])(.*?)\2/', static function (array $match) use ($ids): string {
            $values = explode(' ', $match[3]);
            foreach ($values as &$value) {
                $prefix = str_starts_with($value, '#') ? '#' : '';
                $key = $prefix === '#' ? substr($value, 1) : $value;
                if (isset($ids[$key]) && ($match[1] !== 'href' || $prefix === '#')) {
                    $value = $prefix.$ids[$key];
                }
            }

            return $match[1].'='.$match[2].implode(' ', $values).$match[2];
        }, $html);

        return str_ireplace(['<h1 ', '<h1>', '</h1>'], ['<h2 ', '<h2>', '</h2>'], $html);
    }

    /** @param array<string, mixed> $style */
    private static function sectionCss(string $selector, array $style): string
    {
        $outer = [];
        $surface = [];
        $typography = [];
        foreach (self::NUMERIC_FIELDS as $name => [, $min, $max]) {
            $value = $style[$name] ?? null;
            if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $min || (int) $value > $max) {
                continue;
            }

            $value = (int) $value;
            $property = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $name));
            match ($name) {
                'width' => array_push($outer, "width:{$value}px", 'max-width:100%', 'margin-inline:auto'),
                'height' => array_push($outer, "height:{$value}px", 'overflow:auto'),
                'fontSize' => $typography[] = "font-size:{$value}px",
                default => $outer[] = "{$property}:{$value}px",
            };
        }

        if (isset($style['borderRadius'])) {
            $outer[] = 'overflow:hidden';
            if (isset($style['height'])) {
                $outer[] = 'overflow:auto';
            }
        }

        $font = self::FONT_VALUES[$style['font'] ?? ''] ?? null;
        if ($font !== null) {
            $typography[] = 'font-family:'.$font;
        }

        if (preg_match('/^#[0-9a-f]{6}$/Di', (string) ($style['color'] ?? '')) === 1) {
            $typography[] = 'color:'.$style['color'];
        }

        if (preg_match('/^#[0-9a-f]{6}$/Di', (string) ($style['backgroundColor'] ?? '')) === 1) {
            $surface[] = 'background-color:'.$style['backgroundColor'].'!important';
        }

        $image = self::imageUrl($style['backgroundImage'] ?? null);
        if ($image !== null) {
            $surface[] = 'background-image:url("'.$image.'")!important';
            $surface[] = 'background-size:cover';
            $surface[] = 'background-position:center';
        }

        return self::rule($selector, $outer)
            .self::rule($selector.','.$selector.'>:is(section,div,header,article),'.$selector.'>[data-section]>:is(section,div)', $surface)
            .self::rule($selector.' :is(h1,h2,h3,h4,p,li,dt,dd,figcaption,a,button,label,span,strong,em):not(.sr-only)', array_map(
                static fn (string $value): string => $value.'!important',
                $typography,
            ));
    }

    /** @param array<string, mixed> $style */
    private static function partCss(string $selector, array $style): string
    {
        $declarations = [];
        $overflow = '';
        foreach (['width', 'height'] as $dimension) {
            [, $min, $max] = self::NUMERIC_FIELDS[$dimension];
            $value = filter_var($style[$dimension] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
            if ($value === false) {
                continue;
            }

            if ($dimension === 'width') {
                array_push($declarations, "--visual-part-width:{$value}px", '--visual-part-grow:0', 'width:var(--visual-part-width)', 'max-width:100%');
            } else {
                array_push($declarations, "height:{$value}px", 'min-height:0');
                $overflow = self::rule($selector.':not(.h-hero)', ['overflow:auto']);
            }
        }

        return self::rule($selector, $declarations).$overflow;
    }

    /** @param list<string> $declarations */
    private static function rule(string $selector, array $declarations): string
    {
        return $declarations === [] ? '' : $selector.'{'.implode(';', $declarations).'}';
    }

    /** @return list<string> */
    private static function imageRule(): array
    {
        return ['nullable', 'string', 'regex:~^visual-layouts/[a-zA-Z0-9]+\.(jpg|jpeg|png|webp)$~D'];
    }

    /**
     * @param  Closure(string): void  $fail
     */
    private static function linkRule(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/[\x00-\x20\\\\]/', $value) !== 1
            && ((str_starts_with($value, '/') && ! str_starts_with($value, '//'))
                || (str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL) !== false))) {
            return;
        }

        $fail('Düğme bağlantısı HTTPS adresi ya da / ile başlayan bir site içi yol olmalı.');
    }
}
