<?php

use App\Enums\MenuLocation;
use App\Enums\PublishStatus;
use App\Models\MenuItem;
use App\Models\Page;
use App\Settings\FooterSettings;
use App\Settings\GeneralSettings;
use App\Settings\SocialSettings;
use App\Support\SiteMenu;
use Database\Seeders\SiteStructureSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\Support\Dom;

/** The footer with the footer menu of the seeder; the seeded pages are drafts, so drafts are included. */
function renderFooter(): string
{
    $menu = SiteMenu::tree(MenuLocation::Footer, includeDrafts: true);

    return Blade::render('<x-site-footer :menu="$menu" current-path="hakkimizda/tarihcemiz" />', ['menu' => $menu]);
}

beforeEach(fn () => $this->seed(SiteStructureSeeder::class));

afterEach(fn () => Carbon::setTestNow());

it('shows the full name, address and contacts', function () {
    $general = app(GeneralSettings::class);
    $general->org_full_name = 'Marmara Üniversitesi Mezunları Derneği';
    $general->address = 'Göztepe Mah. Örnek Sok. No: 1, Kadıköy';
    $general->phone = '+90 (216) 123 45 67';
    $general->email = 'iletisim@mumder.org.tr';
    $general->save();

    $html = renderFooter();

    expect($html)->toContain('Marmara Üniversitesi Mezunları Derneği')->toContain('Göztepe Mah. Örnek Sok. No: 1, Kadıköy')
        ->and(Dom::count($html, '//footer//a[@href="tel:+902161234567"][normalize-space()="+90 (216) 123 45 67"]'))->toBe(1)
        ->and(Dom::count($html, '//footer//a[@href="mailto:iletisim@mumder.org.tr"]'))->toBe(1)
        ->and(Dom::count($html, '//footer//address'))->toBe(1);
});

it('prints a phone without digits as plain text, not as a tel: link', function () {
    $general = app(GeneralSettings::class);
    $general->phone = 'yakında';
    $general->save();

    $html = renderFooter();

    expect(Dom::count($html, '//footer//a[starts-with(@href, "tel:")]'))->toBe(0)
        ->and(Dom::count($html, '//footer//*[@data-footer-contact]//span[normalize-space()="yakında"]'))->toBe(1);
});

it('leaves out the contact column when there is nothing to put in it', function () {
    $social = app(SocialSettings::class);
    $social->linkedin = null;
    $social->nsosyal = null;
    $social->save();

    $html = renderFooter();

    expect(Dom::count($html, '//footer//*[@data-footer-contact]'))->toBe(0)
        ->and(Dom::texts($html, '//footer//h2'))->not->toContain('İletişim');
});

it('lists only filled social accounts', function () {
    $html = renderFooter();

    // Defaults: LinkedIn has an address, Instagram is empty, NSosyal is still a placeholder ({{NSOSYAL_LINKI}}).
    expect(Dom::count($html, '//footer//a[@href="https://www.linkedin.com/in/mumderorgtr"][@aria-label="MÜMDER LinkedIn"][@rel="noopener"]'))->toBe(1)
        ->and(Dom::count($html, '//footer//a[@aria-label="MÜMDER Instagram"]'))->toBe(0)
        ->and(Dom::count($html, '//footer//a[@aria-label="MÜMDER NSosyal"]'))->toBe(0);

    $social = app(SocialSettings::class);
    $social->nsosyal = 'https://nsosyal.com/mumder';
    $social->instagram = 'javascript:alert(1)';
    $social->save();

    $html = renderFooter();

    expect(Dom::count($html, '//footer//a[@href="https://nsosyal.com/mumder"][@aria-label="MÜMDER NSosyal"][@rel="noopener"]'))->toBe(1)
        ->and(Dom::count($html, '//footer//a[@aria-label="MÜMDER Instagram"]'))->toBe(0)
        ->and($html)->not->toContain('javascript:');
});

