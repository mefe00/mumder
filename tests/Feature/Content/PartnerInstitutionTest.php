<?php

use App\Filament\Resources\PartnerInstitutions\Pages\CreatePartnerInstitution;
use App\Filament\Resources\PartnerInstitutions\Pages\EditPartnerInstitution;
use App\Filament\Resources\PartnerInstitutions\Pages\ListPartnerInstitutions;
use App\Models\PartnerInstitution;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

function validPartnerData(array $overrides = []): array
{
    return [
        'name' => 'Örnek Hastanesi',
        'category' => 'Sağlık',
        ...$overrides,
    ];
}

function partnerLogo(PartnerInstitution $institution, string $extension = 'png'): void
{
    $path = sys_get_temp_dir().'/logo-'.uniqid().'.'.$extension;

    if ($extension === 'svg') {
        file_put_contents($path, '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>');
    } else {
        imagepng(imagecreatetruecolor(64, 48), $path);
    }

    try {
        $institution->addMedia($path)->toMediaCollection('logo');
    } finally {
        @unlink($path);
    }
}

it('lets the editor manage and the viewer only read partner institutions', function () {
    $institution = PartnerInstitution::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListPartnerInstitutions::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$institution])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListPartnerInstitutions::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$institution])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/partner-institutions')->assertOk();
    $this->actingAs($viewer)->get('/panel/partner-institutions/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/partner-institutions/{$institution->id}/edit")->assertForbidden();
});

it('validates the required fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePartnerInstitution::class)
        ->fillForm(['name' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required']);
});

it('creates an institution with a benefit, a url and a valid until date', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreatePartnerInstitution::class)
        ->fillForm(validPartnerData([
            'benefit' => 'Üyelere %20 indirim',
            'url' => 'https://ornek.org/indirim',
            'valid_until' => '2027-06-30',
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $institution = PartnerInstitution::query()->firstOrFail();

    expect($institution->benefit)->toBe('Üyelere %20 indirim')
        ->and($institution->url)->toBe('https://ornek.org/indirim')
        ->and($institution->valid_until->toDateString())->toBe('2027-06-30');
});

it('rejects unsafe or relative urls', function () {
    $editor = userWithRole('editor');

    foreach (['javascript:alert(1)', 'data:text/html,x', '//evil.example/x', '/yerel-yol'] as $unsafe) {
        Livewire::actingAs($editor)->test(CreatePartnerInstitution::class)
            ->fillForm(validPartnerData(['url' => $unsafe]))
            ->call('create')
            ->assertHasFormErrors(['url']);
    }

    expect(PartnerInstitution::query()->count())->toBe(0)
        ->and(PartnerInstitution::create(validPartnerData(['url' => 'javascript:alert(1)']))->fresh()->url)->toBeNull();
});

it('keeps unexpired and open-ended institutions in active() and drops expired ones', function () {
    $this->travelTo('2026-12-10 12:00');

    $open = PartnerInstitution::factory()->create(['valid_until' => null]);
    $today = PartnerInstitution::factory()->create(['valid_until' => '2026-12-10']);
    $future = PartnerInstitution::factory()->create(['valid_until' => '2027-01-01']);
    $expired = PartnerInstitution::factory()->create(['valid_until' => '2026-12-09']);

    expect(PartnerInstitution::active()->pluck('id')->all())
        ->toEqualCanonicalizing([$open->id, $today->id, $future->id])
        ->not->toContain($expired->id)
        ->and($expired->isExpired())->toBeTrue()
        ->and($today->isExpired())->toBeFalse()
        ->and($open->isExpired())->toBeFalse();

    $this->travelTo('2026-12-10 23:59');
    expect(PartnerInstitution::active()->whereKey($today->id)->exists())->toBeTrue();

    $this->travelTo('2026-12-11 00:01');
    expect(PartnerInstitution::active()->whereKey($today->id)->exists())->toBeFalse()
        ->and($today->fresh()->isExpired())->toBeTrue();
});

it('filters expired institutions in the same way as active()', function () {
    $this->travelTo('2026-12-10 12:00');

    $active = PartnerInstitution::factory()->create(['valid_until' => '2026-12-10']);
    $open = PartnerInstitution::factory()->create(['valid_until' => null]);
    $expired = PartnerInstitution::factory()->create(['valid_until' => '2026-12-09']);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListPartnerInstitutions::class);

    $component->filterTable('expired', true)
        ->assertCanSeeTableRecords([$expired])
        ->assertCanNotSeeTableRecords([$active, $open]);

    $component->filterTable('expired', false)
        ->assertCanSeeTableRecords([$active, $open])
        ->assertCanNotSeeTableRecords([$expired]);

    $component->removeTableFilter('expired')
        ->assertTableColumnStateSet('expired', 'Süresi doldu', $expired)
        ->assertTableColumnStateSet('expired', null, $active);
});

it('filters by category and searches by name', function () {
    $health = PartnerInstitution::factory()->create(['name' => 'Şifa Kliniği', 'category' => 'Sağlık']);
    $education = PartnerInstitution::factory()->create(['name' => 'Bilgi Okulu', 'category' => 'Eğitim']);

    $component = Livewire::actingAs(userWithRole('editor'))->test(ListPartnerInstitutions::class);

    $component->filterTable('category', 'Eğitim')
        ->assertCanSeeTableRecords([$education])
        ->assertCanNotSeeTableRecords([$health]);

    $component->removeTableFilter('category')->searchTable('Şifa')
        ->assertCanSeeTableRecords([$health])
        ->assertCanNotSeeTableRecords([$education]);
});

it('suggests the existing categories in the form', function () {
    PartnerInstitution::factory()->create(['category' => 'Sağlık']);
    PartnerInstitution::factory()->create(['category' => 'Sağlık']);
    PartnerInstitution::factory()->create(['category' => 'Eğitim']);
    PartnerInstitution::factory()->create(['category' => null]);

    expect(PartnerInstitution::categories())->toBe(['Eğitim', 'Sağlık']);

    Livewire::actingAs(userWithRole('editor'))->test(CreatePartnerInstitution::class)
        ->assertSeeHtml('Sağlık')
        ->assertSeeHtml('<datalist');
});

it('keeps the logo optional but requires alt text with a logo', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();

    Livewire::actingAs(userWithRole('editor'))->test(CreatePartnerInstitution::class)
        ->fillForm(validPartnerData(['logo' => [UploadedFile::fake()->image('logo.png')], 'logo_alt' => null]))
        ->call('create')
        ->assertHasFormErrors(['logo_alt' => 'required']);

    Livewire::actingAs(userWithRole('editor'))->test(CreatePartnerInstitution::class)
        ->fillForm(validPartnerData(['logo' => [UploadedFile::fake()->image('logo.png')], 'logo_alt' => 'Örnek logosu', 'logo_focal_x' => 20]))
        ->call('create')
        ->assertHasNoFormErrors();

    $institution = PartnerInstitution::query()->firstOrFail();

    expect($institution->getFirstMedia('logo'))->not->toBeNull()
        ->and($institution->logo_alt)->toBe('Örnek logosu')
        ->and($institution->logo_focal_x)->toBe(20);
});

