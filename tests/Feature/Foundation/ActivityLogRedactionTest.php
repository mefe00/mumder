<?php

use Spatie\Activitylog\Models\Activity;
use Tests\Fixtures\SecretFixture;

it('never writes encrypted attributes to the activity log', function () {
    $m = SecretFixture::create(['title' => 't', 'secret' => 'GİZLİ-123']);
    $m->update(['secret' => 'GİZLİ-456', 'title' => 't2']);

    expect(Activity::count())->toBe(2)
        ->and(json_encode(Activity::all()->pluck('properties'), JSON_UNESCAPED_UNICODE))
        ->not->toContain('GİZLİ')->not->toContain('secret')->toContain('t2');
});

it('does not log a change that only touches encrypted attributes', function () {
    $m = SecretFixture::create(['title' => 't', 'secret' => 'a']);
    $m->update(['secret' => 'b']);
    expect(Activity::count())->toBe(1);
});

it('treats encrypted casts and credentials as sensitive', function () {
    expect((new SecretFixture)->sensitiveAttributes())
        ->toContain('secret', 'password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes');
});
