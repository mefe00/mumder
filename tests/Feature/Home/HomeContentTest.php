<?php

use App\Enums\PublishStatus;
use App\Models\Alumnus;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Page;
use App\Models\PartnerInstitution;
use App\Models\Person;
use App\Models\Service;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use App\Support\HomeContent;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\HomepageContentSeeder;
use Illuminate\Support\Facades\DB;

function homeContent(): HomeContent
{
    return new HomeContent(app(HomepageSettings::class));
}

function setPresident(array $values = []): void
{
    $settings = app(HomepageSettings::class);
    $settings->president_name = $values['name'] ?? 'Ad Soyad';
    $settings->president_title = $values['title'] ?? null;
    $settings->president_quote = $values['quote'] ?? 'Bir alıntı.';
    $settings->president_photo_path = $values['photo'] ?? null;
    $settings->save();
}

function chairWithPhoto(): Person
{
    test()->seed(BoardsSeeder::class);
    $person = Person::factory()->create(['name' => 'Kurul Başkanı']);
    BoardMember::factory()->chair()->create([
        'person_id' => $person->id,
        'board_id' => Board::query()->where('slug', 'yonetim-kurulu')->value('id'),
    ]);

    $path = sys_get_temp_dir().'/chair-'.uniqid().'.png';
    $image = imagecreatetruecolor(64, 48);
    imagepng($image, $path);
    imagedestroy($image);
    $person->addMedia($path)->toMediaCollection('photo');

    return $person;
}

it('returns empty stats, services and a null president when nothing is entered', function () {
    expect(homeContent()->stats())->toBe([])
        ->and(homeContent()->services())->toBe([])
        ->and(homeContent()->president())->toBeNull();
});

it('lists stats and services in order without placeholder flags', function () {
    Stat::factory()->create(['label' => 'Üye', 'value' => '1.250', 'suffix' => '+']);
    Service::factory()->create(['title' => 'Birinci', 'description' => 'Açıklama', 'link' => null]);

    expect(homeContent()->stats())->toBe([['label' => 'Üye', 'value' => '1.250', 'suffix' => '+']])
        ->and(homeContent()->services())->toBe([['title' => 'Birinci', 'description' => 'Açıklama', 'link' => null]]);
});

it('returns null for the president while the name or the quote is blank', function () {
    setPresident(['name' => '']);
    expect(homeContent()->president())->toBeNull();

    setPresident(['quote' => '']);
    expect(homeContent()->president())->toBeNull();
});

it('uses the settings photo for the president, then the chair photo, then none', function () {
    setPresident(['photo' => 'settings/foto.jpg']);
    expect(homeContent()->president()['photoUrl'])->toEndWith('settings/foto.jpg');

    setPresident();
    expect(homeContent()->president()['photoUrl'])->toBeNull();

    chairWithPhoto();
    $url = homeContent()->president()['photoUrl'];
    expect($url)->toBeString()->toContain('/storage/');

    setPresident(['photo' => 'settings/foto.jpg']);
    expect(homeContent()->president()['photoUrl'])->toEndWith('settings/foto.jpg');
});

