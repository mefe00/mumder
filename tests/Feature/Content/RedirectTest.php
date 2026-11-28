<?php

use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Models\Redirect;
use Filament\Actions\DeleteAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

function validRedirectData(array $overrides = []): array
{
    return [
        'from_path' => '/tarihcemiz.html',
        'to_path' => '/hakkimizda/tarihcemiz',
        'status_code' => 301,
        ...$overrides,
    ];
}

it('lets the editor manage and the viewer only read redirects', function () {
    $redirect = Redirect::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListRedirects::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$redirect])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListRedirects::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$redirect])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/redirects/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/redirects/{$redirect->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/redirects/{$redirect->id}")->assertOk();
});

it('validates the required redirect fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateRedirect::class)
        ->fillForm(['from_path' => null, 'to_path' => null, 'status_code' => null])
        ->call('create')
        ->assertHasFormErrors(['from_path' => 'required', 'to_path' => 'required', 'status_code' => 'required']);
});

it('creates a redirect and stores the source path normalised', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['from_path' => '/Eski/Sayfa/?utm=1']))
        ->call('create')
        ->assertHasNoFormErrors();

    $redirect = Redirect::query()->firstOrFail();

    expect($redirect->from_path)->toBe('/Eski/Sayfa')
        ->and($redirect->hits)->toBe(0)
        ->and($redirect->last_hit_at)->toBeNull();
});

it('requires the source to start with a slash and the target to be a site path or http link', function () {
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['from_path' => 'tarihcemiz.html']))
        ->call('create')
        ->assertHasFormErrors(['from_path']);

    foreach (['javascript:alert(1)', '//evil.example', 'mailto:a@b.org', 'hakkimizda'] as $bad) {
        Livewire::actingAs($editor)->test(CreateRedirect::class)
            ->fillForm(validRedirectData(['to_path' => $bad]))
            ->call('create')
            ->assertHasFormErrors(['to_path']);
    }

    Livewire::actingAs($editor)->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['to_path' => 'https://ornek.org/yeni']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Redirect::query()->count())->toBe(1);
});

it('allows only 301 and 302 status codes', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['status_code' => 307]))
        ->call('create')
        ->assertHasFormErrors(['status_code']);

    expect(fn () => Redirect::factory()->create(['status_code' => 307]))->toThrow(ValidationException::class);
});

it('keeps the source unique even with a trailing slash or query string', function () {
    Redirect::factory()->create(['from_path' => '/eski', 'to_path' => '/yeni']);

    Livewire::actingAs(userWithRole('editor'))->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['from_path' => '/eski/', 'to_path' => '/baska']))
        ->call('create')
        ->assertHasFormErrors(['from_path']);

    expect(Redirect::query()->count())->toBe(1);
});

it('rejects a redirect that points to itself', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['from_path' => '/ayni', 'to_path' => '/ayni/']))
        ->call('create')
        ->assertHasFormErrors(['to_path']);

    expect(fn () => Redirect::factory()->create(['from_path' => '/ayni', 'to_path' => '/ayni']))
        ->toThrow(ValidationException::class);
});

it('rejects a chain in both directions', function () {
    Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b']);
    $editor = userWithRole('editor');

    // /b -> /c would extend /a -> /b.
    Livewire::actingAs($editor)->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['from_path' => '/b', 'to_path' => '/c']))
        ->call('create')
        ->assertHasFormErrors(['from_path']);

    // /z -> /a would point at the source of /a -> /b.
    Livewire::actingAs($editor)->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['from_path' => '/z', 'to_path' => '/a']))
        ->call('create')
        ->assertHasFormErrors(['to_path']);

    expect(fn () => Redirect::factory()->create(['from_path' => '/b', 'to_path' => '/c']))->toThrow(ValidationException::class)
        ->and(fn () => Redirect::factory()->create(['from_path' => '/z', 'to_path' => '/a?x=1']))->toThrow(ValidationException::class);

    // Two sources may share a target, and an unrelated redirect is fine.
    Redirect::factory()->create(['from_path' => '/d', 'to_path' => '/b']);

    expect(Redirect::query()->count())->toBe(2);
});

