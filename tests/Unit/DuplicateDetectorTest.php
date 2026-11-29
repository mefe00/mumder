<?php

use App\Import\Legacy\DuplicateDetector;
use Carbon\CarbonImmutable;

function dupItem(string $key, string $title, string $date): array
{
    return ['key' => $key, 'title' => $title, 'date' => CarbonImmutable::parse($date, 'Europe/Istanbul')];
}

it('reduces a title to its comparable tokens', function () {
    expect(DuplicateDetector::tokens('MÜMDER 30. YIL İFTARI'))->toBe(['yıl', 'iftar']);
});

it('drops numbers, stop words and short words, and cuts every token to five letters', function () {
    expect(DuplicateDetector::tokens('Mümder ve Bir Yıl: 2026, ile "Bursiyerler" Mezunlarıyla!'))->toBe(['yıl', 'bursi', 'mezun'])
        ->and(DuplicateDetector::tokens('2026 30.'))->toBe([])
        ->and(DuplicateDetector::tokens('İFTAR iftarı'))->toBe(['iftar']);
});

it('puts the four iftar news of the same day in one cluster under the first one', function () {
    $items = [
        dupItem('k15', '30. YIL İFTARI', '2026-03-07'),
        dupItem('k16', '30. YIL İFTARI', '2026-03-07'),
        dupItem('k17', 'MÜMDER 30. YIL İFTARI', '2026-03-07'),
        dupItem('k18', '2026 İFTAR', '2026-03-07'),
    ];

    expect(DuplicateDetector::clusters($items))->toBe(['k16' => 'k15', 'k17' => 'k15', 'k18' => 'k15']);
});

it('does not cluster an unrelated title three days earlier', function () {
    $items = [
        dupItem('k15', '30. YIL İFTARI', '2026-03-07'),
        dupItem('k16', '30. YIL İFTARI', '2026-03-07'),
        dupItem('k17', 'MÜMDER 30. YIL İFTARI', '2026-03-07'),
        dupItem('k18', '2026 İFTAR', '2026-03-07'),
        dupItem('k19', 'MÜMDER 30. Yılında Bursiyer ve Mezunlarıyla Aynı Sofrada!', '2026-03-04'),
    ];

    expect(DuplicateDetector::clusters($items))->not->toHaveKey('k19')
        ->and(array_values(DuplicateDetector::clusters($items)))->not->toContain('k19');
});

it('accepts a gap of seven days and refuses eight', function () {
    expect(DuplicateDetector::clusters([
        dupItem('a', 'Vakıflar Genel Müdürlüğü ziyareti', '2026-03-01'),
        dupItem('b', 'Vakıflar Genel Müdürlüğü ziyareti', '2026-03-08'),
    ]))->toBe(['b' => 'a'])
        ->and(DuplicateDetector::clusters([
            dupItem('a', 'Vakıflar Genel Müdürlüğü ziyareti', '2026-03-01'),
            dupItem('b', 'Vakıflar Genel Müdürlüğü ziyareti', '2026-03-09'),
        ]))->toBe([]);
});

it('takes the earliest date as the original, and the lower key on a tie', function () {
    expect(DuplicateDetector::clusters([
        dupItem('k9', 'Genel Kurul toplantısı yapıldı', '2026-03-05'),
        dupItem('k2', 'Genel Kurul toplantısı yapıldı', '2026-03-03'),
    ]))->toBe(['k9' => 'k2'])
        ->and(DuplicateDetector::clusters([
            dupItem('k15', 'Genel Kurul toplantısı yapıldı', '2026-03-05'),
            dupItem('k9', 'Genel Kurul toplantısı yapıldı', '2026-03-05'),
        ]))->toBe(['k15' => 'k9']);
});

it('needs a Jaccard similarity of at least one half and never matches titles without tokens', function () {
    expect(DuplicateDetector::clusters([
        dupItem('a', 'Bursiyer buluşması', '2026-03-01'),
        dupItem('b', 'Bursiyer ödülleri açıklandı yayımlandı', '2026-03-01'),
    ]))->toBe([])
        ->and(DuplicateDetector::clusters([
            dupItem('a', '2026', '2026-03-01'),
            dupItem('b', '2026', '2026-03-01'),
        ]))->toBe([]);
});
