@php($donation = $type === \App\Enums\PageFormType::Donation)

@if ($donation)
    <p class="text-ink-muted">Bu form bağış taahhüdünüzü iletir. Ödemenizi banka hesap bilgileriyle yapabilirsiniz.</p>
@endif
<div class="grid gap-5 md:grid-cols-2">
    <x-form.input name="name" label="Ad soyad" maxlength="120" autocomplete="name" required />
    <x-form.input name="email" label="E-posta" type="email" maxlength="191" autocomplete="email" required />
    <x-form.input name="phone" label="Telefon" type="tel" maxlength="30" autocomplete="tel" />
    @if ($donation)
        <x-form.input name="amount" label="Tutar (TL)" type="number" min="1" max="100000000" step="0.01" inputmode="decimal" required />
        <x-form.select name="period" label="Periyot" :options="\App\Forms\Submissions\DonationPledgeData::PERIODS" value="tek" required />
        <x-form.input name="project" label="Proje" maxlength="120" :value="$page->slug === 'burs-ver' ? 'Burs Ver' : null" />
    @else
        <x-form.select name="subject" label="Konu" placeholder="Seçiniz" :options="\App\Forms\Submissions\ContactData::SUBJECTS" />
    @endif
</div>
<x-form.textarea name="message" label="Mesaj" maxlength="5000" :required="! $donation" />
@if ($donation)
    <x-form.checkbox name="hide_name" label="Adım bağışçı listesinde görünmesin." />
@endif
