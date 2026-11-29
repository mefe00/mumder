<?php

use App\Models\Board;
use App\Models\BoardMember;
use App\Models\MenuItem;
use App\Models\Person;
use App\Models\Post;
use App\Settings\GeneralSettings;
use App\Settings\SocialSettings;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Dom;

const SECTION_ORDER = ['slider', 'stats', 'latest-news', 'services', 'president', 'public-benefit', 'membership-band'];

/** Both pages of a direction, as [name, path]. */
function directionPages(string $yon): array
{
    return [
        'home' => "/_onizleme/{$yon}",
        'board' => "/_onizleme/{$yon}/yonetim-kurulu",
    ];
}

function directionHtml(object $test, string $path): string
{
    return $test->get($path)->assertOk()->getContent();
}

/** Every Alpine attribute (x-*, @*, :*) with a value, as [attribute, value] pairs. */
function alpineAttributes(string $markup): array
{
    preg_match_all('/\s(x-[\w:.-]+|@[\w:.-]+|:[\w-]+)="([^"]*)"/', $markup, $matches, PREG_SET_ORDER);

    return array_map(fn (array $match): array => [$match[1], html_entity_decode($match[2])], $matches);
}

/** Files below a directory, recursively. */
function filesBelow(string $directory, string $extension): array
{
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), $extension)) {
            $files[] = $file->getPathname();
        }
    }

    return $files;
}

it('has exactly one h1', function (string $yon) {
    foreach (directionPages($yon) as $path) {
        expect(Dom::count(directionHtml($this, $path), '//h1'))->toBe(1);
    }
})->with(['yon-a', 'yon-b']);

it('uses the sr-only h1 on the homepage and the strip title on the board page', function (string $yon) {
    $home = directionHtml($this, directionPages($yon)['home']);
    $board = directionHtml($this, directionPages($yon)['board']);

    expect(Dom::texts($home, '//h1[contains(@class, "sr-only")]'))->toBe(['MÜMDER: Marmara Üniversitesi Mezunları Derneği'])
        ->and(Dom::texts($board, '//h1'))->toBe(['Yönetim Kurulu']);
})->with(['yon-a', 'yon-b']);

it('renders the text logo when no logo is uploaded', function (string $yon) {
    foreach (directionPages($yon) as $path) {
        $html = directionHtml($this, $path);

        expect(Dom::count($html, '//a[@href="/"][contains(., "MÜMDER")]'))->toBeGreaterThan(0)
            ->and(Dom::count($html, '//img[@alt="MÜMDER"]'))->toBe(0);
    }
})->with(['yon-a', 'yon-b']);

it('renders the uploaded logo instead of the text logo', function (string $yon) {
    $settings = app(GeneralSettings::class);
    $settings->logo_path = 'settings/logo.svg';
    $settings->save();

    foreach (directionPages($yon) as $path) {
        $html = directionHtml($this, $path);

        expect(Dom::count($html, '//img[@alt="MÜMDER"]'))->toBeGreaterThan(0)
            ->and(Dom::count($html, '//a[@href="/"][contains(., "MÜMDER")]'))->toBe(0)
            ->and(Dom::count($html, '//a[@href="/"][@aria-label="MÜMDER ana sayfa"]'))->toBeGreaterThan(0);
    }
})->with(['yon-a', 'yon-b']);

it('follows the homepage order', function (string $yon) {
    $html = directionHtml($this, directionPages($yon)['home']);

    $sections = array_map(
        fn (DOMNode $attribute): string => $attribute->nodeValue,
        iterator_to_array(Dom::query($html, '//main//*[@data-section]/@data-section')),
    );

    expect($sections)->toBe(SECTION_ORDER);
})->with(['yon-a', 'yon-b']);

it('marks placeholder sections', function (string $yon) {
    $html = directionHtml($this, directionPages($yon)['home']);

    foreach (['stats', 'services', 'president'] as $section) {
        expect(Dom::count($html, "//*[@data-section='{$section}']//*[normalize-space(.)='Yer tutucu']"))->toBeGreaterThan(0);
    }

    foreach (['slider', 'latest-news', 'public-benefit', 'membership-band'] as $section) {
        expect(Dom::count($html, "//*[@data-section='{$section}']//*[normalize-space(.)='Yer tutucu']"))->toBe(0);
    }
})->with(['yon-a', 'yon-b']);

