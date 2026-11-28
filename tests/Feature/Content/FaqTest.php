<?php

use App\Enums\FaqCategory;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Models\Faq;
use App\Models\User;
use App\Policies\FaqPolicy;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

function validFaqData(array $overrides = []): array
{
    return [
        'category' => 'uyelik',
        'question' => 'Üyelik için ne gerekir?',
        'answer' => '<p>Başvuru formunu doldurmanız yeterlidir.</p>',
        ...$overrides,
    ];
}

function scholarshipUser(): User
{
    return userWithRole('burs_komisyonu', mfa: true);
}

it('lets the editor manage and the viewer only read FAQs', function () {
    $faq = Faq::factory()->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListFaqs::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$faq])
        ->assertActionVisible('create');

    $viewer = userWithRole('izleyici');
    Livewire::actingAs($viewer)->test(ListFaqs::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$faq])
        ->assertActionHidden('create');

    $this->actingAs($viewer)->get('/panel/faqs/create')->assertForbidden();
    $this->actingAs($viewer)->get("/panel/faqs/{$faq->id}/edit")->assertForbidden();
    $this->actingAs($viewer)->get("/panel/faqs/{$faq->id}")->assertOk();
});

it('validates the required FAQ fields', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateFaq::class)
        ->fillForm(['category' => null, 'question' => null, 'answer' => null])
        ->call('create')
        ->assertHasFormErrors(['category' => 'required', 'question' => 'required', 'answer']);
});

it('limits the question to 255 characters', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateFaq::class)
        ->fillForm(validFaqData(['question' => str_repeat('a', 256)]))
        ->call('create')
        ->assertHasFormErrors(['question' => 'max']);
});