it('has the current year', function () {
    Carbon::setTestNow(Carbon::parse('2027-01-02 12:00:00', 'Europe/Istanbul'));

    $footer = app(FooterSettings::class);
    $footer->copyright_holder = 'MÜMDER';
    $footer->save();

    $html = renderFooter();

    expect(Dom::texts($html, '//footer//*[@data-footer-legal]//p'))->toBe(['© 2027 Marmara Üniversitesi Mezun ve Mensupları Derneği']);

    // Just before midnight in UTC it is already the new year in Istanbul.
    Carbon::setTestNow(Carbon::parse('2026-12-31 22:30:00', 'UTC'));

    expect(Dom::texts(renderFooter(), '//footer//*[@data-footer-legal]//p'))->toBe(['© 2027 Marmara Üniversitesi Mezun ve Mensupları Derneği']);
});

it('prints a copyright holder that was changed in the panel, and the footer text under the full name', function () {
    $footer = app(FooterSettings::class);
    $footer->copyright_holder = 'Örnek Dernek';
    $footer->footer_text = 'Kısa tanıtım metni.';
    $footer->save();

    $html = renderFooter();

    expect(Dom::texts($html, '//footer//*[@data-footer-legal]//p'))->toHaveCount(1)->and(Dom::texts($html, '//footer//*[@data-footer-legal]//p')[0])->toContain('Örnek Dernek')
        ->and(Dom::texts($html, '//footer//*[@data-footer-org]//p'))->toContain('Kısa tanıtım metni.');
});

it('links the press kit and privacy pages', function () {
    $html = renderFooter();

    expect(Dom::texts($html, '//footer//*[@data-footer-legal]//a'))->toBe(['Logo ve Basın Kiti', 'KVKK', 'Çerez Politikası'])
        ->and(Dom::count($html, '//footer//*[@data-footer-legal]//a[@href="/kvkk"]'))->toBe(1);
});

it('renders footer columns from the footer menu', function () {
    $html = renderFooter();

    $column = '//footer//*[@data-footer-column][.//h2[normalize-space()="Hakkımızda"]]';

    expect(Dom::texts($html, '//footer//*[@data-footer-column]//h2'))->toBe(['Hakkımızda'])
        ->and(Dom::texts($html, $column.'//ul//a'))->toBe([
            'Biz Kimiz', "Başkan'dan Mesaj", 'Yönetim', 'Kurucularımız ve Önceki Dönem Başkanlarımız', 'Temsilciliklerimiz', 'Tüzük ve Raporlar',
        ])
        ->and($html)->not->toContain('Kurumsal')->not->toContain('Hızlı Linkler');

    // Flat roots are not columns.
    expect(Dom::texts($html, '//footer//*[@data-footer-column]'))->each->not->toContain('KVKK');
});

it('makes a second root item with children a second column', function () {
    $burs = Page::query()->where('slug', 'burs')->firstOrFail();
    $root = MenuItem::create(['location' => MenuLocation::Footer, 'label' => 'Burs', 'page_id' => $burs->id, 'sort_order' => 50]);
    MenuItem::create(['location' => MenuLocation::Footer, 'parent_id' => $root->id, 'label' => 'Burs Başvurusu', 'url' => '/burs/basvuru', 'sort_order' => 1]);

    $html = renderFooter();

    expect(Dom::texts($html, '//footer//*[@data-footer-column]//h2'))->toBe(['Hakkımızda', 'Burs'])
        ->and(Dom::texts($html, '//footer//*[@data-footer-column][.//h2[normalize-space()="Burs"]]//ul//a'))->toBe(['Burs Başvurusu']);
});

it('prints an item without an address as plain text', function () {
    // The panel does not allow an item without a destination; a page that vanished leaves the same hole, so write it directly.
    DB::table('menu_items')->where('location', MenuLocation::Footer->value)->where('label', 'KVKK')->update(['page_id' => null, 'url' => null]);

    $html = renderFooter();

    expect(Dom::count($html, '//footer//*[@data-footer-legal]//span[normalize-space()="KVKK"]'))->toBe(1)
        ->and(Dom::count($html, '//footer//a[normalize-space()="KVKK"]'))->toBe(0)
        ->and(Dom::count($html, '//footer//a[not(@href)]'))->toBe(0);
});

