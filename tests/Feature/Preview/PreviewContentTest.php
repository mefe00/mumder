<?php

use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Person;
use App\Models\Post;
use App\Models\Service;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use App\Support\Preview\PreviewContent;
use Illuminate\Support\Facades\DB;

function previewContent(): PreviewContent
{
    return app(PreviewContent::class);
}

it('falls back to the latest published posts when none is featured', function () {
    foreach (range(1, 6) as $i) {
        Post::factory()->published()->create(['title' => "Haber {$i}", 'published_at' => now()->subDays(10 - $i)]);
    }

    $slider = previewContent()->sliderPosts();

    expect($slider)->toHaveCount(5)
        ->and($slider->pluck('title')->all())->toBe(['Haber 6', 'Haber 5', 'Haber 4', 'Haber 3', 'Haber 2']);
});

it('prefers featured posts in the slider', function () {
    Post::factory()->published()->create(['title' => 'Sıradan']);
    Post::factory()->published()->create(['title' => 'Öne çıkan', 'is_featured' => true]);
    Post::factory()->published()->create(['title' => 'Süresi dolmuş', 'is_featured' => true, 'featured_until' => now()->subDay()]);

    expect(previewContent()->sliderPosts()->pluck('title')->all())->toBe(['Öne çıkan']);
});

it('never shows draft or scheduled posts', function () {
    Post::factory()->published()->create(['title' => 'Yayında haber']);
    Post::factory()->create(['title' => 'Taslak haber']);
    Post::factory()->scheduled()->create(['title' => 'Zamanlanmış haber']);
    Post::factory()->create(['title' => 'Taslak öne çıkan', 'is_featured' => true]);

    $content = previewContent();

    expect($content->sliderPosts()->pluck('title')->all())->toBe(['Yayında haber'])
        ->and($content->latestPosts(10)->pluck('title')->all())->not->toContain('Taslak haber', 'Zamanlanmış haber');

    foreach (['/_onizleme/yon-a', '/_onizleme/yon-b'] as $path) {
        $this->get($path)->assertOk()
            ->assertSee('Yayında haber')
            ->assertDontSee('Taslak haber')
            ->assertDontSee('Zamanlanmış haber')
            ->assertDontSee('Taslak öne çıkan');
    }
});

it('leaves out posts flagged as possible duplicates', function () {
    $original = Post::factory()->published()->create(['title' => 'Asıl haber', 'published_at' => now()->subDays(30)]);
    // Not mass assignable: set by the import only.
    Post::factory()->published()->create(['title' => 'Mükerrer haber', 'published_at' => now()->subDay()])
        ->forceFill(['possible_duplicate_of_id' => $original->id])->save();
    Post::factory()->published()->create(['title' => 'Mükerrer öne çıkan', 'is_featured' => true])
        ->forceFill(['possible_duplicate_of_id' => $original->id])->save();

    foreach (range(1, 6) as $i) {
        Post::factory()->published()->create(['title' => "Haber {$i}", 'published_at' => now()->subDays(20 - $i)]);
    }

    $content = previewContent();

    expect($content->sliderPosts()->pluck('title')->all())->not->toContain('Mükerrer haber', 'Mükerrer öne çıkan')
        ->and($content->latestPosts(10)->pluck('title')->all())->not->toContain('Mükerrer haber', 'Mükerrer öne çıkan')
        ->and($content->latestPosts(10)->pluck('title')->all())->toContain('Asıl haber');

    $this->get('/_onizleme/yon-a')->assertDontSee('Mükerrer');
});

it('does not repeat slider posts in the latest posts', function () {
    foreach (range(1, 8) as $i) {
        Post::factory()->published()->create(['title' => "Haber {$i}", 'published_at' => now()->subDays(20 - $i)]);
    }

    $content = previewContent();
    $sliderIds = $content->sliderPosts()->modelKeys();
    $latest = $content->latestPosts(4);

    expect($latest->modelKeys())->not->toContain(...$sliderIds)
        ->and($latest->pluck('title')->all())->toBe(['Haber 3', 'Haber 2', 'Haber 1']);
});

it('falls back to marked placeholders for stats and services', function () {
    $content = previewContent();

    expect($content->stats())->toHaveCount(4)
        ->and(collect($content->stats())->every(fn (array $stat) => $stat['placeholder'] === true && $stat['value'] === '000'))->toBeTrue()
        ->and($content->services())->toHaveCount(6)
        ->and(collect($content->services())->every(fn (array $service) => $service['placeholder'] === true))->toBeTrue()
        ->and($content->services()[0]['title'])->toBe('Hizmet başlığı 1');

    Stat::factory()->create(['label' => 'Gerçek rakam', 'value' => '1.250', 'suffix' => '+']);
    Service::factory()->create(['title' => 'Gerçek hizmet', 'description' => 'Açıklama', 'link' => '/burs']);

    $content = previewContent();

    expect($content->stats())->toBe([['label' => 'Gerçek rakam', 'value' => '1.250', 'suffix' => '+', 'placeholder' => false]])
        ->and($content->services())->toBe([['title' => 'Gerçek hizmet', 'description' => 'Açıklama', 'link' => '/burs', 'placeholder' => false]]);
});

