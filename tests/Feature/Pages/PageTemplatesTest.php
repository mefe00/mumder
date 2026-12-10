<?php

use App\Enums\DocumentCategory;
use App\Enums\FaqCategory;
use App\Enums\PageFormType;
use App\Enums\PageTemplate;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Document;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Person;
use App\Models\Representative;
use App\Settings\DonationSettings;
use App\Settings\GeneralSettings;
use App\Settings\SocialSettings;

beforeEach(fn () => $this->withoutVite());

function templatePage(string $slug, PageTemplate $template, array $options = []): Page
{
    return Page::factory()->published()->create(['title' => ucfirst($slug), 'slug' => $slug, 'template' => $template, 'template_options' => $options]);
}

function pdfDocument(array $attributes): Document
{
    $document = Document::factory()->create($attributes);
    $document->addMediaFromString("%PDF-1.4\n%%EOF")->usingFileName('belge.pdf')->toMediaCollection('file');

    return $document;
}

it('gives a board page its board and its current members in order, without ended terms and trashed people', function () {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu']);
    $other = Board::factory()->create(['name' => 'Denetim Kurulu']);
    BoardMember::factory()->create(['board_id' => $board->id, 'person_id' => Person::factory()->create(['name' => 'İkinci Kişi', 'bio' => '<p>&nbsp;</p>']), 'role' => 'Üye', 'sort_order' => 2]);
    BoardMember::factory()->create(['board_id' => $board->id, 'person_id' => Person::factory()->create(['name' => 'Birinci Kişi', 'bio' => '<p>Başkanın paneldeki özgeçmişi.</p>']), 'role' => 'Başkan', 'is_chair' => true, 'sort_order' => 1]);
    BoardMember::factory()->term(2010, 2012)->create(['board_id' => $board->id, 'person_id' => Person::factory()->create(['name' => 'Eski Kişi']), 'sort_order' => 3]);
    BoardMember::factory()->create(['board_id' => $board->id, 'person_id' => tap(Person::factory()->create(['name' => 'Silinmiş Kişi']))->delete(), 'sort_order' => 4]);
    BoardMember::factory()->create(['board_id' => $other->id, 'sort_order' => 1]);
    templatePage('yonetim-kurulu', PageTemplate::Board, ['board_id' => $board->id]);

    $this->get('/yonetim-kurulu')->assertOk()->assertViewIs('pages.page.board')
        ->assertViewHas('board', fn (Board $viewBoard) => $viewBoard->is($board))
        ->assertViewHas('members', fn (array $members) => array_column($members, 'name') === ['Birinci Kişi', 'İkinci Kişi']
            && $members[0]['role'] === 'Başkan' && $members[0]['person'] instanceof Person && array_key_exists('photoUrl', $members[0]))
        ->assertSee('aria-controls="kurul-baskan-ozgecmis-0"', false)
        ->assertSee('Başkanın paneldeki özgeçmişi.')
        ->assertDontSee('aria-controls="kurul-uye-ozgecmis-0"', false);
});

it('gives a board page without a board an empty member list', function () {
    templatePage('kurul', PageTemplate::Board);

    $this->get('/kurul')->assertOk()->assertViewHas('board', null)->assertViewHas('members', []);
});

it('gives a founders page the founders and the former chairs of the board "yonetim-kurulu"', function () {
    $board = Board::factory()->create(['name' => 'Yönetim Kurulu']);
    Person::factory()->founder()->create(['name' => 'Kurucu B']);
    Person::factory()->founder()->create(['name' => 'Kurucu A']);
    Person::factory()->create(['name' => 'Kurucu Değil']);
    BoardMember::factory()->chair()->term(2005, 2008)->create(['board_id' => $board->id, 'person_id' => Person::factory()->create(['name' => 'Eski Başkan 1'])]);
    BoardMember::factory()->chair()->term(2009, 2012)->create(['board_id' => $board->id, 'person_id' => Person::factory()->create(['name' => 'Eski Başkan 2'])]);
    BoardMember::factory()->chair()->create(['board_id' => $board->id, 'person_id' => Person::factory()->create(['name' => 'Şimdiki Başkan'])]);
    templatePage('kurucular', PageTemplate::Founders);

    $this->get('/kurucular')->assertOk()->assertViewIs('pages.page.founders')
        ->assertViewHas('founders', fn (array $founders) => array_column($founders, 'name') === ['Kurucu A', 'Kurucu B'])
        ->assertViewHas('formerChairs', fn (array $chairs) => array_column($chairs, 'name') === ['Eski Başkan 2', 'Eski Başkan 1']
            && $chairs[0]['termStart'] === 2009 && $chairs[0]['termEnd'] === 2012);
});

