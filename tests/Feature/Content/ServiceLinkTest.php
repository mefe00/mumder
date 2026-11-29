<?php

use App\Filament\Resources\Services\Pages\CreateService;
use App\Models\Service;
use Livewire\Livewire;

function serviceLinkData(string $link): array
{
    return [
        'title' => 'Burs desteği',
        'description' => 'Başarılı öğrencilere eğitim bursu veriyoruz.',
        'link' => $link,
    ];
}

it('accepts site-relative and absolute links in the service form', function (string $link) {
    Livewire::actingAs(userWithRole('editor'))->test(CreateService::class)
        ->fillForm(serviceLinkData($link))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Service::query()->pluck('link')->all())->toBe([$link]);
})->with([
    '/burs',
    '/burs/burs-ver',
    '/medya/haberler?x=1#a',
    'https://ornek.org/burs',
    'mailto:info@ornek.org',
    'tel:+902120000000',
]);

it('rejects hostile service links in the form', function (string $link) {
    Livewire::actingAs(userWithRole('editor'))->test(CreateService::class)
        ->fillForm(serviceLinkData($link))
        ->call('create')
        ->assertHasFormErrors(['link']);

    expect(Service::query()->count())->toBe(0);
})->with([
    '//evil.com',
    '/\\evil.com',
    '/burs\\x',
    "/\t/evil.com",
    '/a b',
    'javascript:alert(1)',
    'data:text/html,x',
    'burs',
]);

it('keeps safe relative links and nulls unsafe ones at the model level', function (string $link, ?string $stored) {
    $service = Service::create(serviceLinkData($link));

    expect($service->fresh()->link)->toBe($stored);
})->with([
    ['/burs', '/burs'],
    ['/medya/haberler?x=1#a', '/medya/haberler?x=1#a'],
    ['https://ornek.org', 'https://ornek.org'],
    ['//evil.com', null],
    ['/\\evil.com', null],
    ['/burs\\x', null],
    ["/\t/evil.com", null],
    ['/a b', null],
    ['javascript:alert(1)', null],
    ['data:text/html,x', null],
    ['burs', null],
]);
