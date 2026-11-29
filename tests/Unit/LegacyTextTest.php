<?php

use App\Import\Legacy\LegacyText;

it('lowercases Turkish letters', function (string $input, string $expected) {
    expect(LegacyText::lower($input))->toBe($expected);
})->with([
    ['IŞIK', 'ışık'],
    ['İSTANBUL', 'istanbul'],
    ['Çağrı ÖZDEMİR', 'çağrı özdemir'],
    ['ABC', 'abc'],
]);

it('detects an all-caps name', function (string $name, bool $expected) {
    expect(LegacyText::isAllCaps($name))->toBe($expected);
})->with([
    ['ALİ YILMAZ', true],
    ['Prof. Dr. ALİ YILMAZ', false],
    ['Ali Yılmaz', false],
    ['ÇAĞRI ÖZDEMİR', true],
    ['123', false],
    ['', false],
]);

it('builds a comparable person key', function (string $name, string $expected) {
    expect(LegacyText::personKey($name))->toBe($expected);
})->with([
    ['Prof. Dr. Mert AYDOĞAN', 'mert aydoğan'],
    ['Doç. Dr. Mert Aydoğan', 'mert aydoğan'],
    ['DR. İBRAHİM  Demir', 'ibrahim demir'],
    ['Av. Ayşe Kaya', 'ayşe kaya'],
    ['Prof.Dr. Işıl Aksoy', 'ışıl aksoy'],
    ['Ahmet  Yılmaz.', 'ahmet yılmaz'],
    ['Avni Aydın', 'avni aydın'],
    ['Draman Kaya', 'draman kaya'],
]);