it('gives a representatives page only its scope, grouped by place in order', function () {
    Representative::factory()->create(['location_name' => 'İzmir', 'person_id' => Person::factory()->create(['name' => 'İzmir Temsilcisi 1']), 'sort_order' => 1]);
    Representative::factory()->create(['location_name' => 'Ankara', 'person_id' => Person::factory()->create(['name' => 'Ankara Temsilcisi']), 'sort_order' => 2]);
    Representative::factory()->create(['location_name' => 'İzmir', 'person_id' => Person::factory()->create(['name' => 'İzmir Temsilcisi 2']), 'sort_order' => 3]);
    Representative::factory()->country()->create(['location_name' => 'Almanya', 'person_id' => Person::factory()->create(['bio' => '<p>Almanya temsilcisinin özgeçmişi.</p>']), 'sort_order' => 4]);
    Representative::factory()->create(['location_name' => 'Bursa', 'sort_order' => 5])->delete();
    templatePage('il-temsilcilikleri', PageTemplate::Representatives, ['scope' => 'il']);
    templatePage('ulke-temsilcilikleri', PageTemplate::Representatives, ['scope' => 'ulke']);

    $this->get('/il-temsilcilikleri')->assertOk()->assertViewIs('pages.page.representatives')
        ->assertViewHas('representatives', function (array $groups) {
            return array_column($groups, 'location') === ['İzmir', 'Ankara']
                && array_column($groups[0]['items'], 'name') === ['İzmir Temsilcisi 1', 'İzmir Temsilcisi 2']
                && $groups[1]['items'][0]['person'] instanceof Person;
        });
    $this->get('/ulke-temsilcilikleri')->assertViewHas('representatives', fn (array $groups) => array_column($groups, 'location') === ['Almanya'])
        ->assertSee('aria-controls="temsilci-ozgecmis-0-0"', false)
        ->assertSee('Almanya temsilcisinin özgeçmişi.');
});

it('embeds the MÜMDER map and permits the Google map frame on the contact page only', function () {
    app()->detectEnvironment(fn () => 'production');
    templatePage('iletisim', PageTemplate::Contact);

    $contact = $this->get('/iletisim')->assertOk()
        ->assertSee('https://www.google.com/maps/embed?', false)
        ->assertSee('https://www.google.com/maps?cid=9423813257929222916', false);
    $home = $this->get('/')->assertOk();

    expect($contact->headers->get('Content-Security-Policy'))->toContain('frame-src https://www.google.com/maps/embed')
        ->and($home->headers->get('Content-Security-Policy'))->not->toContain('frame-src');
});

it('gives a documents page only the documents of its category that have a file, newest year first', function () {
    pdfDocument(['category' => DocumentCategory::Charter, 'title' => 'Tüzük 2020', 'year' => 2020]);
    pdfDocument(['category' => DocumentCategory::Charter, 'title' => 'Tüzük 2024', 'year' => 2024]);
    pdfDocument(['category' => DocumentCategory::ActivityReport, 'title' => 'Rapor', 'year' => 2023]);
    Document::factory()->create(['category' => DocumentCategory::Charter, 'title' => 'Dosyasız']);
    pdfDocument(['category' => DocumentCategory::Charter, 'title' => 'Silinmiş', 'year' => 2025])->delete();
    templatePage('tuzuk', PageTemplate::Documents, ['category' => 'tuzuk']);

    $this->get('/tuzuk')->assertOk()->assertViewIs('pages.page.documents')
        ->assertViewHas('documents', function (array $documents) {
            return array_column($documents, 'title') === ['Tüzük 2024', 'Tüzük 2020']
                && $documents[0]['type'] === 'PDF'
                && str_contains($documents[0]['url'], 'belge.pdf')
                && $documents[0]['year'] === 2024
                && $documents[0]['size'] !== null;
        });
});

it('lists every category on a documents page without one and nothing for an unknown one', function () {
    pdfDocument(['category' => DocumentCategory::Charter, 'title' => 'A']);
    pdfDocument(['category' => DocumentCategory::ActivityReport, 'title' => 'B']);
    templatePage('tum-belgeler', PageTemplate::Documents);
    $broken = templatePage('bozuk', PageTemplate::Documents);
    $broken->updateQuietly(['template_options' => ['category' => 'yok']]);

    $this->get('/tum-belgeler')->assertViewHas('documents', fn (array $documents) => count($documents) === 2);
    $this->get('/bozuk')->assertOk()->assertViewHas('documents', []);
});

