<?php

namespace App\Forms;

use App\Enums\PageFormType;
use App\Models\FormSubmission;
use App\Models\ScholarshipApplication;
use Closure;
use Illuminate\Validation\Rules\File;

final class ApplicationFields
{
    /** @return array<string, array<int, mixed>> */
    public static function rules(PageFormType $type): array
    {
        $limitLinks = static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && preg_match_all('~https?://|\bwww\.~i', $value) > 3) {
                $fail('Mesajınıza en fazla üç bağlantı ekleyebilirsiniz.');
            }
        };

        if (($submissionType = $type->submissionType()) !== null) {
            $rules = FormSubmission::rulesFor($submissionType);
            $rules['message'][] = $limitLinks;

            return $rules;
        }

        $common = [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30'],
            'national_id' => ['required', 'digits:11'],
            'faculty' => ['required', 'string', 'max:150'],
            'department' => ['required', 'string', 'max:150'],
        ];

        return $type === PageFormType::Membership ? $common + [
            'birth_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'graduation_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'student_number' => ['nullable', 'string', 'max:50'],
            'profession' => ['nullable', 'string', 'max:150'],
            'organization' => ['nullable', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
        ] : $common + [
            'birth_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'class_year' => ['required', 'integer', 'between:1,8'],
            'gpa' => ['nullable', 'numeric', 'between:0,4', 'decimal:0,2'],
            'student_number' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:1000'],
            'family_monthly_income' => ['required', 'numeric', 'between:0,100000000', 'decimal:0,2'],
            'household_size' => ['required', 'integer', 'between:1,99'],
            'family_details' => ['required', 'string', 'max:3000'],
            'has_other_scholarship' => ['required', 'boolean'],
            'other_scholarship_details' => ['exclude_unless:has_other_scholarship,1', 'required', 'string', 'max:3000'],
            'statement' => ['required', 'string', 'max:5000', $limitLinks],
            'documents' => ['nullable', 'array', 'max:3'],
            'documents.*' => ['required', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(ScholarshipApplication::DOCUMENT_MAX_KB), 'extensions:pdf,jpg,jpeg,png'],
        ];
    }

    /** @return array<string, string> */
    public static function labels(PageFormType $type): array
    {
        $simple = $type->submissionType();

        return $simple === null ? [
            'first_name' => 'Ad', 'last_name' => 'Soyad', 'email' => 'E-posta', 'phone' => 'Telefon',
            'national_id' => 'T.C. kimlik numarası', 'faculty' => 'Fakülte', 'department' => 'Bölüm',
            'birth_year' => 'Doğum yılı', 'birth_date' => 'Doğum tarihi', 'graduation_year' => 'Mezuniyet yılı',
            'student_number' => 'Öğrenci numarası', 'profession' => 'Meslek', 'organization' => 'Kurum',
            'city' => 'Şehir', 'country' => 'Ülke', 'address' => 'Adres', 'class_year' => 'Sınıf',
            'gpa' => 'Not ortalaması', 'family_monthly_income' => 'Aylık hane geliri', 'household_size' => 'Hanedeki kişi sayısı',
            'family_details' => 'Aile bilgileri', 'has_other_scholarship' => 'Başka burs',
            'other_scholarship_details' => 'Diğer burs bilgileri', 'statement' => 'Başvuru açıklaması',
            'documents' => 'Belgeler', 'documents.*' => 'Belge',
        ] : FormSubmission::labelsFor($simple);
    }
}
