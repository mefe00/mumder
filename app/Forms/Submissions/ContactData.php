<?php

namespace App\Forms\Submissions;

use Illuminate\Validation\Rule;

/**
 * Fields of the contact form (FORMS_PLAN §3). Phone is optional: data minimisation.
 */
final class ContactData
{
    /** @var array<string, string> value => label */
    public const SUBJECTS = [
        'genel' => 'Genel',
        'burs' => 'Burs',
        'uyelik' => 'Üyelik',
        'basin' => 'Basın',
        'diger' => 'Diğer',
    ];

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', Rule::in(array_keys(self::SUBJECTS))],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string> field => label
     */
    public static function labels(): array
    {
        return [
            'name' => 'Ad soyad',
            'email' => 'E-posta',
            'phone' => 'Telefon',
            'subject' => 'Konu',
            'message' => 'Mesaj',
        ];
    }
}
