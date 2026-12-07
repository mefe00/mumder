<?php

use App\Enums\ConsentType;
use App\Enums\PageFormType;
use App\Enums\PageTemplate;
use App\Enums\PublishStatus;
use App\Forms\PublicApplication;
use App\Jobs\NotifyApplication;
use App\Mail\ApplicationReceived;
use App\Models\ConsentText;
use App\Models\FormSubmission;
use App\Models\MembershipApplication;
use App\Models\Page;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipPeriod;
use App\Settings\GeneralSettings;
use App\Settings\RetentionSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
});

function publicApplicationPage(PageFormType $type): Page
{
    return Page::factory()->create([
        'slug' => $type->value,
        'status' => PublishStatus::Published,
        'template' => $type === PageFormType::Contact ? PageTemplate::Contact : PageTemplate::Form,
        'template_options' => ['form_type' => $type->value],
    ]);
}

function publishApplicationNotice(ConsentType $type): ConsentText
{
    $retentionKey = $type->retentionKey().'_days';
    $settings = app(RetentionSettings::class);
    $settings->{$retentionKey} = 40;
    $settings->save();

    $notice = ConsentText::factory()->ofType($type)->create(['body' => '<p>Örnek aydınlatma metni.</p>']);
    $notice->publish();

    return $notice;
}

function publicApplicationToken(Page $page, PageFormType $type): string
{
    test()->withCookie((string) config('session.cookie'), session()->getId());

    return (new PublicApplication($type))->token($page, session()->getId());
}

it('gets contact form data through the public page, stores the notice version and never submits twice', function () {
    $page = publicApplicationPage(PageFormType::Contact);
    $notice = publishApplicationNotice(ConsentType::Contact);
    $settings = app(GeneralSettings::class);
    $settings->contact_notification_email = 'team@example.test';
    $settings->save();
    Queue::fake();

    $this->get($page->path())->assertOk()->assertSee('KVKK aydınlatma metnini okudum.')
        ->assertSee('Örnek aydınlatma metni.')->assertSee('name="submission_token"', false);
    $token = publicApplicationToken($page, PageFormType::Contact);
    $this->travel(4)->seconds();

    $payload = ['submission_token' => $token, 'name' => 'Demo Kişi', 'email' => 'person@example.test', 'message' => 'Bir soru', 'notice_read' => '1'];
    $this->post(route('applications.store', $page), $payload)->assertRedirect($page->path().'#basvuru-formu');
    $this->get($page->path())->assertSee('Gönderiminiz alındı');
    $this->post(route('applications.store', $page), $payload)->assertSessionHas('application_received', $page->id);
    $record = FormSubmission::query()->sole();

    expect($record->consentText->is($notice))->toBeTrue()->and($record->consented_at)->not->toBeNull()
        ->and($record->retention_until->toDateString())->toBe(today()->addDays(40)->toDateString());
    Queue::assertPushed(NotifyApplication::class, 1);

    Mail::fake();
    (new NotifyApplication(PageFormType::Contact, $record->id))->handle();
    Mail::assertSent(ApplicationReceived::class, fn (ApplicationReceived $mail): bool => $mail->hasTo('team@example.test')
        && str_contains($mail->panelUrl, '/panel/form-submissions/') && ! str_contains($mail->render(), 'Bir soru'));
    expect($record->fresh()->notice_status)->toBe('sent');
});

it('requires acknowledgement and a current notice, and drops honeypot submissions', function () {
    $page = publicApplicationPage(PageFormType::Contact);
    $this->get($page->path())->assertSee('gönderime kapalı')->assertDontSee('name="submission_token"', false);
    publishApplicationNotice(ConsentType::Contact);
    $token = publicApplicationToken($page, PageFormType::Contact);
    $data = ['submission_token' => $token, 'name' => 'Demo', 'email' => 'person@example.test', 'message' => 'Hassas mesaj'];

    $this->post(route('applications.store', $page), $data)->assertSessionHasErrors('form');
    $this->travel(4)->seconds();
    $this->post(route('applications.store', $page), $data)->assertSessionHasErrors('notice_read')->assertSessionMissing('_old_input.message');
    publishApplicationNotice(ConsentType::Contact);
    $this->post(route('applications.store', $page), $data + ['notice_read' => '1'])->assertSessionHasErrors('form');
    $this->post(route('applications.store', $page), $data + ['notice_read' => '1', 'company_website' => 'spam'])->assertSessionHas('application_received');

    $this->assertDatabaseCount('form_submissions', 0);
});