it('links the president block to the published message page only', function () {
    setPresident();
    expect(homeContent()->president()['url'])->toBeNull();

    $about = Page::factory()->published()->create(['title' => 'Hakkımızda', 'slug' => 'hakkimizda']);
    $page = Page::factory()->create(['title' => 'Başkan\'dan Mesaj', 'slug' => 'baskandan-mesaj', 'parent_id' => $about->id]);
    expect(homeContent()->president()['url'])->toBeNull();

    $page->update(['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);
    expect(homeContent()->president()['url'])->toBe('/hakkimizda/baskandan-mesaj');

    $about->update(['status' => PublishStatus::Draft]);
    expect(homeContent()->president()['url'])->toBeNull();
});

it('hides a blank public benefit text', function () {
    expect(homeContent()->publicBenefitText())->toBeString();

    $settings = app(HomepageSettings::class);
    $settings->public_benefit_text = '';
    $settings->save();

    expect(homeContent()->publicBenefitText())->toBeNull();
});

it('seeds eight services in order and the president once, without touching stats', function () {
    $this->seed(HomepageContentSeeder::class);
    $this->seed(HomepageContentSeeder::class);

    expect(Service::query()->count())->toBe(8)
        ->and(Service::query()->ordered()->pluck('title')->first())->toBe('Burs Programları')
        ->and(Service::query()->ordered()->pluck('title')->last())->toBe('Üye Avantaj Anlaşmaları')
        ->and(Service::query()->where('title', 'Burs Programları')->value('link'))->toBe('/burs')
        ->and(Stat::query()->count())->toBe(0)
        ->and(homeContent()->president()['name'])->toBe('Mehmet Genç')
        ->and(homeContent()->president()['title'])->toBe('Yönetim Kurulu Başkanı');
});

it('takes the president name from the chair of the board when there is one', function () {
    $this->seed(BoardsSeeder::class);
    BoardMember::factory()->chair()->create([
        'person_id' => Person::factory()->create(['name' => 'Kurul Başkanı'])->id,
        'board_id' => Board::query()->where('slug', 'yonetim-kurulu')->value('id'),
    ]);

    $this->seed(HomepageContentSeeder::class);

    expect(homeContent()->president()['name'])->toBe('Kurul Başkanı');
});

it('does not overwrite edited services or president settings', function () {
    $this->seed(HomepageContentSeeder::class);
    Service::query()->where('title', 'Networking')->update(['description' => 'Panelde düzenlendi.']);
    Service::query()->where('title', 'Kariyer Desteği')->firstOrFail()->delete();
    setPresident(['name' => 'Yeni Başkan', 'title' => 'Başkan', 'quote' => 'Yeni alıntı.']);

    $this->seed(HomepageContentSeeder::class);

    expect(Service::query()->count())->toBe(7)
        ->and(Service::withTrashed()->count())->toBe(8)
        ->and(Service::query()->where('title', 'Networking')->value('description'))->toBe('Panelde düzenlendi.')
        ->and(homeContent()->president())->toMatchArray(['name' => 'Yeni Başkan', 'title' => 'Başkan', 'quote' => 'Yeni alıntı.']);
});

it('does not seed services into a table that already has some', function () {
    Service::factory()->create(['title' => 'Mevcut']);

    $this->seed(HomepageContentSeeder::class);

    expect(Service::query()->count())->toBe(1);
});

function homeImage(object $model, string $collection, ?int $width = null): void
{
    static $counter = 0;

    // Each image gets its own width, so that gallery photos are not taken for repeats of one frame.
    $path = sys_get_temp_dir().'/home-content-'.uniqid().'.png';
    $image = imagecreatetruecolor($width ?? 64 + $counter++, 48);
    imagepng($image, $path);
    imagedestroy($image);
    $model->addMedia($path)->toMediaCollection($collection);
}

it('takes gallery photos round-robin from published galleries only', function () {
    // Two galleries with two photos each: the round-robin takes one from each gallery first.
    $first = Gallery::factory()->published()->create(['title' => 'Birinci galeri', 'published_at' => now()->subDay()]);
    $second = Gallery::factory()->published()->create(['title' => 'İkinci galeri', 'published_at' => now()->subDays(2)]);
    $draft = Gallery::factory()->create(['title' => 'Taslak galeri']);

    foreach ([$first, $second, $draft] as $gallery) {
        foreach ([1, 2] as $order) {
            $item = GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'alt' => 'Galeri fotoğrafı', 'sort_order' => $order]);
            homeImage($item, 'image');
        }
    }

    $photos = homeContent()->galleryPhotos();

    expect($photos)->toHaveCount(4)
        ->and(array_column($photos, 'galleryTitle'))->toBe(['Birinci galeri', 'İkinci galeri', 'Birinci galeri', 'İkinci galeri'])
        ->and($photos[0])->toHaveKeys(['url', 'srcset', 'alt', 'galleryTitle', 'galleryUrl'])
        ->and($photos[0]['alt'])->toBe('Galeri fotoğrafı')
        ->and($photos[0]['galleryUrl'])->toBeNull()
        ->and(homeContent()->galleryPhotos(3))->toHaveCount(3);
});

