<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ViewException;
use Tests\Support\Dom;

/** Renders markup with the given error messages shared as $errors, the way the session middleware shares them. */
function renderWithErrors(string $template, array $messages = []): string
{
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag($messages)));

    return Blade::render($template);
}

it('binds label and input', function () {
    $html = Blade::render('<x-form.input name="full_name" label="Ad Soyad" />');

    expect(Dom::count($html, '//label[@for="full_name"][normalize-space()="Ad Soyad"]'))->toBe(1)
        ->and(Dom::count($html, '//input[@id="full_name"][@name="full_name"][@type="text"]'))->toBe(1);

    $own = Blade::render('<x-form.textarea name="message" id="mesaj" label="İleti" />');

    expect(Dom::count($own, '//label[@for="mesaj"]'))->toBe(1)
        ->and(Dom::count($own, '//textarea[@id="mesaj"][@name="message"]'))->toBe(1);
});

it('marks required fields in text', function () {
    $html = Blade::render('<x-form.input name="email" label="E-posta" type="email" :required="true" />');

    expect(Dom::texts($html, '//label'))->toBe(['E-posta (zorunlu)'])
        ->and(Dom::count($html, '//input[@required][@type="email"]'))->toBe(1);

    $optional = Blade::render('<x-form.input name="phone" label="Telefon" />');

    expect(Dom::texts($optional, '//label'))->toBe(['Telefon'])
        ->and(Dom::count($optional, '//input[@required]'))->toBe(0);
});

it('wires errors to aria-describedby and aria-invalid', function () {
    $html = renderWithErrors(
        '<x-form.input name="email" label="E-posta" help="Size bu adresten dönülür." />',
        ['email' => 'Geçerli bir e-posta adresi girin.'],
    );

    $input = Dom::query($html, '//input[@name="email"]')->item(0);
    $error = Dom::query($html, '//*[contains(normalize-space(), "Geçerli bir e-posta adresi girin.")][@id]')->item(0);
    $help = Dom::query($html, '//*[normalize-space()="Size bu adresten dönülür."][@id]')->item(0);

    expect($input->getAttribute('aria-invalid'))->toBe('true')
        ->and($error)->not->toBeNull()
        ->and($help)->not->toBeNull()
        ->and(explode(' ', $input->getAttribute('aria-describedby')))->toBe([$help->getAttribute('id'), $error->getAttribute('id')])
        // The message starts with the word "Hata", so the colour is not the only signal.
        ->and(trim($error->textContent))->toStartWith('Hata:');
});

it('leaves out aria-invalid and the error when the field is valid', function () {
    $html = renderWithErrors('<x-form.input name="email" label="E-posta" help="Yardım." />', ['phone' => 'Telefon hatalı.']);

    $input = Dom::query($html, '//input[@name="email"]')->item(0);

    expect($input->hasAttribute('aria-invalid'))->toBeFalse()
        ->and($input->getAttribute('aria-describedby'))->toBe('email-help')
        ->and($html)->not->toContain('Telefon hatalı.');

    $plain = renderWithErrors('<x-form.input name="email" label="E-posta" />');

    expect(Dom::query($plain, '//input')->item(0)->hasAttribute('aria-describedby'))->toBeFalse();
});

it('shows an error given as a prop without touching the shared errors', function () {
    $html = Blade::render('<x-form.input name="email" label="E-posta" error="Bu alan boş bırakılamaz." />');

    $input = Dom::query($html, '//input')->item(0);

    expect($input->getAttribute('aria-invalid'))->toBe('true')
        ->and($input->getAttribute('aria-describedby'))->toBe('email-error')
        ->and(Dom::count($html, '//p[@id="email-error"][contains(., "Bu alan boş bırakılamaz.")]'))->toBe(1);
});

it('keeps old input', function () {
    request()->setLaravelSession(app('session.store'));
    session()->flashInput(['email' => 'ayse@example.org', 'message' => 'Merhaba', 'city' => 'ankara', 'consent' => '1', 'topic' => 'burs']);
    // flashInput() writes the new input; a request after the redirect reads it back as old input.
    session()->ageFlashData();

    $html = Blade::render(<<<'BLADE'
        <x-form.input name="email" label="E-posta" value="varsayilan@example.org" />
        <x-form.textarea name="message" label="İleti" />
        <x-form.select name="city" label="Şehir" :options="['istanbul' => 'İstanbul', 'ankara' => 'Ankara']" />
        <x-form.checkbox name="consent" label="Onaylıyorum" />
        <x-form.radio-group name="topic" label="Konu" :options="['uyelik' => 'Üyelik', 'burs' => 'Burs']" />
    BLADE);

    expect(Dom::count($html, '//input[@name="email"][@value="ayse@example.org"]'))->toBe(1)
        ->and(Dom::texts($html, '//textarea[@name="message"]'))->toBe(['Merhaba'])
        ->and(Dom::count($html, '//select[@name="city"]/option[@value="ankara"][@selected]'))->toBe(1)
        ->and(Dom::count($html, '//input[@type="checkbox"][@name="consent"][@checked]'))->toBe(1)
        ->and(Dom::count($html, '//input[@type="radio"][@value="burs"][@checked]'))->toBe(1)
        ->and(Dom::count($html, '//input[@type="radio"][@checked]'))->toBe(1);
});

