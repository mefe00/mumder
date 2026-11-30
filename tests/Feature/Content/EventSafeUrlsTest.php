<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;

function eventWithRawUrls(?string $registration, ?string $map): Event
{
    $event = Event::factory()->create();
    DB::table('events')->where('id', $event->id)->update(['registration_url' => $registration, 'map_url' => $map]);

    return $event->refresh();
}

it('returns https and http addresses as they are', function () {
    $event = eventWithRawUrls('https://example.org/kayit', 'http://maps.example.org/yer?q=1');

    expect($event->safeRegistrationUrl())->toBe('https://example.org/kayit')
        ->and($event->safeMapUrl())->toBe('http://maps.example.org/yer?q=1');
});

it('returns null for javascript, invalid or empty addresses', function (?string $value) {
    $event = eventWithRawUrls($value, $value);

    expect($event->safeRegistrationUrl())->toBeNull()
        ->and($event->safeMapUrl())->toBeNull();
})->with([
    'javascript' => ['javascript:alert(1)'],
    'mixed case javascript' => ['JaVaScript:alert(1)'],
    'data' => ['data:text/html,<script>alert(1)</script>'],
    'not a url' => ['kayit sayfasi'],
    'relative' => ['/kayit'],
    'empty' => [''],
    'null' => [null],
]);