it('lets the editor create and edit a FAQ of any category', function () {
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(CreateFaq::class)
        ->fillForm(validFaqData(['category' => 'bagis']))
        ->call('create')
        ->assertHasNoFormErrors();

    $faq = Faq::query()->firstOrFail();
    expect($faq->category)->toBe(FaqCategory::Donation);

    Livewire::actingAs($editor)->test(EditFaq::class, ['record' => $faq->getKey()])
        ->fillForm(['category' => 'uyelik', 'question' => 'Yeni soru?'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($faq->fresh())->category->toBe(FaqCategory::Membership)->question->toBe('Yeni soru?');
});

it('forbids the scholarship committee from editing a membership FAQ but lets it edit a scholarship FAQ', function () {
    $user = scholarshipUser();
    $membership = Faq::factory()->category(FaqCategory::Membership)->create();
    $scholarship = Faq::factory()->category(FaqCategory::Scholarship)->create(['question' => 'Eski soru?']);

    $this->actingAs($user)->get("/panel/faqs/{$membership->id}/edit")->assertForbidden();
    $this->actingAs($user)->get("/panel/faqs/{$scholarship->id}/edit")->assertOk();

    Livewire::actingAs($user)->test(EditFaq::class, ['record' => $membership->getKey()])
        ->assertForbidden();

    Livewire::actingAs($user)->test(EditFaq::class, ['record' => $scholarship->getKey()])
        ->assertSuccessful()
        ->fillForm(['question' => 'Burs başvurusu ne zaman?'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($scholarship->fresh()->question)->toBe('Burs başvurusu ne zaman?')
        ->and($membership->fresh()->question)->not->toBe('Burs başvurusu ne zaman?');
});

it('lists only scholarship FAQs for the scholarship committee', function () {
    $scholarship = Faq::factory()->category(FaqCategory::Scholarship)->create();
    $membership = Faq::factory()->category(FaqCategory::Membership)->create();
    $donation = Faq::factory()->category(FaqCategory::Donation)->create();

    Livewire::actingAs(scholarshipUser())->test(ListFaqs::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$scholarship])
        ->assertCanNotSeeTableRecords([$membership, $donation]);

    Livewire::actingAs(userWithRole('editor'))->test(ListFaqs::class)
        ->assertCanSeeTableRecords([$scholarship, $membership, $donation]);
});

it('creates scholarship FAQs for the scholarship committee with the category fixed', function () {
    Livewire::actingAs(scholarshipUser())->test(CreateFaq::class)
        ->assertSuccessful()
        ->assertFormSet(['category' => FaqCategory::Scholarship])
        ->assertFormFieldDisabled('category')
        ->fillForm(['question' => 'Burs miktarı nedir?', 'answer' => '<p>Her yıl duyurulur.</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Faq::query()->firstOrFail()->category)->toBe(FaqCategory::Scholarship);
});

it('refuses a crafted non-scholarship category from the scholarship committee', function () {
    Livewire::actingAs(scholarshipUser())->test(CreateFaq::class)
        ->fillForm(validFaqData(['category' => 'uyelik']))
        ->call('create')
        ->assertHasFormErrors(['category']);

    expect(Faq::query()->count())->toBe(0);

    $scholarship = Faq::factory()->category(FaqCategory::Scholarship)->create();

    Livewire::actingAs(scholarshipUser())->test(EditFaq::class, ['record' => $scholarship->getKey()])
        ->fillForm(['category' => 'bagis'])
        ->call('save')
        ->assertHasFormErrors(['category']);

    expect($scholarship->fresh()->category)->toBe(FaqCategory::Scholarship);
});

it('re-checks the category on the server even when form validation is bypassed', function () {
    $user = scholarshipUser();

    expect(FaqPolicy::canWriteCategory($user, 'create', 'uyelik'))->toBeFalse()
        ->and(FaqPolicy::canWriteCategory($user, 'create', 'burs'))->toBeTrue()
        ->and(FaqPolicy::canWriteCategory($user, 'update', FaqCategory::Donation))->toBeFalse()
        ->and(FaqPolicy::canWriteCategory(userWithRole('editor'), 'create', 'uyelik'))->toBeTrue()
        ->and(FaqPolicy::canWriteCategory(userWithRole('izleyici'), 'create', 'burs'))->toBeFalse();
});

it('does not let the scholarship committee delete or restore other categories', function () {
    $user = scholarshipUser();
    $membership = Faq::factory()->category(FaqCategory::Membership)->create();
    $scholarship = Faq::factory()->category(FaqCategory::Scholarship)->create();

    expect($user->can('delete', $membership))->toBeFalse()
        ->and($user->can('update', $membership))->toBeFalse()
        ->and($user->can('view', $membership))->toBeFalse()
        ->and($user->can('delete', $scholarship))->toBeTrue()
        ->and($user->can('restore', $scholarship))->toBeTrue()
        ->and($user->can('view', $scholarship))->toBeTrue();
});

it('moves a FAQ to the trash and restores it', function () {
    $faq = Faq::factory()->create();
    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(EditFaq::class, ['record' => $faq->getKey()])
        ->callAction(DeleteAction::class);

    expect($faq->fresh()->trashed())->toBeTrue();

    Livewire::actingAs($editor)->test(ListFaqs::class)
        ->assertCanNotSeeTableRecords([$faq])
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$faq])
        ->callAction(TestAction::make('restore')->table($faq));

    expect($faq->fresh()->trashed())->toBeFalse();
});

it('never stores script tags from the rich text answer', function () {
    Livewire::actingAs(userWithRole('editor'))->test(CreateFaq::class)
        ->fillForm(validFaqData(['answer' => '<p>Merhaba</p><script>alert(1)</script><img src=x onerror=alert(1)>']))
        ->call('create')
        ->assertHasNoFormErrors();

    $answer = Faq::query()->firstOrFail()->answer;

    expect($answer)->toContain('Merhaba')
        ->and($answer)->not->toContain('<script')
        ->and($answer)->not->toContain('onerror');
});

it('puts new FAQs at the end and reorders them', function () {
    $first = Faq::factory()->create();
    $second = Faq::factory()->create();

    expect($second->sort_order)->toBeGreaterThan($first->sort_order);

    Livewire::actingAs(userWithRole('editor'))->test(ListFaqs::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($second->fresh()->sort_order)->toBeLessThan($first->fresh()->sort_order);
});

it('keeps the viewer from reordering FAQs', function () {
    $first = Faq::factory()->create();
    $second = Faq::factory()->create();

    Livewire::actingAs(userWithRole('izleyici'))->test(ListFaqs::class)
        ->call('reorderTable', [$second->id, $first->id]);

    expect($first->fresh()->sort_order)->toBeLessThan($second->fresh()->sort_order);
});

it('groups the list by category before the manual order', function () {
    $membership = Faq::factory()->category(FaqCategory::Membership)->create();
    $scholarship = Faq::factory()->category(FaqCategory::Scholarship)->create();
    $donation = Faq::factory()->category(FaqCategory::Donation)->create();

    Livewire::actingAs(userWithRole('editor'))->test(ListFaqs::class)
        ->assertCanSeeTableRecords([$donation, $scholarship, $membership], inOrder: true);
});

it('lets the editor permanently delete a trashed FAQ', function () {
    $faq = Faq::factory()->create();
    $faq->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListFaqs::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($faq));

    expect(Faq::withTrashed()->count())->toBe(0);
});

it('never lets the scholarship committee permanently delete a FAQ', function () {
    $user = scholarshipUser();
    $faq = Faq::factory()->category(FaqCategory::Scholarship)->create();
    $faq->delete();

    expect($user->can('forceDelete', $faq))->toBeFalse()
        ->and($user->can('forceDeleteAny', Faq::class))->toBeFalse();

    Livewire::actingAs($user)->test(ListFaqs::class)
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$faq])
        ->assertActionHidden(TestAction::make('forceDelete')->table($faq));

    expect(Faq::withTrashed()->count())->toBe(1);
});
