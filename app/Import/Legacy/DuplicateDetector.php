<?php

namespace App\Import\Legacy;

use Carbon\CarbonImmutable;

/**
 * Finds news items that look like the same story entered twice. It only suggests: nothing is merged or
 * deleted, the caller marks the copies and an editor decides.
 */
final class DuplicateDetector
{
    private const WINDOW_DAYS = 7;

    private const MIN_SIMILARITY = 0.5;

    private const TOKEN_LENGTH = 5;

    private const STOP_WORDS = ['mümder', 'mumder', 've', 'ile', 'bir'];

    /**
     * Comparable words of a title: Turkish lowercase, punctuation as separator, numbers, stop words
     * ("mümder", "ve", "ile", "bir") and words shorter than 3 letters dropped, the rest cut to 5 letters
     * (so "iftar" and "iftarı" meet). Every token appears once, in order of appearance.
     *
     * @return list<string>
     */
    public static function tokens(string $title): array
    {
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', LegacyText::lower($title)) ?? '';
        $tokens = [];

        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            if ($word === '' || preg_match('/^\p{N}+$/u', $word) === 1 || in_array($word, self::STOP_WORDS, true) || mb_strlen($word) < 3) {
                continue;
            }

            $token = mb_substr($word, 0, self::TOKEN_LENGTH);

            if (! in_array($token, $tokens, true)) {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    /**
     * Two items are candidates when their dates are at most 7 days apart and the Jaccard similarity of
     * their token sets is at least 0.5. Candidates chain into clusters; the earliest item of a cluster
     * (the lower key on the same date) is the original.
     *
     * @param  list<array{key: string, title: string, date: CarbonImmutable}>  $items
     * @return array<string, string> copy key => original key
     */
    public static function clusters(array $items): array
    {
        $count = count($items);
        $tokens = array_map(fn (array $item): array => self::tokens($item['title']), $items);
        $days = array_map(fn (array $item): int => (int) floor($item['date']->startOfDay()->getTimestamp() / 86400), $items);

        // Union-find over the candidate pairs.
        $parent = range(0, max($count - 1, 0));
        $find = function (int $i) use (&$parent, &$find): int {
            return $parent[$i] === $i ? $i : $parent[$i] = $find($parent[$i]);
        };

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                if (abs($days[$i] - $days[$j]) <= self::WINDOW_DAYS && self::similarity($tokens[$i], $tokens[$j]) >= self::MIN_SIMILARITY) {
                    $parent[$find($j)] = $find($i);
                }
            }
        }

        $groups = [];

        for ($i = 0; $i < $count; $i++) {
            $groups[$find($i)][] = $i;
        }

        $result = [];

        foreach ($groups as $members) {
            if (count($members) < 2) {
                continue;
            }

            usort($members, fn (int $a, int $b): int => $days[$a] <=> $days[$b] ?: strnatcmp($items[$a]['key'], $items[$b]['key']));

            $original = $items[$members[0]]['key'];

            foreach (array_slice($members, 1) as $member) {
                $result[$items[$member]['key']] = $original;
            }
        }

        return $result;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private static function similarity(array $a, array $b): float
    {
        $union = count(array_unique([...$a, ...$b]));

        return $union === 0 ? 0.0 : count(array_intersect($a, $b)) / $union;
    }
}
