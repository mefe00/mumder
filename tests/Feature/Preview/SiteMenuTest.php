<?php

use App\Enums\ButtonStyle;
use App\Enums\MenuLocation;
use App\Models\MenuItem;
use App\Models\Page;
use App\Support\MenuNode;
use App\Support\SiteMenu;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Support\Facades\DB;

it('builds the header tree in sort order with three levels', function () {
    $root = MenuItem::factory()->create(['label' => 'Kök', 'url' => '/kok', 'sort_order' => 2]);
    $first = MenuItem::factory()->create(['label' => 'Birinci', 'url' => '/birinci', 'sort_order' => 1]);
    $child = MenuItem::factory()->create(['label' => 'Çocuk', 'url' => '/kok/cocuk', 'parent_id' => $root->id, 'sort_order' => 1]);
    MenuItem::factory()->create(['label' => 'Torun', 'url' => '/kok/cocuk/torun', 'parent_id' => $child->id, 'sort_order' => 1]);
    MenuItem::factory()->footer()->create(['label' => 'Alt menü', 'url' => '/alt']);

    $tree = SiteMenu::tree(MenuLocation::Header);

    expect($tree)->toHaveCount(2)
        ->and($tree->pluck('label')->all())->toBe(['Birinci', 'Kök'])
        ->and($tree->first())->toBeInstanceOf(MenuNode::class)
        ->and($tree->last()->children->pluck('label')->all())->toBe(['Çocuk'])
        ->and($tree->last()->children->first()->children->pluck('label')->all())->toBe(['Torun'])
        ->and($tree->last()->children->first()->children->first()->children)->toHaveCount(0);

    expect(SiteMenu::tree(MenuLocation::Footer)->pluck('label')->all())->toBe(['Alt menü']);
});

it('resolves page items to their hierarchical path', function () {
    $parent = Page::factory()->published()->create(['title' => 'Hakkımızda', 'slug' => 'hakkimizda']);
    $child = Page::factory()->published()->create(['title' => 'Tarihçemiz', 'slug' => 'tarihcemiz', 'parent_id' => $parent->id]);
    $grandchild = Page::factory()->published()->create(['title' => 'Alt', 'slug' => 'alt', 'parent_id' => $child->id]);

    $root = MenuItem::factory()->forPage($parent)->create(['label' => 'Hakkımızda']);
    $mid = MenuItem::factory()->forPage($child)->create(['label' => 'Tarihçemiz', 'parent_id' => $root->id]);
    MenuItem::factory()->forPage($grandchild)->create(['label' => 'Alt', 'parent_id' => $mid->id]);

    $node = SiteMenu::tree(MenuLocation::Header)->first();

    expect($node->url)->toBe('/hakkimizda')
        ->and($node->children->first()->url)->toBe('/hakkimizda/tarihcemiz')
        ->and($node->children->first()->children->first()->url)->toBe('/hakkimizda/tarihcemiz/alt')
        ->and($node->children->first()->children->first()->url)->toBe($grandchild->path());
});

it('drops items whose page is a draft, scheduled or deleted, together with their children', function () {
    $live = Page::factory()->published()->create(['slug' => 'yayinda']);
    $draft = Page::factory()->create(['slug' => 'taslak']);
    $scheduled = Page::factory()->create(['slug' => 'zamanli', 'status' => 'published', 'published_at' => now()->addDay()]);
    $deleted = Page::factory()->published()->create(['slug' => 'silinen']);
    $deleted->delete();

    MenuItem::factory()->forPage($live)->create(['label' => 'Yayında']);
    $draftItem = MenuItem::factory()->forPage($draft)->create(['label' => 'Taslak']);
    MenuItem::factory()->create(['label' => 'Taslağın çocuğu', 'url' => '/x', 'parent_id' => $draftItem->id]);
    MenuItem::factory()->forPage($scheduled)->create(['label' => 'Zamanlanmış']);
    MenuItem::factory()->forPage($deleted)->create(['label' => 'Silinmiş']);
    MenuItem::factory()->create(['label' => 'Bağlantı', 'url' => '/baglanti']);

    expect(SiteMenu::tree(MenuLocation::Header)->pluck('label')->all())->toBe(['Yayında', 'Bağlantı']);
});

it('marks buttons with their style', function () {
    MenuItem::factory()->create(['label' => 'Düz', 'url' => '/duz']);
    MenuItem::factory()->create(['label' => 'Üye Ol', 'url' => '/uye-ol', 'is_button' => true, 'button_style' => ButtonStyle::Outline]);
    MenuItem::factory()->create(['label' => 'Destek Ol', 'url' => '/destek-ol', 'is_button' => true, 'button_style' => ButtonStyle::Solid]);

    [$plain, $outline, $solid] = SiteMenu::tree(MenuLocation::Header)->all();

    expect($plain->isButton)->toBeFalse()
        ->and($plain->buttonStyle)->toBeNull()
        ->and($outline->isButton)->toBeTrue()
        ->and($outline->buttonStyle)->toBe(ButtonStyle::Outline)
        ->and($solid->buttonStyle)->toBe(ButtonStyle::Solid);
});