it('skips truncated and repeated gallery photos and still fills the limit', function () {
    $first = Gallery::factory()->published()->create(['title' => '30. YIL İFTARI', 'published_at' => now()->subDay()]);
    $second = Gallery::factory()->published()->create(['title' => 'MÜMDER 30. YIL İFTARI', 'published_at' => now()->subDays(2)]);

    // The same 70x48 photo in both galleries, a truncated one in the first and two other photos.
    $shared = fn (Gallery $gallery, int $order) => homeImage(GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => $order]), 'image', 70);
    $shared($first, 1);
    $shared($second, 1);

    $broken = GalleryItem::factory()->create(['gallery_id' => $first->id, 'sort_order' => 2]);
    homeImage($broken, 'image', 80);
    $broken->getFirstMedia('image')->setCustomProperty('truncated', true)->save();

    homeImage(GalleryItem::factory()->create(['gallery_id' => $first->id, 'sort_order' => 3]), 'image', 90);
    homeImage(GalleryItem::factory()->create(['gallery_id' => $second->id, 'sort_order' => 2]), 'image', 100);

    $photos = homeContent()->galleryPhotos(3);

    expect($photos)->toHaveCount(3)
        ->and(array_column($photos, 'galleryTitle'))->toBe(['30. YIL İFTARI', 'MÜMDER 30. YIL İFTARI', '30. YIL İFTARI'])
        ->and(array_column($photos, 'ratio'))->toEqualWithDelta([70 / 48, 100 / 48, 90 / 48], 0.0001);
});

it('loads no more gallery items than the photo limit per gallery', function () {
    $gallery = Gallery::factory()->published()->create(['title' => 'Büyük galeri']);

    foreach (range(1, 20) as $order) {
        GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'sort_order' => $order]);
    }

    DB::enableQueryLog();
    homeContent()->galleryPhotos(4);
    $itemQueries = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'gallery_items'));
    DB::disableQueryLog();

    expect($itemQueries)->toHaveCount(1)
        ->and($itemQueries->first()['query'])->toContain('<= 8');
});

it('lists only alumni with a photo, featured first', function () {
    $plain = Alumnus::factory()->create(['current_position' => 'Avukat']);
    $plain->person->update(['name' => 'Fotoğraflı Mezun']);
    homeImage($plain->person, 'photo');

    $featured = Alumnus::factory()->create(['is_featured' => true, 'current_position' => null]);
    $featured->person->update(['name' => 'Öne Çıkan Mezun', 'title' => 'Mühendis']);
    homeImage($featured->person, 'photo');

    Alumnus::factory()->create(['person_id' => Person::factory()->create(['name' => 'Fotoğrafsız Mezun'])->id]);

    $alumni = homeContent()->alumni();

    expect(array_column($alumni, 'name'))->toBe(['Öne Çıkan Mezun', 'Fotoğraflı Mezun'])
        ->and($alumni[0])->toHaveKeys(['name', 'title', 'photoUrl', 'photoSrcset', 'photoAlt'])
        ->and($alumni[0]['title'])->toBe('Mühendis')
        ->and($alumni[1]['title'])->toBe('Avukat')
        ->and(homeContent()->alumni(1))->toHaveCount(1);
});

it('lists upcoming published events only', function () {
    Event::factory()->published()->create(['title' => 'Yaklaşan etkinlik', 'starts_at' => now()->addWeek(), 'location' => 'Ankara']);
    Event::factory()->published()->create(['title' => 'Geçmiş etkinlik', 'starts_at' => now()->subWeek()]);
    Event::factory()->create(['title' => 'Taslak etkinlik', 'starts_at' => now()->addDays(2)]);

    $events = homeContent()->events();

    expect(array_column($events, 'title'))->toBe(['Yaklaşan etkinlik'])
        ->and($events[0])->toHaveKeys(['title', 'url', 'startsAt', 'endsAt', 'location', 'imageUrl', 'imageSrcset', 'imageAlt', 'upcoming'])
        ->and($events[0]['upcoming'])->toBeTrue()
        ->and($events[0]['location'])->toBe('Ankara');
});

