<?php

use App\Rules\SafeUrlRule;
use Illuminate\Support\Facades\Validator;

it('validates urls against the allow-list', function (string $url, bool $passes) {
    expect(Validator::make(['u' => $url], ['u' => [new SafeUrlRule]])->passes())->toBe($passes);
})->with([
    ['https://a.co', true],
    ['mailto:a@b.co', true],
    ['javascript:alert(1)', false],
    ['/medya', false],
]);

it('accepts site-relative paths when allowed', function () {
    expect(Validator::make(['u' => '/medya'], ['u' => [new SafeUrlRule(allowRelative: true)]])->passes())->toBeTrue();
    expect(Validator::make(['u' => '//evil.com'], ['u' => [new SafeUrlRule(allowRelative: true)]])->passes())->toBeFalse();
});