it('keeps stats and services in their sort order', function () {
    Stat::factory()->create(['label' => 'İkinci', 'sort_order' => 2]);
    Stat::factory()->create(['label' => 'Birinci', 'sort_order' => 1]);
    Service::factory()->create(['title' => 'B hizmet', 'sort_order' => 2]);
    Service::factory()->create(['title' => 'A hizmet', 'sort_order' => 1]);

    $content = previewContent();

    expect(array_column($content->stats(), 'label'))->toBe(['Birinci', 'İkinci'])
        ->and(array_column($content->services(), 'title'))->toBe(['A hizmet', 'B hizmet']);
});

it('marks the president as a placeholder until name and quote are filled', function () {
    $president = previewContent()->president();

    expect($president['placeholder'])->toBeTrue()
        ->and($president['name'])->toBe('Başkan Adı Soyadı')
        ->and($president['title'])->toBe('Yönetim Kurulu Başkanı')
        ->and($president['quote'])->not->toBe('')
        ->and($president['photoUrl'])->toBeNull();

    $settings = app(HomepageSettings::class);
    $settings->president_name = 'Gerçek Kişi';
    $settings->president_title = 'Başkan';
    $settings->president_quote = 'Gerçek alıntı.';
    $settings->president_photo_path = 'settings/foto.jpg';

    $president = (new PreviewContent($settings))->president();

    expect($president['placeholder'])->toBeFalse()
        ->and($president['name'])->toBe('Gerçek Kişi')
        ->and($president['quote'])->toBe('Gerçek alıntı.')
        ->and($president['photoUrl'])->toEndWith('settings/foto.jpg');
});

it('exposes the public benefit text from the settings', function () {
    $settings = app(HomepageSettings::class);
    $settings->public_benefit_text = 'Kamu yararı metni.';

    expect((new PreviewContent($settings))->publicBenefitText())->toBe('Kamu yararı metni.');
});

it('lists current board members with the chair first', function () {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu']);
    $member = BoardMember::factory()->for($board)->create(['person_id' => Person::factory()->create(['name' => 'Üye Kişi']), 'sort_order' => 1]);
    $chair = BoardMember::factory()->for($board)->chair()->create(['person_id' => Person::factory()->create(['name' => 'Başkan Kişi']), 'sort_order' => 2]);
    BoardMember::factory()->for($board)->term(2000, now()->year - 1)->create(['person_id' => Person::factory()->create(['name' => 'Eski Üye'])]);

    $members = previewContent()->boardMembers();

    expect($members->modelKeys())->toBe([$chair->id, $member->id])
        ->and($members->first()->relationLoaded('person'))->toBeTrue()
        ->and($members->first()->person->relationLoaded('media'))->toBeTrue();
});

it('shows the real board members on the board page and nobody from another board', function () {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu']);
    $other = Board::factory()->create(['name' => 'Denetim Kurulu']);
    BoardMember::factory()->for($board)->create(['person_id' => Person::factory()->create(['name' => 'Güncel Üye Adı'])]);
    BoardMember::factory()->for($board)->term(2000, now()->year - 1)->create(['person_id' => Person::factory()->create(['name' => 'Eski Dönem Adı'])]);
    BoardMember::factory()->for($other)->create(['person_id' => Person::factory()->create(['name' => 'Başka Kurul Adı'])]);

    foreach (['/_onizleme/yon-a/yonetim-kurulu', '/_onizleme/yon-b/yonetim-kurulu'] as $path) {
        $this->get($path)->assertOk()
            ->assertSee('Güncel Üye Adı')
            ->assertDontSee('Eski Dönem Adı')
            ->assertDontSee('Başka Kurul Adı');
    }
});

it('renders without a board and without any content', function () {
    expect(previewContent()->boardMembers())->toBeEmpty();

    $this->get('/_onizleme/yon-a/yonetim-kurulu')->assertOk();
    $this->get('/_onizleme/yon-b')->assertOk()->assertSee('Yer tutucu');
});

it('writes nothing to the database', function (string $path) {
    Post::factory()->published()->create();
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu']);
    BoardMember::factory()->for($board)->create();

    $writes = 0;
    DB::listen(function ($query) use (&$writes): void {
        if (preg_match('/^\s*(insert|update|delete)\b/i', $query->sql) === 1
            && preg_match('/`?(sessions|cache|cache_locks)`?/', $query->sql) !== 1) {
            $writes++;
        }
    });

    $this->get($path)->assertOk();

    expect($writes)->toBe(0);
})->with([
    '/_onizleme/yon-a',
    '/_onizleme/yon-b',
    '/_onizleme/yon-a/yonetim-kurulu',
    '/_onizleme/cerceve/375?yol=/_onizleme/yon-a',
]);