it('gives every event its public address', function () {
    $event = Event::factory()->published()->create(['title' => 'Adresli etkinlik', 'starts_at' => now()->addWeek()]);

    expect(homeContent()->events()[0]['url'])->toBe($event->url())->and($event->url())->toStartWith('/');
});

it('leaves possible duplicate events out of the home page, upcoming and past', function () {
    $original = Event::factory()->published()->create(['title' => 'Asıl etkinlik', 'starts_at' => now()->addWeek()]);
    $duplicate = Event::factory()->published()->create(['title' => 'Mükerrer etkinlik', 'starts_at' => now()->addDays(2)]);
    $duplicate->forceFill(['possible_duplicate_of_id' => $original->id])->save();

    expect(array_column(homeContent()->events(), 'title'))->toBe(['Asıl etkinlik']);

    Event::query()->whereKey($original->id)->update(['starts_at' => now()->subWeeks(2), 'ends_at' => null]);
    Event::query()->whereKey($duplicate->id)->update(['starts_at' => now()->subWeek(), 'ends_at' => null]);

    expect(array_column(homeContent()->events(), 'title'))->toBe(['Asıl etkinlik']);
});

it('falls back to the latest three past events when none is upcoming', function () {
    foreach ([1, 2, 3, 4] as $weeks) {
        Event::factory()->published()->create(['title' => "Geçmiş {$weeks}", 'starts_at' => now()->subWeeks($weeks)]);
    }

    $events = homeContent()->events();

    expect(array_column($events, 'title'))->toBe(['Geçmiş 1', 'Geçmiş 2', 'Geçmiş 3'])
        ->and($events[0]['upcoming'])->toBeFalse();
});

it('leaves out partner institutions whose benefit has expired', function () {
    PartnerInstitution::factory()->create(['name' => 'Kurum', 'url' => 'https://example.com']);
    PartnerInstitution::factory()->create(['name' => 'Süresi dolmuş', 'valid_until' => now()->subDay()]);

    $partners = homeContent()->partners();

    expect(array_column($partners, 'name'))->toBe(['Kurum'])
        ->and($partners[0])->toMatchArray(['url' => 'https://example.com'])
        ->and($partners[0])->toHaveKeys(['name', 'logoUrl', 'logoAlt', 'url']);
});

it('builds four quick links with fixed fallback addresses while the pages are missing', function () {
    $links = homeContent()->quickLinks();

    expect(array_column($links, 'title'))->toBe(['Burs Başvurusu', 'Üye Ol', 'Etkinlikler', 'Destek Ol'])
        ->and(array_column($links, 'url'))->toBe(['/burs/burs-basvurusu', '/uye-ol', '/faaliyetler/etkinlikler', '/destek-ol'])
        ->and($links[0])->toHaveKeys(['title', 'description', 'url']);
});

it('keeps the fixed quick link addresses whatever the pages look like, also when the same slug lives in another branch', function () {
    $scholarship = Page::factory()->create(['title' => 'Burs', 'slug' => 'burs']);
    Page::factory()->create(['title' => 'Burs Başvurusu', 'slug' => 'burs-basvurusu', 'parent_id' => $scholarship->id]);
    $support = Page::factory()->published()->create(['title' => 'Destek', 'slug' => 'destek']);
    Page::factory()->published()->create(['title' => 'Destek Ol', 'slug' => 'destek-ol', 'parent_id' => $support->id]);
    Page::factory()->create(['title' => 'Üye Ol', 'slug' => 'uye-ol']);

    expect(array_column(homeContent()->quickLinks(), 'url'))
        ->toBe(['/burs/burs-basvurusu', '/uye-ol', '/faaliyetler/etkinlikler', '/destek-ol']);
});
