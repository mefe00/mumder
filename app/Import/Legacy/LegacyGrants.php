<?php

namespace App\Import\Legacy;

use Illuminate\Database\Connection;

/**
 * Checks that the account behind the "legacy" connection cannot write to the old database. The connection
 * credentials fall back to the DB_* values, so nothing else guarantees the old data stays untouched.
 *
 * Only grants that reach the legacy schema count: global (*.*), the schema itself and its tables or columns,
 * including schema patterns with the _ and % wildcards. Roles are not expanded.
 */
class LegacyGrants
{
    /** Privileges that let an account change data or structure. Others (SELECT, USAGE, ...) are harmless here. */
    private const WRITE_PRIVILEGES = [
        'ALL', 'ALL PRIVILEGES', 'INSERT', 'UPDATE', 'DELETE', 'DELETE HISTORY', 'CREATE', 'CREATE VIEW',
        'CREATE ROUTINE', 'DROP', 'ALTER', 'ALTER ROUTINE', 'INDEX', 'TRIGGER', 'EVENT', 'SUPER',
    ];

    private const IDENTIFIER = '(`(?:[^`]|``)*`|\*|[\w$]+)';

    /**
     * The raw `SHOW GRANTS` lines of the connected account, or null when the driver has no such statement
     * (sqlite) and the check is skipped.
     *
     * @return list<string>|null
     */
    public function lines(Connection $legacy): ?array
    {
        if ($legacy->getDriverName() === 'sqlite') {
            return null;
        }

        return array_map(
            fn (object $row): string => (string) array_values((array) $row)[0],
            $legacy->select('SHOW GRANTS'),
        );
    }

    /**
     * Write privileges, formatted as "INSERT ON `db`.*", that apply to the given database.
     *
     * @param  list<string>  $grantLines
     * @return list<string>
     */
    public static function writePrivileges(array $grantLines, string $database): array
    {
        $found = [];

        foreach ($grantLines as $line) {
            $pattern = '/^\s*GRANT\s+(?<privileges>.+?)\s+ON\s+(?:(?:TABLE|FUNCTION|PROCEDURE|PACKAGE(?: BODY)?)\s+)?'
                .'(?<target>(?<schema>'.self::IDENTIFIER.')\s*\.\s*'.self::IDENTIFIER.')\s+TO\s/isu';

            if (preg_match($pattern, $line, $m) !== 1 || ! self::appliesTo($m['schema'], $database)) {
                continue;
            }

            foreach (self::privileges($m['privileges']) as $privilege) {
                if (in_array($privilege, self::WRITE_PRIVILEGES, true)) {
                    $found[] = "{$privilege} ON {$m['target']}";
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Upper-cased privilege names with any column list ("UPDATE (name, slug)") removed.
     *
     * @return list<string>
     */
    private static function privileges(string $list): array
    {
        $list = (string) preg_replace('/\([^)]*\)/', '', $list);

        return array_values(array_filter(array_map(
            fn (string $privilege): string => strtoupper(trim((string) preg_replace('/\s+/', ' ', $privilege))),
            explode(',', $list),
        )));
    }

    /**
     * Whether a grant's schema part covers the database: "*" always does, anything else is a LIKE pattern
     * ("_" any one character, "%" any run, backslash escapes) compared without regard to case.
     */
    private static function appliesTo(string $schemaPart, string $database): bool
    {
        if ($schemaPart === '*') {
            return true;
        }

        $name = str_starts_with($schemaPart, '`') ? str_replace('``', '`', substr($schemaPart, 1, -1)) : $schemaPart;
        $regex = '';

        for ($i = 0, $length = strlen($name); $i < $length; $i++) {
            $char = $name[$i];

            if (($char === '\\') && $i + 1 < $length) {
                $regex .= preg_quote($name[++$i], '/');
            } elseif ($char === '_') {
                $regex .= '.';
            } elseif ($char === '%') {
                $regex .= '.*';
            } else {
                $regex .= preg_quote($char, '/');
            }
        }

        return preg_match('/^'.$regex.'$/isu', $database) === 1;
    }
}