it('matches the current path', function () {
    $root = MenuItem::factory()->create(['label' => 'Hakkımızda', 'url' => '/hakkimizda']);
    MenuItem::factory()->create(['label' => 'Tarihçemiz', 'url' => '/hakkimizda/tarihcemiz', 'parent_id' => $root->id, 'sort_order' => 1]);
    MenuItem::factory()->create(['label' => 'Değerlerimiz', 'url' => '/hakkimizda/degerlerimiz', 'parent_id' => $root->id, 'sort_order' => 2]);

    $node = SiteMenu::tree(MenuLocation::Header)->first();
    [$history, $values] = $node->children->all();

    expect($history->isCurrent('/hakkimizda/tarihcemiz'))->toBeTrue()
        ->and($history->isCurrent('hakkimizda/tarihcemiz/'))->toBeTrue()
        ->and($values->isCurrent('/hakkimizda/tarihcemiz'))->toBeFalse()
        ->and($node->isCurrent('/hakkimizda/tarihcemiz'))->toBeFalse()
        ->and($node->isCurrent('/hakkimizda'))->toBeTrue()
        ->and($node->containsCurrent('/hakkimizda/tarihcemiz'))->toBeTrue()
        ->and($node->containsCurrent('/burs'))->toBeFalse()
        ->and($history->containsCurrent('/hakkimizda/tarihcemiz'))->toBeTrue();
});

it('never marks an item without a url as current', function () {
    $node = new MenuNode('Etiket', null, false, null, null, collect());

    expect($node->isCurrent('/'))->toBeFalse()->and($node->containsCurrent('/'))->toBeFalse();
});

it('reads the tree with a constant number of queries', function () {
    $root = MenuItem::factory()->create(['url' => '/kok']);
    foreach (range(1, 6) as $i) {
        $page = Page::factory()->published()->create();
        $child = MenuItem::factory()->forPage($page)->create(['parent_id' => $root->id]);
        MenuItem::factory()->create(['url' => "/x{$i}", 'parent_id' => $child->id]);
    }

    DB::enableQueryLog();
    SiteMenu::tree(MenuLocation::Header);

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(2);
});

it('builds the seeded header: eight roots in order, with two levels below Hakkımızda', function () {
    $this->seed([BoardsSeeder::class, SiteStructureSeeder::class]);
    // The seeder creates the pages as drafts; the menu only lists published pages.
    Page::query()->update(['status' => 'published', 'published_at' => now()->subDay()]);

    $tree = SiteMenu::tree(MenuLocation::Header);

    expect($tree->pluck('label')->all())->toBe(['Hakkımızda', 'Burs', 'Faaliyetler', 'Mezunlar', 'Medya', 'İletişim', 'Üye Ol', 'Destek Ol']);

    $about = $tree->first();
    $grandchildren = $about->children->flatMap(fn (MenuNode $node) => $node->children);

    expect($about->children)->not->toBeEmpty()
        ->and($grandchildren)->not->toBeEmpty()
        ->and($about->children->first()->label)->toBe('Biz Kimiz')
        ->and($about->children->first()->children->first()->url)->toBe('/hakkimizda/tarihcemiz')
        ->and($tree->last()->isButton)->toBeTrue()
        ->and($tree->last()->buttonStyle)->toBe(ButtonStyle::Solid);
});

it('keeps draft and scheduled page items with includeDrafts but still drops deleted ones', function () {
    $live = Page::factory()->published()->create(['slug' => 'yayinda']);
    $draft = Page::factory()->create(['slug' => 'taslak']);
    $scheduled = Page::factory()->create(['slug' => 'zamanli', 'status' => 'published', 'published_at' => now()->addDay()]);
    $deleted = Page::factory()->published()->create(['slug' => 'silinen']);
    $deleted->delete();

    MenuItem::factory()->forPage($live)->create(['label' => 'Yayında']);
    $draftItem = MenuItem::factory()->forPage($draft)->create(['label' => 'Taslak']);
    MenuItem::factory()->create(['label' => 'Taslağın çocuğu', 'url' => '/x', 'parent_id' => $draftItem->id]);
    MenuItem::factory()->forPage($scheduled)->create(['label' => 'Zamanlanmış']);
    MenuItem::factory()->forPage($deleted)->create(['label' => 'Silinmiş']);

    $tree = SiteMenu::tree(MenuLocation::Header, includeDrafts: true);

    expect($tree->pluck('label')->all())->toBe(['Yayında', 'Taslak', 'Zamanlanmış'])
        ->and($tree->get(1)->url)->toBe('/taslak')
        ->and($tree->get(1)->children->pluck('label')->all())->toBe(['Taslağın çocuğu']);

    expect(SiteMenu::tree(MenuLocation::Header)->pluck('label')->all())->toBe(['Yayında']);
});

it('stores an optional description', function () {
    $item = MenuItem::factory()->create(['label' => 'Hakkımızda', 'url' => '/hakkimizda', 'description' => 'Derneğimiz hakkında.']);
    MenuItem::factory()->create(['label' => 'Alt', 'url' => '/alt', 'parent_id' => $item->id]);

    $node = SiteMenu::tree(MenuLocation::Header)->first();

    expect($node->description)->toBe('Derneğimiz hakkında.')
        ->and($node->children->first()->description)->toBeNull();
});

it('normalizes an empty description to null', function () {
    expect((new MenuNode('A', '/a', false, null, '', collect()))->description)->toBeNull()
        ->and((new MenuNode('A', '/a', false, null, null, collect()))->description)->toBeNull()
        ->and((new MenuNode('A', '/a', false, null, 'Metin', collect()))->description)->toBe('Metin');

    MenuItem::factory()->create(['url' => '/a', 'description' => '   ']);

    expect(SiteMenu::tree(MenuLocation::Header)->first()->description)->toBeNull();
});

it('returns the footer tree with two levels', function () {
    $root = MenuItem::factory()->footer()->create(['label' => 'Kök', 'url' => '/kok']);
    MenuItem::factory()->footer()->create(['label' => 'Çocuk', 'url' => '/kok/cocuk', 'parent_id' => $root->id]);

    $tree = SiteMenu::tree(MenuLocation::Footer);

    expect($tree->first()->children->pluck('label')->all())->toBe(['Çocuk'])
        ->and($tree->first()->children->first()->children)->toHaveCount(0);
});