it('returns a Turkish 429 after five attempts from the same address', function () {
    $page = publicApplicationPage(PageFormType::Contact);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('applications.store', $page), ['company_website' => 'spam'])->assertRedirect();
    }

    $this->post(route('applications.store', $page))->assertStatus(429)->assertSee('Gönderim sınırına ulaştınız');
    $this->assertDatabaseCount('form_submissions', 0);
});

it('stores membership and donation independently without recipient settings', function () {
    $membership = publicApplicationPage(PageFormType::Membership);
    publishApplicationNotice(ConsentType::Membership);
    $donation = publicApplicationPage(PageFormType::Donation);
    publishApplicationNotice(ConsentType::Donation);
    $memberToken = publicApplicationToken($membership, PageFormType::Membership);
    $donationToken = publicApplicationToken($donation, PageFormType::Donation);
    $this->travel(4)->seconds();

    $this->post(route('applications.store', $membership), [
        'submission_token' => $memberToken, 'notice_read' => 1, 'first_name' => 'Demo', 'last_name' => 'Kişi',
        'email' => 'demo@example.test', 'phone' => '02120000000', 'national_id' => '10000000146',
        'faculty' => 'Fen', 'department' => 'Kimya', 'city' => 'İstanbul', 'country' => 'Türkiye',
    ])->assertSessionHasNoErrors();
    $this->post(route('applications.store', $donation), [
        'submission_token' => $donationToken, 'notice_read' => 1, 'name' => 'Demo Kişi', 'email' => 'demo@example.test',
        'period' => 'tek', 'amount' => '100.25',
    ])->assertSessionHasNoErrors();

    expect(MembershipApplication::query()->sole()->notice_status)->toBe('unconfigured')
        ->and(FormSubmission::query()->sole()->data['amount'])->toBe('100.25');
});

it('accepts scholarship documents only in an open period and keeps them private', function () {
    Storage::fake('local');
    Storage::fake('public');
    $page = publicApplicationPage(PageFormType::Scholarship);
    publishApplicationNotice(ConsentType::Scholarship);
    $this->get($page->path())->assertSee('Burs başvuruları şu anda kapalı.');
    $period = ScholarshipPeriod::factory()->create(['opens_at' => now()->subDay(), 'closes_at' => now()->addDay()]);
    $this->get($page->path())->assertSee('multipart/form-data');
    $token = publicApplicationToken($page, PageFormType::Scholarship);
    $this->travel(4)->seconds();

    $this->post(route('applications.store', $page), [
        'submission_token' => $token, 'notice_read' => '1', 'first_name' => 'Demo', 'last_name' => 'Kişi',
        'email' => 'demo@example.test', 'phone' => '02120000000', 'national_id' => '10000000146', 'birth_date' => '2002-05-10',
        'faculty' => 'Fen', 'department' => 'Kimya', 'class_year' => '2', 'student_number' => '101',
        'address' => 'Örnek adres', 'family_monthly_income' => '2500', 'household_size' => '3', 'family_details' => 'Örnek bilgi',
        'has_other_scholarship' => '0', 'statement' => 'Örnek başvuru', 'documents' => [UploadedFile::fake()->image('belge.png')],
    ])->assertSessionHasNoErrors();

    $record = ScholarshipApplication::query()->sole();
    $media = $record->getFirstMedia('documents');
    expect($record->period->is($period))->toBeTrue()->and($media?->disk)->toBe('local');
    Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
    expect(Storage::disk('public')->allFiles())->toBe([]);
});
