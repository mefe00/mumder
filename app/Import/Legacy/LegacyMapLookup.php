<?php

namespace App\Import\Legacy;

use Illuminate\Database\Eloquent\Model;

/**
 * Result of LegacyMap::lookup(): one of three states.
 *
 * - NEW:    no ledger entry, the source row was never imported.
 * - EXISTS: the target is there (trashed ones included); see $target.
 * - GONE:   the ledger has an entry but the target was deleted permanently.
 */
final class LegacyMapLookup
{
    public const NEW = 'new';

    public const EXISTS = 'exists';

    public const GONE = 'gone';

    /**
     * @param  self::NEW|self::EXISTS|self::GONE  $state
     */
    public function __construct(
        public readonly string $state,
        public readonly ?Model $target = null,
        public readonly ?string $hash = null,
    ) {}

    public function isNew(): bool
    {
        return $this->state === self::NEW;
    }

    public function exists(): bool
    {
        return $this->state === self::EXISTS;
    }

    public function isGone(): bool
    {
        return $this->state === self::GONE;
    }

    /**
     * Whether the source row differs from the one imported earlier. Always false for a new row.
     */
    public function sourceChanged(string $hash): bool
    {
        return $this->hash !== null && ! hash_equals($this->hash, $hash);
    }
}
