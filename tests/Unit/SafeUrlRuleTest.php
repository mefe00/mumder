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

it('validates site-relative paths with the relative rule', function (string $url, bool $passes) {
    expect(Validator::make(['u' => $url], ['u' => [new SafeUrlRule(true)]])->passes())->toBe($passes);
})->with([
    ['/burs', true],
    ['/burs/burs-ver', true],
    ['/medya/haberler?x=1#a', true],
    ['https://a.co', true],
    ['mailto:a@b.co', true],
    ['tel:+902120000000', true],
    ['//evil.com', false],
    ['/\\evil.com', false],
    ['/burs\\x', false],
    ["/\t/evil.com", false],
    ['/a b', false],
    ['javascript:alert(1)', false],
    ['data:text/html,x', false],
    ['burs', false],
]);

it('uses the relative error message for the relative rule', function () {
    $validator = Validator::make(['u' => 'burs'], ['u' => [new SafeUrlRule(true)]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('u'))->toContain('site içi yol');
});