it('uses the given value when there is no old input', function () {
    $html = Blade::render(<<<'BLADE'
        <x-form.input name="email" label="E-posta" value="ayse@example.org" />
        <x-form.select name="city" label="Şehir" value="ankara" :options="['istanbul' => 'İstanbul', 'ankara' => 'Ankara']" />
        <x-form.checkbox name="consent" label="Onaylıyorum" :checked="true" />
    BLADE);

    expect(Dom::count($html, '//input[@name="email"][@value="ayse@example.org"]'))->toBe(1)
        ->and(Dom::count($html, '//option[@value="ankara"][@selected]'))->toBe(1)
        ->and(Dom::count($html, '//input[@type="checkbox"][@checked]'))->toBe(1);
});

it('groups radios in a fieldset with a legend', function () {
    $html = renderWithErrors(
        '<x-form.radio-group name="topic" label="Konu" :required="true" help="Birini seçin." :options="[\'uyelik\' => \'Üyelik\', \'burs\' => \'Burs\']" />',
        ['topic' => 'Bir konu seçin.'],
    );

    $fieldset = Dom::query($html, '//fieldset')->item(0);

    expect(Dom::count($html, '//fieldset/legend'))->toBe(1)
        ->and(Dom::texts($html, '//fieldset/legend'))->toBe(['Konu (zorunlu)'])
        ->and(Dom::count($html, '//fieldset//input[@type="radio"][@name="topic"]'))->toBe(2)
        ->and(Dom::texts($html, '//fieldset//label'))->toBe(['Üyelik', 'Burs'])
        ->and($fieldset->getAttribute('aria-invalid'))->toBe('true')
        ->and(explode(' ', $fieldset->getAttribute('aria-describedby')))->toBe(['topic-help', 'topic-error'])
        ->and(Dom::count($html, '//p[@id="topic-error"]'))->toBe(1);

    // Each radio is bound to its own label through a unique id.
    foreach (Dom::query($html, '//input[@type="radio"]') as $radio) {
        expect(Dom::count($html, '//label[@for="'.$radio->getAttribute('id').'"]'))->toBe(1);
    }
});

it('renders a select with a native list of options', function () {
    $html = Blade::render('<x-form.select name="city" label="Şehir" placeholder="Seçiniz" :required="true" :options="[\'istanbul\' => \'İstanbul\', \'ankara\' => \'Ankara\']" />');

    expect(Dom::count($html, '//label[@for="city"]'))->toBe(1)
        ->and(Dom::count($html, '//select[@id="city"][@required]'))->toBe(1)
        ->and(Dom::texts($html, '//select/option'))->toBe(['Seçiniz', 'İstanbul', 'Ankara'])
        ->and(Dom::count($html, '//select/option[@value=""]'))->toBe(1);
});

it('renders a checkbox whose label is part of the click target', function () {
    $html = Blade::render('<x-form.checkbox name="consent" label="Bilgilendirmeyi okudum" :required="true" help="Okumadan devam edilemez." />');

    expect(Dom::count($html, '//label[@for="consent"]//input[@type="checkbox"][@id="consent"][@name="consent"][@value="1"][@required]'))->toBe(1)
        ->and(Dom::texts($html, '//label[@for="consent"]'))->toBe(['Bilgilendirmeyi okudum (zorunlu)'])
        ->and(Dom::query($html, '//input')->item(0)->getAttribute('aria-describedby'))->toBe('consent-help');
});

it('gives every field a 16 px text size and a touch height of 44 px or more', function () {
    $html = Blade::render(<<<'BLADE'
        <x-form.input name="a" label="A" />
        <x-form.select name="b" label="B" :options="['x' => 'X']" />
        <x-form.textarea name="c" label="C" />
    BLADE);

    foreach (Dom::query($html, '//input|//select|//textarea') as $field) {
        expect($field->getAttribute('class'))->toContain('text-base')->toContain('min-h-12');
    }
});

it('passes extra attributes to the field', function () {
    $html = Blade::render('<x-form.input name="email" label="E-posta" autocomplete="email" maxlength="120" />');

    expect(Dom::count($html, '//input[@autocomplete="email"][@maxlength="120"]'))->toBe(1);
});

it('prints a success alert as a polite status', function () {
    $html = Blade::render('<x-alert tone="success">Başvurunuz alındı.</x-alert>');

    expect(Dom::count($html, '//div[@role="status"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@role="alert"]'))->toBe(0)
        ->and(Dom::texts($html, '//div[@role="status"]')[0])->toContain('Başarılı')->toContain('Başvurunuz alındı.');
});

it('prints a danger alert as an assertive alert', function () {
    $html = Blade::render('<x-alert tone="danger" title="Gönderilemedi">Lütfen alanları gözden geçirin.</x-alert>');

    expect(Dom::count($html, '//div[@role="alert"]'))->toBe(1)
        ->and(Dom::count($html, '//*[@role="status"]'))->toBe(0)
        ->and(Dom::texts($html, '//div[@role="alert"]')[0])->toContain('Gönderilemedi')->toContain('Lütfen alanları gözden geçirin.');
});

it('rejects an unknown alert tone', function () {
    Blade::render('<x-alert tone="warning">Dikkat</x-alert>');
})->throws(ViewException::class, 'Unknown alert tone [warning]');