it('marks the current page in the footer menu', function () {
    expect(Dom::count(renderFooter(), '//footer//a[@aria-current="page"][normalize-space()="Biz Kimiz"]'))->toBe(1);
});

it('is a navy surface with the light logo, the logo coming from the logo component', function () {
    $html = renderFooter();

    expect(Dom::count($html, '//footer[@data-surface="dark"][contains(@class, "bg-navy")]'))->toBe(1)
        ->and(Dom::count($html, '//footer//a[@aria-label="MÜMDER ana sayfa"]/img[contains(@src, "mumder-yatay-beyaz.svg")][@alt="MÜMDER"]'))->toBe(1);
});

it('reads the footer menu itself when none is given, leaving out draft pages', function () {
    expect(Dom::count(Blade::render('<x-site-footer />'), '//footer//*[@data-footer-column]'))->toBe(0);

    Page::query()->update(['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);

    $html = Blade::render('<x-site-footer />');

    expect(Dom::texts($html, '//footer//*[@data-footer-column]//h2'))->toBe(['Hakkımızda'])
        ->and(Dom::texts($html, '//footer//*[@data-footer-legal]//a'))->toContain('KVKK');
});

it('is the default footer of the site layout, and a given footer replaces it', function () {
    $bare = Blade::render('<x-layouts::site title="A">x</x-layouts::site>');
    $own = Blade::render('<x-layouts::site title="A">x<x-slot:footer><footer>ALT</footer></x-slot:footer></x-layouts::site>');

    expect(Dom::count($bare, '//footer[@data-surface="dark"]'))->toBe(1)
        ->and(Dom::count($own, '//footer'))->toBe(1)
        ->and($own)->toContain('<footer>ALT</footer>');
});

it('prints the full name and the draft sentence while the settings still hold placeholders', function () {
    $html = renderFooter();

    expect(Dom::texts($html, '//footer//*[@data-footer-org]//p'))->toBe([
        'Marmara Üniversitesi Mezun ve Mensupları Derneği',
        'Marmara’nın mezunlarını buluşturuyor, öğrencilerine burs veriyor.',
    ])->and($html)->not->toContain('{{');
});

it('lists the quick links from the header menu and leaves out the ones whose page is not published', function () {
    // The seeded pages are drafts: only the menu items with a plain address (news, events) are in the header menu yet.
    expect(Dom::texts(renderFooter(), '//footer//*[@data-footer-quick]//a'))->toBe(['Haberler', 'Etkinlikler']);

    Page::query()->update(['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);
    Page::query()->where('slug', 'burs-ver')->update(['status' => PublishStatus::Draft, 'published_at' => null]);

    $html = Blade::render('<x-site-footer />');

    expect(Dom::texts($html, '//footer//*[@data-footer-quick]//h2'))->toBe(['Hızlı Erişim'])
        ->and(Dom::texts($html, '//footer//*[@data-footer-quick]//a'))->toBe(['Burs Başvurusu', 'Üye Ol', 'Haberler', 'Etkinlikler', 'İletişim'])
        ->and(Dom::count($html, '//footer//*[@data-footer-quick]//a[@href="/medya/haberler"]'))->toBe(1);
});

it('shows a link to the contact page when no contact detail is filled in, never an empty column', function () {
    Page::query()->update(['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);

    $html = Blade::render('<x-site-footer />');

    expect(Dom::texts($html, '//footer//*[@data-footer-contact]//h2'))->toBe(['İletişim'])
        ->and(Dom::count($html, '//footer//*[@data-footer-contact]//a[@href="/iletisim"][normalize-space()="İletişim sayfası"]'))->toBe(1)
        ->and(Dom::count($html, '//footer//*[@data-footer-contact]//address'))->toBe(0);
});
