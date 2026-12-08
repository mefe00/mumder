@php($scholarship = $type === \App\Enums\PageFormType::Scholarship)

<fieldset>
    <legend class="mb-4 font-serif text-xl text-navy">Kimlik ve iletişim</legend>
    <div class="grid gap-5 md:grid-cols-2">
        <x-form.input name="first_name" label="Ad" maxlength="100" autocomplete="given-name" required />
        <x-form.input name="last_name" label="Soyad" maxlength="100" autocomplete="family-name" required />
        <x-form.input name="email" label="E-posta" type="email" maxlength="191" autocomplete="email" required />
        <x-form.input name="phone" label="Telefon" type="tel" maxlength="30" autocomplete="tel" required />
        <x-form.input name="national_id" label="T.C. kimlik numarası" inputmode="numeric" maxlength="11" minlength="11" autocomplete="off" required />
        @if ($scholarship)
            <x-form.input name="birth_date" label="Doğum tarihi" type="date" min="1900-01-01" :max="today()->toDateString()" autocomplete="bday" required />
        @else
            <x-form.input name="birth_year" label="Doğum yılı" type="number" min="1900" :max="now()->year" autocomplete="bday-year" />
        @endif
    </div>
</fieldset>

<fieldset>
    <legend class="mb-4 font-serif text-xl text-navy">Eğitim bilgileri</legend>
    <div class="grid gap-5 md:grid-cols-2">
        <x-form.input name="faculty" label="Fakülte" maxlength="150" required />
        <x-form.input name="department" label="Bölüm" maxlength="150" required />
        <x-form.input name="student_number" label="Öğrenci numarası" maxlength="50" :required="$scholarship" />
        @if ($scholarship)
            <x-form.input name="class_year" label="Sınıf" type="number" min="1" max="8" required />
            <x-form.input name="gpa" label="Not ortalaması (4 üzerinden)" type="number" min="0" max="4" step="0.01" />
        @else
            <x-form.input name="graduation_year" label="Mezuniyet yılı" type="number" min="1900" :max="now()->year" />
        @endif
    </div>
</fieldset>

@if ($scholarship)
    <fieldset class="space-y-5">
        <legend class="mb-4 font-serif text-xl text-navy">Hane ve burs bilgileri</legend>
        <div class="grid gap-5 md:grid-cols-2">
            <x-form.input name="family_monthly_income" label="Aylık hane geliri (TL)" type="number" min="0" max="100000000" step="0.01" required />
            <x-form.input name="household_size" label="Hanedeki kişi sayısı" type="number" min="1" max="99" required />
        </div>
        <x-form.textarea name="family_details" label="Aile bilgileri" help="Anne ve babanın çalışma durumunu ve kardeşlerin öğrenim durumunu özetleyin." maxlength="3000" required />
        <x-form.select name="has_other_scholarship" label="Başka bir burs alıyor musunuz?" placeholder="Seçiniz" :options="[0 => 'Hayır', 1 => 'Evet']" required />
        <x-form.textarea name="other_scholarship_details" label="Diğer burs bilgileri" help="Başka bir burs alıyorsanız kurum ve burs bilgilerini belirtin." maxlength="3000" />
        <x-form.textarea name="statement" label="Başvuru açıklaması" maxlength="5000" required />
        <div>
            <x-form.label for="documents">Destekleyici belgeler</x-form.label>
            <x-form.help id="documents-help">PDF, JPG veya PNG biçiminde en fazla üç dosya ekleyebilirsiniz. Dosya başına sınır 10 MB.</x-form.help>
            @php($documentError = $errors->first('documents') ?: $errors->first('documents.*'))
            <input id="documents" name="documents[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png"
                aria-describedby="documents-help{{ $documentError ? ' documents-error' : '' }}"
                @if ($documentError) aria-invalid="true" @endif class="mt-2 block w-full rounded-md border border-ink-muted bg-white p-3 text-base">
            <x-form.error id="documents-error" :message="$documentError" />
        </div>
    </fieldset>
@else
    <fieldset>
        <legend class="mb-4 font-serif text-xl text-navy">İş ve ikamet bilgileri</legend>
        <div class="grid gap-5 md:grid-cols-2">
            <x-form.input name="profession" label="Meslek" maxlength="150" />
            <x-form.input name="organization" label="Kurum" maxlength="150" autocomplete="organization" />
            <x-form.input name="city" label="Şehir" maxlength="100" autocomplete="address-level2" required />
            <x-form.input name="country" label="Ülke" maxlength="100" value="Türkiye" autocomplete="country-name" required />
        </div>
    </fieldset>
@endif
<x-form.textarea name="address" label="Adres" maxlength="1000" autocomplete="street-address" :required="$scholarship" />
