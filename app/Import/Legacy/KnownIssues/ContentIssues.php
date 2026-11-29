<?php

namespace App\Import\Legacy\KnownIssues;

use App\Import\Legacy\LegacyHtml;
use App\Import\Legacy\LegacyText;
use Closure;

/**
 * Problems in the old news and events that an editor must look at. The importer never fixes them:
 * each match becomes a flag in the report, the text stays as it was.
 *
 * The rules are a method and not a constant because PHP 8.4 does not allow closures in constants
 * (PeopleIssues does the same). An empty "ref" means no revision list item belongs to the rule.
 */
final class ContentIssues
{
    /**
     * The row handed to "match" is the legacy "icerikler" row (baslik, ozet_icerik, tip ...).
     *
     * @return list<array{match: Closure(object): bool, message: string, ref: string}>
     */
    public static function rules(): array
    {
        return [
            [
                'match' => fn (object $row): bool => preg_match('/\bOlağın\b/u', self::text($row)) === 1,
                'message' => "Yazım: 'Olağan' olmalı",
                'ref' => '2. Bölüm · İçerik 5',
            ],
            [
                'match' => fn (object $row): bool => str_contains(LegacyText::lower(self::title($row)), LegacyText::lower('Türk Hava Yolları')),
                'message' => 'Görsel ile metin çelişiyor; editör hangisinin doğru olduğuna karar vermeli',
                'ref' => '2. Bölüm · İçerik 7',
            ],
            [
                'match' => fn (object $row): bool => self::misspelledName($row),
                'message' => 'Yazım: MÜMDER',
                'ref' => '2. Bölüm · Burs 2',
            ],
            [
                'match' => fn (object $row): bool => ($row->tip ?? 'Haber') === 'Haber'
                    && str_contains(LegacyText::lower(self::title($row)), 'duyuru'),
                'message' => 'Tür Duyuru olabilir',
                'ref' => '',
            ],
        ];
    }

    /**
     * "Mümder" or "Mumder" in the title or the text, written in any way but all capitals.
     */
    private static function misspelledName(object $row): bool
    {
        if (preg_match_all('/\bm[üu]mder/iu', self::title($row).' '.self::text($row), $matches) < 1) {
            return false;
        }

        foreach ($matches[0] as $word) {
            if (! LegacyText::isAllCaps($word)) {
                return true;
            }
        }

        return false;
    }

    private static function title(object $row): string
    {
        return (string) ($row->baslik ?? '');
    }

    private static function text(object $row): string
    {
        return LegacyHtml::plainText((string) ($row->ozet_icerik ?? ''), PHP_INT_MAX) ?? '';
    }
}
