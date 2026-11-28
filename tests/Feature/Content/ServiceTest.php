<?php

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function validServiceData(array $overrides = []): array
{
    return [
        'title' => 'Burs desteği',
        'description' => 'Başarılı öğrencilere eğitim bursu veriyoruz.',
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read services', function () {
    $service = Service::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListServices::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$service])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListServices::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$service])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/services/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/services/{$service->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/services/{$service->id}")->assertOk();
});

it('validates the required service fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateService::class)
        ->fillForm(['title' => null, 'description' => null])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'description' => 'required']);
});

it('limits the title to 120 and the description to 300 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateService::class)
        ->fillForm(validServiceData(['title' => str_repeat('a', 121), 'description' => str_repeat('b', 301)]))
        ->call('create')
        ->assertHasFormErrors(['title' => 'max', 'description' => 'max']);

    Livewire::actingAs(userWithRole('editor'))->test(CreateService::class)
        ->fillForm(validServiceData(['title' => str_repeat('a', 120), 'description' => str_repeat('b', 300)]))
        ->call('create')
        ->assertHasNoFormErrors();
});

it('accepts safe links and rejects unsafe ones', function () {
    $editor = userWithRole('editor');

    foreach (['javascript:alert(1)', 'data:text/html,x', '//evil.example/x', '/mentorluk'] as $unsafe) {
        Livewire::actingAs($editor)->test(CreateService::class)
            ->fillForm(validServiceData(['link' => $unsafe]))
            ->call('create')
            ->assertHasFormErrors(['link']);
    }

    expect(Service::query()->count())->toBe(0);

    Livewire::actingAs($editor)->test(CreateService::class)
        ->fillForm(validServiceData(['link' => 'https://ornek.org/burs']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Service::query()->pluck('link')->all())->toBe(['https://ornek.org/burs']);
});

it('drops an unsafe link at the model level', function () {
    $service = Service::create(validServiceData(['link' => 'javascript:alert(1)']));

    expect($service->fresh()->link)->toBeNull();
});

it('keeps the image optional but requires alt text with an image', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();

    Livewire::actingAs(userWithRole('editor'))->test(CreateService::class)
        ->fillForm(validServiceData(['image' => [UploadedFile::fake()->image('hizmet.png')], 'image_alt' => null]))
        ->call('create')
        ->assertHasFormErrors(['image_alt' => 'required']);

    Livewire::actingAs(userWithRole('editor'))->test(CreateService::class)
        ->fillForm(validServiceData(['image' => [UploadedFile::fake()->image('hizmet.png')], 'image_alt' => 'Öğrenciler']))
        ->call('create')
        ->assertHasNoFormErrors();

    $service = Service::query()->firstOrFail();

    expect($service->getFirstMedia('image'))->not->toBeNull()
        ->and($service->image_alt)->toBe('Öğrenciler')
        ->and($service->imageUrl())->toBe($service->getFirstMedia('image')->getUrl());
});

it('puts new services at the end and reorders them', function () {
    $first = Service::factory()->create();
    $second = Service::factory()->create();

    expect($second->sort_order)->toBeGreaterThan($first->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListServices::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);

    Livewire::actingAs(userWithRole('izleyici'))->test(ListServices::class)
        ->call('reorderTable', [$first->id, $second->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('moves a service to the trash and restores it', function () {
    $service = Service::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditService::class, ['record' => $service->getKey()])
        ->callAction(DeleteAction::class);

    expect($service->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListServices::class)
        ->assertCanNotSeeTableRecords([$service])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$service])
        ->callAction(TestAction::make('restore')->table($service));

    expect($service->fresh()->trashed())->toBeFalse();
});
