<?php

use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\LegacyMapLookup;
use App\Models\Person;
use App\Models\Post;
use Illuminate\Support\Facades\DB;

it('reports a source row with no ledger entry as new', function () {
    $lookup = LegacyMap::lookup('uyeler', '1', Person::class);

    expect($lookup->isNew())->toBeTrue()
        ->and($lookup->state)->toBe(LegacyMapLookup::NEW)
        ->and($lookup->target)->toBeNull()
        ->and($lookup->sourceChanged('abc'))->toBeFalse();
});

it('finds the target after record', function () {
    $person = Person::factory()->create();

    LegacyMap::record('uyeler', '1', $person, 'hash-1');
    $lookup = LegacyMap::lookup('uyeler', '1', Person::class);

    expect($lookup->exists())->toBeTrue()
        ->and($lookup->state)->toBe(LegacyMapLookup::EXISTS)
        ->and($lookup->target?->is($person))->toBeTrue();
});

it('still finds a target in the trash', function () {
    $person = Person::factory()->create();
    LegacyMap::record('uyeler', '1', $person, 'hash-1');

    $person->delete();
    $lookup = LegacyMap::lookup('uyeler', '1', Person::class);

    expect($lookup->exists())->toBeTrue()
        ->and($lookup->target?->trashed())->toBeTrue();
});

it('reports a permanently deleted target as gone', function () {
    $person = Person::factory()->create();
    LegacyMap::record('uyeler', '1', $person, 'hash-1');

    $person->forceDelete();
    $lookup = LegacyMap::lookup('uyeler', '1', Person::class);

    expect($lookup->isGone())->toBeTrue()
        ->and($lookup->state)->toBe(LegacyMapLookup::GONE)
        ->and($lookup->target)->toBeNull()
        ->and(DB::table('legacy_map')->count())->toBe(1);
});

it('detects a changed source row by its hash', function () {
    $person = Person::factory()->create();
    $row = ['id' => 1, 'ad_soyad' => 'Deneme Kişi'];
    LegacyMap::record('uyeler', '1', $person, LegacyMap::hashOf($row));

    $lookup = LegacyMap::lookup('uyeler', '1', Person::class);

    expect($lookup->sourceChanged(LegacyMap::hashOf($row)))->toBeFalse()
        ->and($lookup->sourceChanged(LegacyMap::hashOf([...$row, 'ad_soyad' => 'Başka Kişi'])))->toBeTrue();
});

it('keeps one ledger entry when the same triple is recorded twice', function () {
    $person = Person::factory()->create();

    LegacyMap::record('uyeler', '1', $person, 'hash-1');
    LegacyMap::record('uyeler', '1', $person, 'hash-1');

    expect(LegacyMap::query()->count())->toBe(1);
});

it('keeps separate entries for another table, key or target class', function () {
    $person = Person::factory()->create();

    LegacyMap::record('uyeler', '1', $person, 'h');
    LegacyMap::record('uyeler', '2', $person, 'h');
    LegacyMap::record('uyelik_gorev', '1', $person, 'h');

    expect(LegacyMap::query()->count())->toBe(3)
        ->and(LegacyMap::lookup('uyeler', '1', Post::class)->isNew())->toBeTrue();
});

it('hashes a row the same way whatever the key order', function () {
    $a = LegacyMap::hashOf(['id' => 1, 'ad' => 'Ali', 'tel' => null]);
    $b = LegacyMap::hashOf(['tel' => null, 'ad' => 'Ali', 'id' => 1]);

    expect($a)->toBe($b)
        ->and($a)->toMatch('/^[0-9a-f]{64}$/')
        ->and(LegacyMap::hashOf(['id' => 2, 'ad' => 'Ali', 'tel' => null]))->not->toBe($a);
});
