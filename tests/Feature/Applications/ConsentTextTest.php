<?php

use App\Enums\ConsentType;
use App\Filament\Resources\ConsentTexts\Pages\CreateConsentText;
use App\Filament\Resources\ConsentTexts\Pages\ListConsentTexts;
use App\Filament\Resources\ConsentTexts\Pages\ViewConsentText;
use App\Models\ConsentText;
use App\Settings\RetentionSettings;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function consentAdmin()
{
    return userWithRole('super_admin', mfa: true);
}

function setContactRetention(): void
{
    $settings = app(RetentionSettings::class);
    $settings->contact_days = 40;
    $settings->save();
}

it('refuses to change the body, version or type of a published text', function () {
    $text = ConsentText::factory()->published()->create(['body' => '<p>İlk metin</p>']);

    expect(fn () => $text->update(['body' => '<p>Değişti</p>']))->toThrow(LogicException::class);
    expect(fn () => $text->update(['version' => 9]))->toThrow(LogicException::class);
    expect(fn () => $text->update(['type' => ConsentType::Donation]))->toThrow(LogicException::class);
    expect(fn () => $text->update(['published_at' => null]))->toThrow(LogicException::class);

    expect($text->fresh()->body)->toBe('<p>İlk metin</p>');
});

it('lets a draft be edited and published exactly once', function () {
    setContactRetention();
    $text = ConsentText::factory()->create(['body' => '<p>Taslak</p>']);

    $text->update(['body' => '<p>Düzeltildi</p>']);
    $text->publish();

    expect($text->fresh()->body)->toBe('<p>Düzeltildi</p>')
        ->and($text->fresh()->isPublished())->toBeTrue();

    expect(fn () => $text->update(['body' => '<p>Geç kaldı</p>']))->toThrow(LogicException::class);
});

it('never deletes a text, drafts and force deletes included', function () {
    $draft = ConsentText::factory()->create();

    expect(fn () => $draft->delete())->toThrow(LogicException::class)
        ->and(fn () => $draft->forceDelete())->toThrow(LogicException::class)
        ->and(ConsentText::query()->count())->toBe(1);
});

it('numbers versions per type starting at 1', function () {
    $first = ConsentText::factory()->create();
    $second = ConsentText::factory()->create();
    $other = ConsentText::factory()->ofType(ConsentType::Donation)->create();

    expect($first->version)->toBe(1)
        ->and($second->version)->toBe(2)
        ->and($other->version)->toBe(1);
});

it('returns the highest published version as current, never a draft or a scheduled one', function () {
    ConsentText::factory()->published()->create();
    $v2 = ConsentText::factory()->published()->create();
    ConsentText::factory()->create(); // v3 draft
    ConsentText::factory()->create(['published_at' => now()->addWeek()]); // v4 scheduled

    expect(ConsentText::current(ConsentType::Contact)?->is($v2))->toBeTrue()
        ->and(ConsentText::current(ConsentType::Donation))->toBeNull();
});

it('cleans unsafe markup out of the body', function () {
    $text = ConsentText::factory()->create(['body' => '<p>Metin</p><script>alert(1)</script>']);

    expect($text->fresh()->body)->not->toContain('<script')->toContain('Metin');
});

it('creates the next version as a draft copy from the panel', function () {
    $published = ConsentText::factory()->published()->create(['body' => '<p>Sürüm bir</p>']);

    Livewire::actingAs(consentAdmin())->test(ViewConsentText::class, ['record' => $published->getKey()])
        ->assertActionVisible('newVersion')
        ->assertActionHidden('publish')
        ->callAction('newVersion');

    $draft = ConsentText::query()->where('version', 2)->firstOrFail();

    expect($draft->type)->toBe(ConsentType::Contact)
        ->and($draft->body)->toBe('<p>Sürüm bir</p>')
        ->and($draft->published_at)->toBeNull()
        ->and($published->fresh()->version)->toBe(1);
});

it('publishes a draft from the panel and then offers a new version instead of editing', function () {
    setContactRetention();
    $draft = ConsentText::factory()->create();

    Livewire::actingAs(consentAdmin())->test(ViewConsentText::class, ['record' => $draft->getKey()])
        ->assertActionVisible('publish')
        ->assertActionHidden('newVersion')
        ->callAction('publish')
        ->assertActionHidden('publish')
        ->assertActionVisible('newVersion');

    expect($draft->fresh()->published_at)->not->toBeNull();

    $this->get("/panel/consent-texts/{$draft->getKey()}/edit")->assertForbidden();
});

it('keeps an incomplete notice and a notice without a retention period unpublished', function () {
    $draft = ConsentText::factory()->create(['body' => '<p>Saklama süresi {{KVKK_SAKLAMA_SURESI}}</p>']);

    expect(fn () => $draft->publish())->toThrow(ValidationException::class);
    $draft->update(['body' => '<p>Tamamlanan örnek metin</p>']);

    Livewire::actingAs(consentAdmin())->test(ViewConsentText::class, ['record' => $draft->getKey()])
        ->callAction('publish')->assertNotified('Metin yayınlanamadı');

    expect($draft->fresh()->published_at)->toBeNull();
});

it('has no delete and no bulk actions in the list', function () {
    $published = ConsentText::factory()->published()->create();
    $draft = ConsentText::factory()->create();

    $component = Livewire::actingAs(consentAdmin())->test(ListConsentTexts::class)
        ->assertCanSeeTableRecords([$published, $draft])
        ->assertTableActionVisible('newVersion', $published)
        ->assertTableActionHidden('newVersion', $draft)
        ->assertTableActionVisible('publish', $draft)
        ->assertTableActionHidden('publish', $published)
        ->assertTableActionHidden('edit', $published)
        ->assertTableActionVisible('edit', $draft)
        ->assertTableActionDoesNotExist('delete');

    expect($component->instance()->getTable()->getBulkActions())->toBeEmpty();
});

it('filters the list by type', function () {
    $contact = ConsentText::factory()->create();
    $donation = ConsentText::factory()->ofType(ConsentType::Donation)->create();

    Livewire::actingAs(consentAdmin())->test(ListConsentTexts::class)
        ->filterTable('type', ConsentType::Donation->value)
        ->assertCanSeeTableRecords([$donation])
        ->assertCanNotSeeTableRecords([$contact]);
});

it('creates a draft with an automatic version and requires the fields', function () {
    Livewire::actingAs(consentAdmin())->test(CreateConsentText::class)
        ->fillForm(['type' => null, 'body' => null])
        ->call('create')
        ->assertHasFormErrors(['type' => 'required', 'body']);

    Livewire::test(CreateConsentText::class)
        ->fillForm(['type' => ConsentType::Cookie->value, 'body' => '<p>Çerez metni</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    $text = ConsentText::query()->firstOrFail();

    expect($text->type)->toBe(ConsentType::Cookie)
        ->and($text->version)->toBe(1)
        ->and($text->published_at)->toBeNull();
});

it('keeps the KVKK texts away from every role but the super admin', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel/consent-texts')->assertForbidden();
    $this->actingAs(userWithRole('izleyici'))->get('/panel/consent-texts')->assertForbidden();
    $this->actingAs(consentAdmin())->get('/panel/consent-texts')->assertOk();
});

it('labels the types in Turkish', function () {
    expect(collect(ConsentType::cases())->map->getLabel()->all())
        ->toBe(['İletişim', 'Üyelik', 'Bağış', 'Burs', 'Çerez']);
});