it('shows the header buttons', function (string $yon) {
    $this->seed([BoardsSeeder::class, SiteStructureSeeder::class]);

    foreach (directionPages($yon) as $path) {
        $html = directionHtml($this, $path);

        expect(Dom::count($html, '//header//a[normalize-space(.)="Üye Ol"][@href="/uye-ol"]'))->toBeGreaterThan(0)
            ->and(Dom::count($html, '//header//a[normalize-space(.)="Destek Ol"][@href="/destek-ol"]'))->toBeGreaterThan(0);
    }
})->with(['yon-a', 'yon-b']);

it('has the copyright year in the footer', function (string $yon) {
    foreach (directionPages($yon) as $path) {
        $footer = Dom::texts(directionHtml($this, $path), '//footer')[0];

        expect($footer)->toContain('© '.now('Europe/Istanbul')->year);
    }
})->with(['yon-a', 'yon-b']);

it('prints the footer contact data and only the filled social links', function (string $yon) {
    $settings = app(GeneralSettings::class);
    $settings->phone = '0 212 000 00 00';
    $settings->email = 'info@example.test';
    $settings->save();

    $html = directionHtml($this, directionPages($yon)['home']);
    $footer = Dom::texts($html, '//footer')[0];

    expect($footer)->toContain('{{KURUM_TAM_UNVANI}}', '{{KURUM_ADRESI}}', '0 212 000 00 00', 'info@example.test')
        ->and(Dom::count($html, '//footer//a[@aria-label="LinkedIn"]'))->toBeGreaterThan(0)
        ->and(Dom::count($html, '//footer//a[@aria-label="Instagram"]'))->toBe(0)
        ->and(Dom::count($html, '//footer//a[@aria-label="YouTube"]'))->toBe(0);
})->with(['yon-a', 'yon-b']);

it('shows only social accounts with a real http(s) address, nowhere else', function (string $yon, int $linkedIn) {
    $social = app(SocialSettings::class);
    $social->nsosyal = '{{NSOSYAL_LINKI}}';
    $social->instagram = 'javascript:alert(1)';
    $social->save();

    foreach (directionPages($yon) as $path) {
        $html = directionHtml($this, $path);

        expect($html)->not->toContain('NSOSYAL_LINKI')
            ->and(Dom::count($html, '//a[@aria-label="LinkedIn"]'))->toBe($linkedIn) // A: info strip and footer, B: footer
            ->and(Dom::count($html, '//a[@aria-label="Instagram"]'))->toBe(0)
            ->and(Dom::count($html, '//a[normalize-space(.)="NSosyal"]'))->toBe(0);
    }

    $social->nsosyal = 'https://nsosyal.example.test/mumder';
    $social->save();

    expect(Dom::count(directionHtml($this, directionPages($yon)['home']), '//a[normalize-space(.)="NSosyal"][@href="https://nsosyal.example.test/mumder"]'))->toBeGreaterThan(0);
})->with([['yon-a', 2], ['yon-b', 1]]);

it('hides contact items that are empty', function (string $yon, string $area) {
    // Direction A shows contact data in the header info strip, direction B in the footer only.
    $html = directionHtml($this, directionPages($yon)['home']);

    expect(Dom::count($html, "//{$area}//a[starts-with(@href, 'tel:')]"))->toBe(0)
        ->and(Dom::count($html, "//{$area}//a[starts-with(@href, 'mailto:')]"))->toBe(0);

    $settings = app(GeneralSettings::class);
    $settings->phone = '0 212 000 00 00';
    $settings->email = 'info@example.test';
    $settings->save();

    $html = directionHtml($this, directionPages($yon)['home']);

    expect(Dom::count($html, "//{$area}//a[@href='tel:02120000000']"))->toBeGreaterThan(0)
        ->and(Dom::count($html, "//{$area}//a[@href='mailto:info@example.test']"))->toBeGreaterThan(0);

    if ($yon === 'yon-b') {
        expect(Dom::count($html, '//header//a[starts-with(@href, "tel:")]'))->toBe(0);
    }
})->with([['yon-a', 'header'], ['yon-b', 'footer']]);

