<?php

namespace App\Import\Legacy\KnownIssues;

use App\Import\Legacy\LegacyText;
use Closure;

/**
 * Problems of the old data that the revision list already knows about. They are reported, never fixed.
 *
 * The rules are a method and not a constant because PHP 8.4 does not allow closures in constants.
 * A rule that has a "section" goes to a list under that heading ("name · role") instead of the flag list.
 */
final class PeopleIssues
{
    public const BOARD_REVIEW_SECTION = 'Yönetim Kurulu gözden geçirme listesi';

    /**
     * The row handed to "match" is the role row of "uyelik_gorev" with the person's name as "ad_soyad".
     *
     * @return list<array{match: Closure(object): bool, message: string, ref: string, section?: string}>
     */
    public static function rules(): array
    {
        return [
            [
                'match' => fn (object $row): bool => ($row->kategori ?? null) === 'rektorlerimiz'
                    && LegacyText::personKey((string) ($row->ad_soyad ?? '')) === 'emin okur',
                'message' => "Doğru ad 'Mehmet Emin Okur' olabilir; editör kontrol etmeli.",
                'ref' => '2. Bölüm · İçerik 3',
            ],
            [
                'match' => fn (object $row): bool => ($row->kategori ?? null) === 'yonetim-kurulu',
                'message' => 'Yönetim Kurulu listesi editör tarafından gözden geçirilmeli.',
                'ref' => '2. Bölüm · İçerik 1',
                'section' => self::BOARD_REVIEW_SECTION,
            ],
        ];
    }
}
