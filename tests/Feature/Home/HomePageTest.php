<?php

use App\Models\Post;
use App\Models\Service;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use Illuminate\Database\Eloquent\Collection;

function homeSettings(array $values): void
{
    $settings = app(HomepageSettings::class);

    foreach ($values as $key => $value) {
        $settings->{$key} = $value;
    }

    $settings->save();
}

function seedAllHomeSections(): void
{
    Post::factory()->published()->create(['title' => 'Öne çıkan haber', 'is_featured' => true]);
    Post::factory()->published()->create(['title' => 'Sıradan haber', 'published_at' => now()->subDays(2)]);
    Stat::factory()->create();
    Service::factory()->create();
    homeSettings(['president_name' => 'Ad Soyad', 'president_quote' => 'Bir alıntı.']);
}

it('answers 200 on / with a single h1 and the route name home', function () {
    $response = $this->get('/')->assertOk();

    $document = new DOMDocument;
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?>'.$response->getContent());
    libxml_clear_errors();

    expect(route('home', absolute: false))->toBe('/')
        ->and($document->getElementsByTagName('h1')->length)->toBe(1)
        ->and($document->getElementsByTagName('h1')->item(0)->textContent)->toBe('Marmara Üniversitesi Mezun ve Mensupları Derneği');
});

it('does not show draft, scheduled or duplicate posts', function () {
    $original = Post::factory()->published()->create(['title' => 'Asıl haber']);
    Post::factory()->published()->create(['title' => 'Mükerrer haber'])
        ->forceFill(['possible_duplicate_of_id' => $original->id])->save();
    Post::factory()->create(['title' => 'Taslak haber']);
    Post::factory()->scheduled()->create(['title' => 'Zamanlanmış haber']);

    $posts = $this->get('/')->assertOk()->viewData('latestPosts')->merge($this->get('/')->viewData('slides'));

    expect($posts->pluck('title')->all())->toContain('Asıl haber')
        ->not->toContain('Mükerrer haber', 'Taslak haber', 'Zamanlanmış haber');
});

it('does not repeat slider posts in the latest news', function () {
    Post::factory()->published()->create(['title' => 'Öne çıkan', 'is_featured' => true]);
    foreach (range(1, 3) as $i) {
        Post::factory()->published()->create(['title' => "Haber {$i}", 'published_at' => now()->subDays($i)]);
    }

    $response = $this->get('/')->assertOk();

    expect($response->viewData('slides')->pluck('title')->all())->toBe(['Öne çıkan'])
        ->and($response->viewData('latestPosts')->pluck('title')->all())->toBe(['Haber 1', 'Haber 2', 'Haber 3']);
});

it('sends the view variables with their types', function () {
    seedAllHomeSections();

    $data = $this->get('/')->assertOk()->original->getData();

    expect($data['slides'])->toBeInstanceOf(Collection::class)
        ->and($data['latestPosts'])->toBeInstanceOf(Collection::class)
        ->and($data['stats'])->toBeArray()
        ->and($data['services'])->toBeArray()
        ->and($data['president'])->toBeArray()
        ->and($data['publicBenefitText'])->toBeString()
        ->and($data['sections'])->toBeArray();
});

it('prints every section marker when all sections are on and have data', function () {
    seedAllHomeSections();

    $response = $this->get('/')->assertOk();

    foreach (array_keys(HomepageSettings::SECTIONS) as $section) {
        $response->assertSee('data-section="'.$section.'"', false);
    }
});

it('leaves out a section that is switched off', function (string $section) {
    seedAllHomeSections();
    $sections = app(HomepageSettings::class)->sections;
    $sections[$section] = false;
    homeSettings(['sections' => $sections]);

    $response = $this->get('/')->assertOk()->assertDontSee('data-section="'.$section.'"', false);

    foreach (array_diff(array_keys(HomepageSettings::SECTIONS), [$section]) as $other) {
        $response->assertSee('data-section="'.$other.'"', false);
    }
})->with(array_keys(HomepageSettings::SECTIONS));

it('sends empty data for a section that is switched off', function () {
    seedAllHomeSections();
    homeSettings(['sections' => array_map(fn () => false, HomepageSettings::SECTIONS)]);

    $response = $this->get('/')->assertOk();

    expect($response->viewData('slides'))->toBeEmpty()
        ->and($response->viewData('latestPosts'))->toBeEmpty()
        ->and($response->viewData('stats'))->toBe([])
        ->and($response->viewData('services'))->toBe([])
        ->and($response->viewData('president'))->toBeNull()
        ->and($response->viewData('publicBenefitText'))->toBeNull();
});

it('shows the latest news even when the slider is off, without hiding slider posts', function () {
    Post::factory()->published()->create(['title' => 'Öne çıkan', 'is_featured' => true, 'published_at' => now()->subHour()]);
    Post::factory()->published()->create(['title' => 'Diğer', 'published_at' => now()->subDays(2)]);
    $sections = app(HomepageSettings::class)->sections;
    $sections['slider'] = false;
    homeSettings(['sections' => $sections]);

    $titles = $this->get('/')->assertOk()->viewData('latestPosts')->pluck('title')->all();

    expect($titles)->toBe(['Öne çıkan', 'Diğer']);
});

it('prints no stats, services or president section while they are empty', function () {
    $response = $this->get('/')->assertOk()
        ->assertDontSee('data-section="stats"', false)
        ->assertDontSee('data-section="services"', false)
        ->assertDontSee('data-section="president"', false)
        ->assertDontSee('data-section="slider"', false)
        ->assertDontSee('data-section="latest_news"', false);

    expect($response->viewData('stats'))->toBe([])
        ->and($response->viewData('president'))->toBeNull();
});
