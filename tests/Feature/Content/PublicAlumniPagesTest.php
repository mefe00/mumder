<?php

use App\Models\AlumniStory;
use App\Models\Alumnus;
use App\Models\PartnerInstitution;
use App\Models\Person;

function publicAlumniTestPhoto(Person $person): void
{
    $path = sys_get_temp_dir().'/alumni-'.uniqid().'.png';
    $image = imagecreatetruecolor(32, 24);
    imagepng($image, $path);
    imagedestroy($image);
    $person->addMedia($path)->toMediaCollection('photo');
}

it('lists alumni featured first, then in the panel order, with their data', function () {
    $second = Alumnus::factory()->create(['sort_order' => 2, 'current_position' => 'İkinci görev', 'graduation_year' => 2001]);
    $first = Alumnus::factory()->create(['sort_order' => 1]);
    $featured = Alumnus::factory()->featured()->create(['sort_order' => 9]);
    publicAlumniTestPhoto($featured->person);

    $response = $this->get('/mezunlar/degerli-mezunlarimiz')->assertOk()
        ->assertSee('<title>Değerli Mezunlarımız | MÜMDER</title>', false);

    $alumni = $response->viewData('alumni');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and(array_column($alumni, 'name'))->toBe([$featured->person->name, $first->person->name, $second->person->name])
        ->and($alumni[0]['photoUrl'])->toBeString()
        ->and($alumni[1]['photoUrl'])->toBeNull()
        ->and($alumni[2])->toMatchArray(['position' => 'İkinci görev', 'graduationYear' => 2001])
        ->and($alumni[0])->toHaveKeys(['name', 'position', 'faculty', 'department', 'graduationYear', 'photoUrl', 'photoSrcset', 'photoAlt']);
});

it('leaves out deleted alumni and alumni whose person was deleted', function () {
    $kept = Alumnus::factory()->create();
    Alumnus::factory()->create()->delete();
    Alumnus::factory()->create()->person->delete();

    expect(array_column($this->get('/mezunlar/degerli-mezunlarimiz')->viewData('alumni'), 'name'))->toBe([$kept->person->name]);
});

it('answers 200 with an empty state when there are no alumni', function () {
    $this->get('/mezunlar/degerli-mezunlarimiz')->assertOk()->assertSee('Henüz kayıt yok');
});

it('lists published stories newest first with 12 per page', function () {
    foreach (range(1, 13) as $i) {
        AlumniStory::factory()->published()->create(['title' => "Hikâye {$i}", 'published_at' => now()->subDays(20 - $i)]);
    }
    AlumniStory::factory()->create(['title' => 'Taslak']);
    AlumniStory::factory()->scheduled()->create(['title' => 'Zamanlanmış']);
    AlumniStory::factory()->published()->create(['title' => 'Silinmiş'])->delete();

    $first = $this->get('/mezunlar/mezun-hikayeleri')->assertOk()->viewData('stories');

    expect($first)->toHaveCount(12)
        ->and($first->first()->title)->toBe('Hikâye 13')
        ->and($this->get('/mezunlar/mezun-hikayeleri?page=2')->viewData('stories')->pluck('title')->all())->toBe(['Hikâye 1']);
});

it('answers 200 with an empty state when there are no stories', function () {
    $this->get('/mezunlar/mezun-hikayeleri')->assertOk()->assertSee('Henüz hikâye yok');
});

it('shows a story with the alumnus and the person', function () {
    $alumnus = Alumnus::factory()->create(['current_position' => 'Genel Müdür']);
    $story = AlumniStory::factory()->published()->create(['alumni_id' => $alumnus->id, 'title' => 'Bir Başarı Hikâyesi']);

    $response = $this->get($story->url())->assertOk()
        ->assertSee('<title>Bir Başarı Hikâyesi | MÜMDER</title>', false)
        ->assertSee($alumnus->person->name)
        ->assertSee('Genel Müdür');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and($response->viewData('alumnus')->is($alumnus))->toBeTrue()
        ->and($response->viewData('person')->is($alumnus->person))->toBeTrue()
        ->and($response->viewData('breadcrumbs'))->toBe([
            ['label' => 'Mezunlar', 'url' => null],
            ['label' => 'Mezun Hikâyeleri', 'url' => '/mezunlar/mezun-hikayeleri'],
            ['label' => 'Bir Başarı Hikâyesi', 'url' => $story->url()],
        ]);
});

it('does not show a deleted person on a story', function () {
    $story = AlumniStory::factory()->published()->create();
    $story->alumnus->person->delete();

    $response = $this->get($story->url())->assertOk();

    expect($response->viewData('person'))->toBeNull();
});

it('answers 404 for a draft, scheduled, deleted or unknown story', function () {
    $draft = AlumniStory::factory()->create();
    $scheduled = AlumniStory::factory()->scheduled()->create();
    $deleted = AlumniStory::factory()->published()->create();
    $deleted->delete();

    foreach ([$draft, $scheduled, $deleted] as $story) {
        $this->get('/mezunlar/mezun-hikayeleri/'.$story->slug)->assertNotFound();
    }

    $this->get('/mezunlar/mezun-hikayeleri/yok')->assertNotFound();
});

it('matches AlumniStory::url() with the named route', function () {
    $story = AlumniStory::factory()->published()->create(['title' => 'Bir Hikâye']);

    expect($story->url())->toBe(route('mezun-hikayeleri.show', ['slug' => $story->slug], absolute: false))
        ->and($story->url())->toStartWith('/mezunlar/mezun-hikayeleri/')
        ->and(route('mezunlar.index', absolute: false))->toBe('/mezunlar/degerli-mezunlarimiz');
});

it('lists the partner institutions that are not expired, in the panel order', function () {
    PartnerInstitution::factory()->create(['name' => 'İkinci', 'sort_order' => 2, 'valid_until' => today()]);
    PartnerInstitution::factory()->create(['name' => 'Birinci', 'sort_order' => 1, 'valid_until' => null, 'benefit' => '%10 indirim', 'url' => 'https://example.org']);
    PartnerInstitution::factory()->expired()->create(['name' => 'Süresi dolmuş']);
    PartnerInstitution::factory()->create(['name' => 'Silinmiş'])->delete();

    $response = $this->get('/mezunlar/anlasmali-kurumlar')->assertOk()
        ->assertSee('<title>Anlaşmalı Kurumlar | MÜMDER</title>', false)
        ->assertSee('%10 indirim');

    $partners = $response->viewData('partners');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and(array_column($partners, 'name'))->toBe(['Birinci', 'İkinci'])
        ->and($partners[0])->toHaveKeys(['name', 'category', 'benefit', 'url', 'logoUrl', 'logoSrcset', 'logoAlt', 'validUntil'])
        ->and($partners[0]['url'])->toBe('https://example.org');
});

it('names the partner institutions route', function () {
    expect(route('anlasmali-kurumlar.index', absolute: false))->toBe('/mezunlar/anlasmali-kurumlar');
});
