<?php

namespace App\Forms\Submissions;

use Illuminate\Validation\Rule;

/**
 * Fields of the donation pledge form (FORMS_PLAN §3). No payment is taken; this is only a pledge.
 */
final class DonationPledgeData
{
    /** @var array<string, string> value => label */
    public const PERIODS = [
        'tek' => 'Tek sefer',
        'aylik' => 'Aylık',
        'yillik' => 'Yıllık',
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
            'amount' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'period' => ['required', 'string', Rule::in(array_keys(self::PERIODS))],
            'project' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:5000'],
            'hide_name' => ['boolean'],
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
            'amount' => 'Tutar',
            'period' => 'Periyot',
            'project' => 'Proje',
            'message' => 'Mesaj',
            'hide_name' => 'Adım bağışçı listesinde görünmesin',
        ];
    }
}