it('never prints an empty href for menu items without an address', function (string $yon) {
    // The model refuses a menu item without a target, so the address-less entries are written without its guards.
    MenuItem::withoutEvents(function () {
        $root = MenuItem::factory()->create(['label' => 'Kök başlık', 'url' => '/kok', 'sort_order' => 1]);
        $group = MenuItem::factory()->create(['label' => 'Bağlantısız grup', 'url' => null, 'parent_id' => $root->id, 'sort_order' => 1]);
        MenuItem::factory()->create(['label' => 'Bağlantısız torun', 'url' => null, 'parent_id' => $group->id, 'sort_order' => 1]);
        MenuItem::factory()->create(['label' => 'Bağlantılı torun', 'url' => '/kok/torun', 'parent_id' => $group->id, 'sort_order' => 2]);
        MenuItem::factory()->create(['label' => 'Bağlantısız kardeş', 'url' => null, 'parent_id' => $root->id, 'sort_order' => 2]);
        MenuItem::factory()->footer()->create(['label' => 'Bağlantısız alt menü', 'url' => null]);
    });

    foreach (directionPages($yon) as $path) {
        $html = directionHtml($this, $path);

        expect(Dom::count($html, '//a[@href=""]'))->toBe(0)
            ->and(Dom::count($html, '//a[not(@href)]'))->toBe(0)
            ->and(Dom::count($html, '//*[self::span or self::summary or self::a][normalize-space(.)="Bağlantısız torun"]'))->toBeGreaterThan(0)
            ->and(Dom::count($html, '//a[normalize-space(.)="Bağlantısız torun"]'))->toBe(0)
            ->and(Dom::count($html, '//a[normalize-space(.)="Bağlantısız alt menü"]'))->toBe(0)
            ->and(Dom::count($html, '//a[normalize-space(.)="Bağlantılı torun"][@href="/kok/torun"]'))->toBeGreaterThan(0);
    }
})->with(['yon-a', 'yon-b']);

it('offers a skip link and a focusable main landmark', function (string $yon) {
    foreach (directionPages($yon) as $path) {
        $html = directionHtml($this, $path);

        expect(Dom::count($html, '(//a)[1][@href="#icerik"]'))->toBe(1)
            ->and(Dom::count($html, '//main[@id="icerik"][@tabindex="-1"]'))->toBe(1);
    }
})->with(['yon-a', 'yon-b']);

it('wires the mega menu and dropdown buttons to their panels', function (string $yon) {
    $this->seed([BoardsSeeder::class, SiteStructureSeeder::class]);

    $html = directionHtml($this, directionPages($yon)['home']);
    $buttons = Dom::query($html, '//nav[@aria-label="Ana menü"]//button[@aria-controls][@aria-expanded]');

    // Hakkımızda, Burs, Faaliyetler, Mezunlar and Medya have children.
    expect($buttons->length)->toBe(5);

    foreach ($buttons as $button) {
        $id = $button->getAttribute('aria-controls');

        expect($button->getAttribute('aria-expanded'))->toBe('false')
            ->and(Dom::count($html, "//*[@id='{$id}']"))->toBe(1);
    }

    // The mega menu panel holds the third level of Hakkımızda.
    expect(Dom::count($html, '//header//a[normalize-space(.)="Yönetim Kurulu"][@href="/hakkimizda/yonetim-kurulu"]'))->toBeGreaterThan(0);
})->with(['yon-a', 'yon-b']);

it('offers the mobile menu as a labelled dialog with a menu button', function (string $yon) {
    $html = directionHtml($this, directionPages($yon)['home']);

    expect(Dom::count($html, '//header//button[normalize-space(.)="Menü"][@aria-controls]'))->toBe(1)
        ->and(Dom::count($html, '//*[@role="dialog"][@aria-modal="true"][@aria-label="Menü"]'))->toBe(1);
})->with(['yon-a', 'yon-b']);

