<?php

use App\Models\Event;

it('splits events into upcoming (soonest first) and past (newest first) by the clock', function () {
    Event::factory()->published()->create(['title' => 'Uzak', 'starts_at' => now()->addDays(10)]);
    Event::factory()->published()->create(['title' => 'Yakın', 'starts_at' => now()->addDays(2)]);
    Event::factory()->published()->create(['title' => 'Sürüyor', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
    Event::factory()->published()->create(['title' => 'Geçen hafta', 'starts_at' => now()->subDays(7)]);
    Event::factory()->published()->create(['title' => 'Geçen ay', 'starts_at' => now()->subDays(30)]);

    $response = $this->get('/faaliyetler/etkinlikler')->assertOk();

    expect($response->viewData('upcoming')->pluck('title')->all())->toBe(['Sürüyor', 'Yakın', 'Uzak'])
        ->and($response->viewData('past')->pluck('title')->all())->toBe(['Geçen hafta', 'Geçen ay']);
});

it('moves an event to the past once it has ended without any manual step', function () {
    $event = Event::factory()->published()->create(['starts_at' => now()->addHour()]);

    expect($this->get('/faaliyetler/etkinlikler')->viewData('upcoming')->modelKeys())->toBe([$event->id]);

    $this->travel(2)->hours();

    $response = $this->get('/faaliyetler/etkinlikler');

    expect($response->viewData('upcoming'))->toBeEmpty()
        ->and($response->viewData('past')->modelKeys())->toBe([$event->id]);
});

it('paginates past events by 12', function () {
    foreach (range(1, 13) as $i) {
        Event::factory()->published()->create(['title' => "Etkinlik {$i}", 'starts_at' => now()->subDays($i)]);
    }

    expect($this->get('/faaliyetler/etkinlikler')->viewData('past'))->toHaveCount(12)
        ->and($this->get('/faaliyetler/etkinlikler?page=2')->viewData('past'))->toHaveCount(1);
});

it('leaves out drafts, scheduled, deleted events and possible duplicates', function () {
    $original = Event::factory()->published()->create(['title' => 'Asıl', 'starts_at' => now()->addDay()]);
    Event::factory()->published()->create(['title' => 'Mükerrer', 'starts_at' => now()->addDay()])
        ->forceFill(['possible_duplicate_of_id' => $original->id])->save();
    Event::factory()->create(['title' => 'Taslak', 'starts_at' => now()->addDay()]);
    Event::factory()->scheduled()->create(['title' => 'Zamanlanmış', 'starts_at' => now()->addDay()]);
    Event::factory()->published()->create(['title' => 'Silinmiş', 'starts_at' => now()->addDay()])->delete();

    expect($this->get('/faaliyetler/etkinlikler')->viewData('upcoming')->pluck('title')->all())->toBe(['Asıl']);
});

it('shows an event with its tab title, dates, location and state', function () {
    $upcoming = Event::factory()->published()->create([
        'title' => 'Mezunlar Buluşması', 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2), 'location' => 'Göztepe Kampüsü',
    ]);
    $past = Event::factory()->published()->create(['title' => 'Geçmiş Gezi', 'starts_at' => now()->subDays(3)]);

    $response = $this->get($upcoming->url())->assertOk()
        ->assertSee('<title>Mezunlar Buluşması | MÜMDER</title>', false)
        ->assertSee('Göztepe Kampüsü')
        ->assertSee('Bitiş:')
        ->assertSee('Yaklaşan etkinlik');

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and($response->viewData('hasEnded'))->toBeFalse()
        ->and($response->viewData('breadcrumbs'))->toBe([
            ['label' => 'Faaliyetler', 'url' => null],
            ['label' => 'Etkinlikler', 'url' => '/faaliyetler/etkinlikler'],
            ['label' => 'Mezunlar Buluşması', 'url' => $upcoming->url()],
        ]);

    $this->get($past->url())->assertOk()->assertSee('Geçmiş etkinlik')->assertDontSee('Bitiş:');
});

it('answers 404 for a draft, scheduled, deleted or unknown event', function () {
    $draft = Event::factory()->create();
    $scheduled = Event::factory()->scheduled()->create();
    $deleted = Event::factory()->published()->create();
    $deleted->delete();

    foreach ([$draft, $scheduled, $deleted] as $event) {
        $this->get('/faaliyetler/etkinlikler/'.$event->slug)->assertNotFound();
    }

    $this->get('/faaliyetler/etkinlikler/yok')->assertNotFound();
});

it('matches Event::url() with the named route', function () {
    $event = Event::factory()->published()->create(['slug' => 'buluşma']);

    expect($event->url())->toBe(route('etkinlikler.show', ['slug' => $event->slug], absolute: false))
        ->and(route('etkinlikler.index', absolute: false))->toBe('/faaliyetler/etkinlikler');
});
