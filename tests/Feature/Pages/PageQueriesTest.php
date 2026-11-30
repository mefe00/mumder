<?php

use App\Enums\PageTemplate;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Page;
use App\Models\Person;
use App\Models\Representative;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withoutVite());

function queryTestPage(string $slug, PageTemplate $template, array $options = []): void
{
    Page::factory()->published()->create(['title' => ucfirst($slug), 'slug' => $slug, 'template' => $template, 'template_options' => $options]);
}

function queryTestPhoto(Person $person): void
{
    $path = sys_get_temp_dir().'/page-queries-'.uniqid().'.png';
    $image = imagecreatetruecolor(32, 24);
    imagepng($image, $path);
    imagedestroy($image);
    $person->addMedia($path)->toMediaCollection('photo');
}

function countQueries(string $path): int
{
    test()->get($path)->assertOk(); // warm-up: settings and other per-process caches are loaded here

    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->get($path)->assertOk();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

it('keeps the query count of a board page independent of the number of members', function () {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu']);
    queryTestPage('kurul', PageTemplate::Board, ['board_id' => $board->id]);

    $addMembers = function (int $count) use ($board): void {
        for ($i = 0; $i < $count; $i++) {
            $person = Person::factory()->create();
            queryTestPhoto($person);
            BoardMember::factory()->create(['board_id' => $board->id, 'person_id' => $person->id, 'sort_order' => $i]);
        }
    };

    $addMembers(2);
    $few = countQueries('/kurul');
    $addMembers(18);
    $many = countQueries('/kurul');

    expect($many)->toBe($few)->and($many)->toBeLessThan(40);
});

it('keeps the query count of a representatives page independent of the number of representatives', function () {
    queryTestPage('il-temsilcilikleri', PageTemplate::Representatives, ['scope' => 'il']);

    $addRepresentatives = function (int $count): void {
        for ($i = 0; $i < $count; $i++) {
            $person = Person::factory()->create();
            queryTestPhoto($person);
            Representative::factory()->create(['location_name' => 'Şehir '.($i % 5), 'person_id' => $person->id, 'sort_order' => $i]);
        }
    };

    $addRepresentatives(3);
    $few = countQueries('/il-temsilcilikleri');
    $addRepresentatives(27);
    $many = countQueries('/il-temsilcilikleri');

    expect($many)->toBe($few)->and($many)->toBeLessThan(40);
});

it('keeps the query count of a founders page independent of the number of founders and former chairs', function () {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu']);
    queryTestPage('kurucular', PageTemplate::Founders);

    $add = function (int $count) use ($board): void {
        for ($i = 0; $i < $count; $i++) {
            $founder = Person::factory()->founder()->create();
            queryTestPhoto($founder);
            $chair = Person::factory()->create();
            queryTestPhoto($chair);
            BoardMember::factory()->chair()->term(1990 + $i, 1991 + $i)->create(['board_id' => $board->id, 'person_id' => $chair->id]);
        }
    };

    $add(2);
    $few = countQueries('/kurucular');
    $add(8);
    $many = countQueries('/kurucular');

    expect($many)->toBe($few)->and($many)->toBeLessThan(40);
});