it('keeps the mobile menu buttons at full height in the vertical stack', function (string $yon) {
    $this->seed([BoardsSeeder::class, SiteStructureSeeder::class]);

    $html = directionHtml($this, directionPages($yon)['home']);
    $buttons = Dom::query($html, '//*[@id="mobil-menu"]//a[normalize-space(.)="Üye Ol" or normalize-space(.)="Destek Ol"]');

    expect($buttons->length)->toBe(2);

    foreach ($buttons as $button) {
        $classes = preg_split('/\s+/', $button->getAttribute('class'));

        // The container is a column on mobile: a plain flex-1 would size the height from zero. Only sm:flex-1 (row) is allowed.
        expect($classes)->not->toContain('flex-1')
            ->and($classes)->toContain('h-12', 'sm:flex-1');
    }
})->with(['yon-a', 'yon-b']);

it('renders the slider as an accessible carousel with controls', function (string $yon) {
    foreach (range(1, 6) as $i) {
        Post::factory()->published()->create(['title' => "Kayan haber {$i}", 'published_at' => now()->subDays($i)]);
    }

    $html = directionHtml($this, directionPages($yon)['home']);

    expect(Dom::count($html, '//*[@data-section="slider"][@aria-roledescription="carousel"][@aria-label]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-section="slider"]//*[@aria-roledescription="slide"]'))->toBe(5)
        ->and(Dom::count($html, '//*[@data-section="slider"]//h2'))->toBe(5)
        ->and(Dom::count($html, '//*[@data-section="slider"]//button[@aria-label="Önceki haber"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-section="slider"]//button[@aria-label="Sonraki haber"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@data-section="slider"]//button[contains(@aria-label, "Otomatik geçiş")]'))->toBe(1)
        ->and(Dom::texts($html, '//*[@data-section="slider"]//*[@data-counter]'))->toBe(['1 / 5'])
        ->and(Dom::count($html, '//*[@data-section="slider"]//a[@href="/medya/haberler/'.Post::query()->orderByDesc('published_at')->first()->slug.'"]'))->toBeGreaterThan(0);

    // Only the first slide is visible without JavaScript.
    expect(Dom::count($html, '//*[@data-section="slider"]//*[@aria-roledescription="slide"][@hidden]'))->toBe(4);
})->with(['yon-a', 'yon-b']);

it('loads the first slide image eagerly and the others lazily', function (string $yon) {
    Storage::fake('public');
    config(['media-library.queue_conversions_by_default' => false]);

    foreach (range(1, 3) as $i) {
        $post = Post::factory()->published()->create(['title' => "Resimli haber {$i}", 'published_at' => now()->subDays($i), 'cover_alt' => $i === 3 ? null : "Kapak {$i}"]);
        $path = sys_get_temp_dir().'/slide-'.uniqid().'.png';
        imagepng(imagecreatetruecolor(1600, 900), $path);
        $post->addMedia($path)->toMediaCollection('cover');
        @unlink($path);
    }

    $html = directionHtml($this, directionPages($yon)['home']);

    $loading = array_map(
        fn (DOMNode $attribute): string => $attribute->nodeValue,
        iterator_to_array(Dom::query($html, '//*[@data-section="slider"]//img/@loading')),
    );

    expect($loading)->toBe(['eager', 'lazy', 'lazy'])
        // The title next to the image is the link text: an empty cover_alt gives alt="", not a repeated title.
        ->and(Dom::count($html, '//*[@data-section="slider"]//img[@alt="Kapak 1" or @alt="Kapak 2"]'))->toBe(2)
        ->and(Dom::count($html, '//*[@data-section="slider"]//img[@alt=""]'))->toBe(1);
})->with(['yon-a', 'yon-b']);