it('refuses an svg logo in the logo collection', function () {
    Storage::fake('public');
    Storage::fake('local');
    $institution = PartnerInstitution::factory()->create();

    expect(fn () => partnerLogo($institution, 'svg'))->toThrow(FileUnacceptableForCollection::class)
        ->and($institution->getFirstMedia('logo'))->toBeNull();
});

it('generates WebP conversions for the logo and keeps a single logo', function () {
    Storage::fake('public');
    Storage::fake('local');
    $institution = PartnerInstitution::factory()->create();

    partnerLogo($institution);
    partnerLogo($institution);

    $media = $institution->getFirstMedia('logo');

    expect($institution->media()->where('collection_name', 'logo')->count())->toBe(1)
        ->and($media->hasGeneratedConversion('480'))->toBeTrue()
        ->and($media->hasGeneratedConversion('1440'))->toBeTrue()
        ->and($institution->logoUrl())->toEndWith('-960.webp');
});

it('falls back to the original logo while WebP conversions are not generated', function () {
    Storage::fake('public');
    Storage::fake('local');
    Queue::fake();
    config(['media-library.queue_conversions_by_default' => true]);

    $institution = PartnerInstitution::factory()->create();
    partnerLogo($institution);

    Queue::assertPushed(PerformConversionsJob::class);

    $original = $institution->getFirstMedia('logo')->getUrl();

    expect($institution->logoUrl())->toBe($original)
        ->and($institution->logoUrl('1440'))->toBe($original)
        ->and(PartnerInstitution::factory()->create()->logoUrl())->toBeNull();
});

it('puts new institutions at the end and reorders them', function () {
    $first = PartnerInstitution::factory()->create();
    $second = PartnerInstitution::factory()->create();

    expect($second->sort_order)->toBeGreaterThan($first->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListPartnerInstitutions::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);

    Livewire::actingAs(userWithRole('izleyici'))->test(ListPartnerInstitutions::class)
        ->call('reorderTable', [$first->id, $second->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('moves an institution to the trash and restores', function () {
    $institution = PartnerInstitution::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditPartnerInstitution::class, ['record' => $institution->getKey()])
        ->callAction(DeleteAction::class);

    expect($institution->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListPartnerInstitutions::class)
        ->assertCanNotSeeTableRecords([$institution])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$institution])
        ->callAction(TestAction::make('restore')->table($institution));

    expect($institution->fresh()->trashed())->toBeFalse();
});