it('checks the chain rules when an existing redirect is edited', function () {
    $first = Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/b']);
    $second = Redirect::factory()->create(['from_path' => '/c', 'to_path' => '/d']);

    Livewire::actingAs(userWithRole('editor'))->test(EditRedirect::class, ['record' => $second->getKey()])
        ->fillForm(['to_path' => '/a'])
        ->call('save')
        ->assertHasFormErrors(['to_path']);

    Livewire::actingAs(userWithRole('editor'))->test(EditRedirect::class, ['record' => $first->getKey()])
        ->fillForm(['to_path' => '/yeni-hedef'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($first->fresh()->to_path)->toBe('/yeni-hedef');
});

it('deletes a redirect', function () {
    $redirect = Redirect::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(EditRedirect::class, ['record' => $redirect->getKey()])
        ->callAction(DeleteAction::class);

    expect(Redirect::query()->count())->toBe(0);
});

it('filters redirects by status code', function () {
    $permanent = Redirect::factory()->create(['status_code' => 301]);
    $temporary = Redirect::factory()->create(['status_code' => 302]);

    Livewire::actingAs(userWithRole('editor'))->test(ListRedirects::class)
        ->filterTable('status_code', '302')
        ->assertCanSeeTableRecords([$temporary])
        ->assertCanNotSeeTableRecords([$permanent]);
});

it('keeps hits and the last hit time out of mass assignment', function () {
    $redirect = Redirect::create(validRedirectData(['hits' => 50, 'last_hit_at' => now()]));

    expect($redirect->fresh()->hits)->toBe(0)
        ->and($redirect->fresh()->last_hit_at)->toBeNull();
});

it('redirects a matching path with its status code and counts the hit', function () {
    Redirect::factory()->create(['from_path' => '/tarihcemiz.html', 'to_path' => '/hakkimizda/tarihcemiz', 'status_code' => 301]);

    $this->get('/tarihcemiz.html')
        ->assertStatus(301)
        ->assertRedirect('/hakkimizda/tarihcemiz');

    $redirect = Redirect::query()->firstOrFail();

    expect($redirect->hits)->toBe(1)
        ->and($redirect->last_hit_at)->not->toBeNull();

    $this->get('/tarihcemiz.html');

    expect($redirect->fresh()->hits)->toBe(2);
});

it('uses the stored status code and an external target', function () {
    Redirect::factory()->create(['from_path' => '/gecici', 'to_path' => 'https://ornek.org/yeni', 'status_code' => 302]);

    $this->get('/gecici')->assertStatus(302)->assertRedirect('https://ornek.org/yeni');
});

it('ignores the query string and a trailing slash when matching', function () {
    Redirect::factory()->create(['from_path' => '/eski/sayfa', 'to_path' => '/yeni']);

    $this->get('/eski/sayfa?utm_source=x')->assertStatus(301)->assertRedirect('/yeni');
    $this->get('/eski/sayfa/')->assertStatus(301)->assertRedirect('/yeni');
    $this->get('/eski/sayfa/?a=1')->assertStatus(301)->assertRedirect('/yeni');

    expect(Redirect::query()->firstOrFail()->hits)->toBe(3);
});

it('matches percent-encoded request paths against the decoded source', function () {
    Redirect::factory()->create(['from_path' => '/hakkımızda.html', 'to_path' => '/hakkimizda']);

    $this->get('/hakk%C4%B1m%C4%B1zda.html')->assertStatus(301)->assertRedirect('/hakkimizda');
});

it('answers 404 when no redirect matches and counts nothing', function () {
    $redirect = Redirect::factory()->create(['from_path' => '/var', 'to_path' => '/yeni']);

    $this->get('/yok-boyle-bir-sayfa')->assertNotFound();
    $this->get('/var-degil')->assertNotFound();

    expect($redirect->fresh()->hits)->toBe(0);
});

it('does not redirect on other methods than GET and HEAD', function () {
    $redirect = Redirect::factory()->create(['from_path' => '/var', 'to_path' => '/yeni']);

    $this->post('/var')->assertStatus(405);
    $this->head('/var')->assertStatus(301);

    expect($redirect->fresh()->hits)->toBe(1);
});

it('keeps the existing routes ahead of the redirect fallback', function () {
    Redirect::factory()->create(['from_path' => '/onizleme/post/1', 'to_path' => '/baska']);

    // The preview route exists (unsigned: 403), so the fallback never runs.
    $this->get('/onizleme/post/1')->assertForbidden();
});

it('refuses to redirect the root', function () {
    expect(fn () => Redirect::factory()->create(['from_path' => '/', 'to_path' => '/baska']))
        ->toThrow(ValidationException::class)
        ->and(fn () => Redirect::factory()->create(['from_path' => '/?x=1', 'to_path' => '/baska']))
        ->toThrow(ValidationException::class);

    Livewire::actingAs(userWithRole('editor'))->test(CreateRedirect::class)
        ->fillForm(validRedirectData(['from_path' => '/']))
        ->call('create')
        ->assertHasFormErrors(['from_path']);

    $this->get('/')->assertOk();
});

it('matches paths exactly, so a case change is a real redirect and not a loop', function () {
    Redirect::factory()->create(['from_path' => '/Tarihcemiz', 'to_path' => '/tarihcemiz']);

    $this->get('/Tarihcemiz')->assertStatus(301)->assertRedirect('/tarihcemiz');
    $this->get('/tarihcemiz')->assertNotFound();

    expect(Redirect::query()->firstOrFail()->hits)->toBe(1);
});

it('keeps sources that differ only in case apart', function () {
    Redirect::factory()->create(['from_path' => '/Eski', 'to_path' => '/yeni-a']);
    Redirect::factory()->create(['from_path' => '/eski', 'to_path' => '/yeni-b']);

    $this->get('/Eski')->assertRedirect('/yeni-a');
    $this->get('/eski')->assertRedirect('/yeni-b');
});

it('still rejects a true self-loop and a chain with exact matching', function () {
    expect(fn () => Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/a']))->toThrow(ValidationException::class)
        ->and(fn () => Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/a/?x=1']))->toThrow(ValidationException::class);

    Redirect::factory()->create(['from_path' => '/Tarihcemiz', 'to_path' => '/tarihcemiz']);

    // /tarihcemiz is not a source (only /Tarihcemiz is), so this is no chain; /Tarihcemiz as target would be one.
    Redirect::factory()->create(['from_path' => '/x', 'to_path' => '/tarihcemiz']);

    expect(fn () => Redirect::factory()->create(['from_path' => '/y', 'to_path' => '/Tarihcemiz']))->toThrow(ValidationException::class)
        ->and(fn () => Redirect::factory()->create(['from_path' => '/tarihcemiz', 'to_path' => '/z']))->toThrow(ValidationException::class);
});

it('matches Turkish characters, written plain or percent-encoded', function () {
    Redirect::factory()->create(['from_path' => '/tarihçemiz.html', 'to_path' => '/hakkimizda/tarihcemiz']);

    $this->get('/tarih%C3%A7emiz.html')->assertStatus(301)->assertRedirect('/hakkimizda/tarihcemiz');
    $this->get('/tarih%C3%A7emiz.html/?a=1')->assertStatus(301);
    $this->get('/tarihcemiz.html')->assertNotFound();
});

it('does not log hits as changes of the redirect', function () {
    $redirect = Redirect::factory()->create(['from_path' => '/var', 'to_path' => '/yeni']);
    $before = Activity::query()->count();

    $this->get('/var');

    expect(Activity::query()->count())->toBe($before)
        ->and($redirect->fresh()->hits)->toBe(1);
});
