<?php

use App\Import\Legacy\LegacyGrants;

const GRANT_DB = 'mumder_legacy';

it('accepts a select-only account', function () {
    expect(LegacyGrants::writePrivileges([
        "GRANT USAGE ON *.* TO `mumder`@`%` IDENTIFIED BY PASSWORD '*ABC'",
        'GRANT SELECT ON `mumder_legacy`.* TO `mumder`@`%`',
    ], GRANT_DB))->toBe([]);
});

it('ignores full rights on other schemas, including the app and test databases', function () {
    expect(LegacyGrants::writePrivileges([
        'GRANT USAGE ON *.* TO `mumder`@`%`',
        'GRANT ALL PRIVILEGES ON `mumder`.* TO `mumder`@`%`',
        'GRANT ALL PRIVILEGES ON `mumder_test`.* TO `mumder`@`%`',
        'GRANT ALL PRIVILEGES ON `mumder\_test%`.* TO `mumder`@`%`',
        'GRANT SELECT ON `mumder_legacy`.* TO `mumder`@`%`',
    ], GRANT_DB))->toBe([]);
});

it('flags a global write privilege', function () {
    expect(LegacyGrants::writePrivileges(['GRANT ALL PRIVILEGES ON *.* TO `root`@`%` WITH GRANT OPTION'], GRANT_DB))
        ->toBe(['ALL PRIVILEGES ON *.*']);
});

it('flags write privileges on the legacy schema and names each one', function () {
    $found = LegacyGrants::writePrivileges(['GRANT SELECT, INSERT, update, DELETE ON `mumder_legacy`.* TO `u`@`%`'], GRANT_DB);

    expect($found)->toBe([
        'INSERT ON `mumder_legacy`.*',
        'UPDATE ON `mumder_legacy`.*',
        'DELETE ON `mumder_legacy`.*',
    ]);
});

it('flags structure privileges', function (string $privilege) {
    expect(LegacyGrants::writePrivileges(["GRANT {$privilege} ON `mumder_legacy`.* TO `u`@`%`"], GRANT_DB))
        ->toBe(["{$privilege} ON `mumder_legacy`.*"]);
})->with(['CREATE', 'DROP', 'ALTER', 'INDEX', 'CREATE VIEW', 'TRIGGER', 'ALTER ROUTINE']);

it('does not treat harmless privileges as writes', function () {
    expect(LegacyGrants::writePrivileges([
        'GRANT SELECT, SHOW VIEW, EXECUTE, REFERENCES, LOCK TABLES, CREATE TEMPORARY TABLES ON `mumder_legacy`.* TO `u`@`%`',
    ], GRANT_DB))->toBe([]);
});

it('flags a table level grant on the legacy schema', function () {
    expect(LegacyGrants::writePrivileges(['GRANT INSERT ON `mumder_legacy`.`uyeler` TO `u`@`%`'], GRANT_DB))
        ->toBe(['INSERT ON `mumder_legacy`.`uyeler`']);
});

it('flags a column level write grant and ignores a column level select', function () {
    expect(LegacyGrants::writePrivileges([
        'GRANT SELECT (id, ad_soyad), UPDATE (ad_soyad, slug) ON `mumder_legacy`.`uyeler` TO `u`@`%`',
        'GRANT SELECT (id) ON `mumder_legacy`.`icerikler` TO `u`@`%`',
    ], GRANT_DB))->toBe(['UPDATE ON `mumder_legacy`.`uyeler`']);
});

it('matches schema patterns with wildcards', function (string $schema, bool $flagged) {
    $found = LegacyGrants::writePrivileges(["GRANT DELETE ON `{$schema}`.* TO `u`@`%`"], GRANT_DB);

    expect($found !== [])->toBe($flagged);
})->with([
    'unescaped underscore is a wildcard' => ['mumder_legacy', true],
    'underscore wildcard matches another character' => ['mumder-legacy', false],
    'any single character' => ['mumder_lega_y', true],
    'percent wildcard' => ['mumder%', true],
    'percent in the middle' => ['m%legacy', true],
    'escaped underscore is literal' => ['mumder\_legacy', true],
    'escaped underscore does not match another character' => ['mumder\_legac\_', false],
    'only the app database' => ['mumder', false],
    'test wildcard' => ['mumder\_test%', false],
    'other schema' => ['other', false],
    'case is ignored' => ['MUMDER_LEGACY', true],
]);

it('treats a doubled backtick as a literal one', function () {
    expect(LegacyGrants::writePrivileges(['GRANT DELETE ON `odd``name`.* TO `u`@`%`'], 'odd`name'))
        ->toBe(['DELETE ON `odd``name`.*']);
});

it('ignores role and proxy grants and unparsable lines', function () {
    expect(LegacyGrants::writePrivileges([
        'GRANT `reader` TO `u`@`%`',
        "GRANT PROXY ON ''@'' TO 'u'@'%'",
        'something else',
    ], GRANT_DB))->toBe([]);
});

it('understands the MySQL object type keyword', function () {
    expect(LegacyGrants::writePrivileges(['GRANT ALTER ROUTINE ON PROCEDURE `mumder_legacy`.`p` TO `u`@`%`'], GRANT_DB))
        ->toBe(['ALTER ROUTINE ON `mumder_legacy`.`p`']);
});