it('gives a faq page the questions of its category in order, cleaned', function () {
    Faq::factory()->category(FaqCategory::Scholarship)->create(['question' => 'İkinci mi?', 'sort_order' => 2]);
    Faq::factory()->category(FaqCategory::Scholarship)->create(['question' => 'Birinci mi?', 'sort_order' => 1, 'answer' => '<p>Evet</p><script>x()</script>']);
    Faq::factory()->category(FaqCategory::Donation)->create(['question' => 'Bağış mı?', 'sort_order' => 3]);
    Faq::factory()->category(FaqCategory::Scholarship)->create(['question' => 'Silinmiş mi?', 'sort_order' => 4])->delete();
    templatePage('sss', PageTemplate::Faq, ['category' => 'burs']);

    $this->get('/sss')->assertOk()->assertViewIs('pages.page.faq')
        ->assertViewHas('faqs', fn (array $faqs) => array_column($faqs, 'question') === ['Birinci mi?', 'İkinci mi?']
            && ! str_contains($faqs[0]['answer'], 'script'));
});

it('gives a contact page the contact data and drops placeholder values', function () {
    $general = app(GeneralSettings::class);
    $general->org_full_name = 'Marmara Üniversitesi Mezun ve Mensupları Derneği';
    $general->address = '{{KURUM_ADRESI}}';
    $general->phone = '0212 000 00 00';
    $general->email = '  ';
    $general->save();

    $social = app(SocialSettings::class);
    $social->instagram = 'https://instagram.com/mumder';
    $social->facebook = 'javascript:alert(1)';
    $social->nsosyal = '{{NSOSYAL_LINKI}}';
    $social->linkedin = null;
    $social->x = '';
    $social->youtube = null;
    $social->save();
    templatePage('iletisim', PageTemplate::Contact);

    $this->get('/iletisim')->assertOk()->assertViewIs('pages.page.contact')
        ->assertViewHas('contact', [
            'name' => 'Marmara Üniversitesi Mezun ve Mensupları Derneği',
            'address' => null,
            'phone' => '0212 000 00 00',
            'email' => null,
        ])
        ->assertViewHas('socials', fn (array $socials) => array_column($socials, 'key') === ['instagram'])
        ->assertSeeInOrder(['data-visual-part="contact-map"', 'href="tel:02120000000"'], false)
        ->assertDontSee('data-visual-part="contact-mail"', false)
        ->assertDontSee('{{NSOSYAL_LINKI}}');
});

it('gives donation form pages the bank accounts and other form pages none', function () {
    $donation = app(DonationSettings::class);
    $donation->bank_accounts = [
        ['bank_name' => 'Örnek Banka', 'branch' => 'Merkez', 'account_holder' => 'MÜMDER', 'iban' => 'TR330006100519786457841326', 'currency' => 'TRY'],
        ['bank_name' => 'Boş Banka', 'branch' => null, 'account_holder' => 'MÜMDER', 'iban' => '{{IBAN}}', 'currency' => 'USD'],
    ];
    $donation->save();
    $burs = templatePage('burs-ver', PageTemplate::Form, ['form_type' => 'bagis']);
    templatePage('destek-ol', PageTemplate::Form, ['form_type' => 'bagis']);
    templatePage('uye-ol', PageTemplate::Form, ['form_type' => 'uyelik']);

    $this->get('/burs-ver')->assertOk()->assertViewIs('pages.page.form')
        ->assertViewHas('formType', PageFormType::Donation)
        ->assertViewHas('bankAccounts', fn (array $accounts) => count($accounts) === 1 && $accounts[0]['bank_name'] === 'Örnek Banka')
        ->assertSee('data-iban="TR330006100519786457841326"', false)
        ->assertSeeInOrder(['TR33 0006 1005 1978 6457 8413 26', 'Hesap adı', 'Örnek Banka', 'IBAN’ı kopyala']);
    $this->get('/destek-ol')->assertViewHas('bankAccounts', fn (array $accounts) => count($accounts) === 1);
    $this->get('/uye-ol')->assertOk()->assertViewHas('formType', PageFormType::Membership)->assertViewHas('bankAccounts', []);
    expect($burs->path())->toBe('/burs-ver');
});

it('shows the default template with only the common data', function () {
    templatePage('kvkk', PageTemplate::Default);

    $this->get('/kvkk')->assertOk()->assertViewIs('pages.page.default')
        ->assertViewHasAll(['page', 'body', 'breadcrumbs', 'sectionNav'])
        ->assertViewMissing('members');
});
