<?php

use App\Enums\PublishStatus;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Page;
use App\Models\Person;
use App\Models\Service;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use App\Support\HomeContent;
use Database\Seeders\BoardsSeeder;
use Database\Seeders\HomepageContentSeeder;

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