it('gives a slide without a cover no image column in direction B', function () {
    foreach (range(1, 2) as $i) {
        Post::factory()->published()->create(['title' => "Kapaksız kayan {$i}", 'published_at' => now()->subDays($i)]);
    }

    $html = directionHtml($this, directionPages('yon-b')['home']);

    expect(Dom::count($html, '//*[@data-section="slider"]//img'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-section="slider"]//*[contains(@class, "aspect-")]'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-section="slider"]//*[@data-slide]//*[contains(@class, "lg:col-span-12")]'))->toBe(2);
});

it('renders a news card without an image box when there is no cover', function (string $yon, int $cards) {
    foreach (range(1, 9) as $i) {
        Post::factory()->published()->create(['title' => "Kapaksız haber {$i}", 'published_at' => now()->subDays($i)]);
    }

    $html = directionHtml($this, directionPages($yon)['home']);

    expect(Dom::count($html, '//*[@data-section="latest-news"]//article'))->toBe($cards)
        ->and(Dom::count($html, '//*[@data-section="latest-news"]//article//img'))->toBe(0)
        ->and(Dom::count($html, '//*[@data-section="latest-news"]//article//h3'))->toBe($cards);
})->with([['yon-a', 3], ['yon-b', 4]]);

it('shows board members with initials instead of a broken image', function (string $yon) {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu', 'slug' => 'yonetim-kurulu']);
    BoardMember::factory()->for($board)->chair()->create(['person_id' => Person::factory()->create(['name' => 'Ayşe Başkan']), 'role' => 'MÜMDER BAŞKANI']);

    foreach (['Birinci Üye', 'Av. Hasan Kadıoğlu'] as $name) {
        BoardMember::factory()->for($board)->create(['person_id' => Person::factory()->create(['name' => $name]), 'role' => 'Yönetim Kurulu Üyesi']);
    }

    $html = directionHtml($this, directionPages($yon)['board']);

    expect(Dom::count($html, '//main//img'))->toBe(0)
        ->and(Dom::count($html, '//main//li[.//*[normalize-space(.)="Birinci Üye"]]'))->toBe(1)
        ->and(Dom::texts($html, '//main//*[@data-initials]'))->toBe(['AB', 'BÜ', 'HK'])
        ->and(Dom::count($html, '//main//*[normalize-space(.)="MÜMDER BAŞKANI"]'))->toBeGreaterThan(0);
})->with(['yon-a', 'yon-b']);

it('shows the breadcrumb on the board page', function (string $yon) {
    $html = directionHtml($this, directionPages($yon)['board']);

    expect(Dom::texts($html, '//main//nav[@aria-label="Sayfa yolu"]//li/*[not(@aria-hidden)]'))->toBe(['Ana Sayfa', 'Hakkımızda', 'Yönetim', 'Yönetim Kurulu'])
        ->and(Dom::count($html, '//main//nav[@aria-label="Sayfa yolu"]//*[@aria-current="page"]'))->toBe(1);
})->with(['yon-a', 'yon-b']);

it('keeps the board names and roles as stored', function (string $yon) {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu', 'slug' => 'yonetim-kurulu']);
    BoardMember::factory()->for($board)->create(['person_id' => Person::factory()->create(['name' => 'MEHMET GENÇ']), 'role' => 'ANKARA TEMSİLCİSİ']);

    $this->get(directionPages($yon)['board'])->assertSee('MEHMET GENÇ')->assertSee('ANKARA TEMSİLCİSİ');
})->with(['yon-a', 'yon-b']);

it('uses the CSP build of Alpine only', function () {
    $sources = filesBelow(resource_path('js'), '.js');

    expect($sources)->not->toBeEmpty();

    foreach ($sources as $source) {
        $code = file_get_contents($source);

        expect($code)->not->toMatch('/from\s+[\'"]alpinejs[\'"]/')
            ->and($code)->not->toMatch('/import\s+[\'"]alpinejs[\'"]/');
    }

    expect(file_get_contents(resource_path('js/site.js')))->toContain("from '@alpinejs/csp'")
        ->and(json_decode(file_get_contents(base_path('package.json')), true)['dependencies'])->toHaveKey('@alpinejs/csp')->not->toHaveKey('alpinejs');
});

it('has no inline Alpine expressions', function (string $yon) {
    $this->seed([BoardsSeeder::class, SiteStructureSeeder::class]);

    $markups = [];

    foreach (directionPages($yon) as $path) {
        $markups[$path] = directionHtml($this, $path);
    }

    foreach (filesBelow(resource_path("views/onizleme/{$yon}"), '.blade.php') as $file) {
        $markups[$file] = file_get_contents($file);
    }

    $markups['cerceve'] = file_get_contents(resource_path('views/onizleme/cerceve.blade.php'));

    $found = 0;

    foreach ($markups as $where => $markup) {
        foreach (alpineAttributes($markup) as [$attribute, $value]) {
            $found++;

            expect($value)->toMatch('/^[A-Za-z_][A-Za-z0-9_.]*$/', "{$where}: {$attribute}=\"{$value}\" is an inline expression");
        }
    }

    expect($found)->toBeGreaterThan(20);
})->with(['yon-a', 'yon-b']);

it('contains none of the banned design elements', function (string $yon) {
    $files = [
        ...filesBelow(resource_path("views/onizleme/{$yon}"), '.blade.php'),
        ...filesBelow(resource_path('js'), '.js'),
        resource_path("css/onizleme/{$yon}.css"),
        resource_path('css/fonts.css'),
        resource_path('views/components/logo.blade.php'),
        resource_path('views/onizleme/cerceve.blade.php'),
    ];

    foreach ($files as $file) {
        $code = file_get_contents($file);

        expect($code)
            ->not->toMatch('/#1565C0/i', $file)
            ->not->toMatch('/@keyframes|animate-|IntersectionObserver/', $file)
            ->not->toMatch('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}]/u', $file)
            ->not->toMatch('/Georgia|Segoe|Poppins|Didot|Outfit/i', $file);
    }

    foreach (filesBelow(resource_path("views/onizleme/{$yon}"), '.blade.php') as $file) {
        // No hand-written colours or pixel values in the markup: only tokens.
        expect(file_get_contents($file))
            ->not->toMatch('/#[0-9a-fA-F]{3,8}\b/', $file)
            ->not->toMatch('/\[\d+(\.\d+)?(px|rem|em)\]/', $file);
    }
})->with(['yon-a', 'yon-b']);

it('prints the logo only in the logo component', function (string $yon) {
    $files = [
        ...filesBelow(resource_path("views/onizleme/{$yon}"), '.blade.php'),
        resource_path('views/onizleme/cerceve.blade.php'),
    ];

    foreach ($files as $file) {
        expect(file_get_contents($file))->not->toMatch('/logo_path|alt="MÜMDER"/u', $file);
    }

    expect(file_get_contents(resource_path('views/components/logo.blade.php')))->toContain('logo_path');
})->with(['yon-a', 'yon-b']);

it('shows the preview label at the top of the page', function (string $yon) {
    foreach (directionPages($yon) as $path) {
        $html = directionHtml($this, $path);

        expect(Dom::texts($html, '//*[@data-preview-label]'))->toHaveCount(1)
            ->and(Dom::texts($html, '//*[@data-preview-label]')[0])->toContain('Önizleme · Yön '.strtoupper(substr($yon, -1)))
            ->and(Dom::count($html, '//*[@data-preview-label]/following::header'))->toBe(1);
    }
})->with(['yon-a', 'yon-b']);

it('wraps the frame iframe with the size toolbar', function () {
    $html = $this->get('/_onizleme/cerceve/1024?yol=/_onizleme/yon-a')->assertOk()->getContent();

    foreach ([375, 768, 1024, 1366, 1920] as $width) {
        expect(Dom::count($html, "//nav//a[normalize-space(.)='{$width}'][contains(@href, '/_onizleme/cerceve/{$width}?yol=')]"))->toBe(1);
    }

    expect(Dom::count($html, '//nav//a[@aria-current="page"]'))->toBe(1)
        ->and(Dom::count($html, '//iframe[@width="1024"][@src="/_onizleme/yon-a"][@title]'))->toBe(1);
});
