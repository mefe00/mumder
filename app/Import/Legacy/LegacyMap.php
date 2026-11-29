<?php

namespace App\Import\Legacy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Ledger of the legacy import. One row ties an old source row (table + key) to the record it became.
 * A source row that has an entry is never written again, so edits, trash and permanent deletes made
 * in the panel survive a re-run.
 *
 * @property int $id
 * @property string $source_table
 * @property string $source_key
 * @property string $target_type
 * @property int $target_id
 * @property string $source_hash
 */
class LegacyMap extends Model
{
    protected $table = 'legacy_map';

    protected $fillable = ['source_table', 'source_key', 'target_type', 'target_id', 'source_hash', 'imported_at'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'target_id' => 'integer',
            'imported_at' => 'datetime',
        ];
    }

    /**
     * @param  class-string<Model>  $targetClass
     */
    public static function lookup(string $table, string $key, string $targetClass): LegacyMapLookup
    {
        $entry = self::query()
            ->where('source_table', $table)
            ->where('source_key', $key)
            ->where('target_type', $targetClass)
            ->first();

        if (! $entry instanceof self) {
            return new LegacyMapLookup(LegacyMapLookup::NEW);
        }

        $query = $targetClass::query();

        // Trashed targets still count as existing: a trashed record must not be brought back.
        if (in_array(SoftDeletes::class, class_uses_recursive($targetClass), true)) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        $target = $query->find($entry->target_id);

        return $target instanceof Model
            ? new LegacyMapLookup(LegacyMapLookup::EXISTS, $target, $entry->source_hash)
            : new LegacyMapLookup(LegacyMapLookup::GONE, null, $entry->source_hash);
    }

    public static function record(string $table, string $key, Model $target, string $hash): void
    {
        self::query()->updateOrCreate(
            ['source_table' => $table, 'source_key' => $key, 'target_type' => $target::class],
            ['target_id' => (int) $target->getKey(), 'source_hash' => $hash, 'imported_at' => now()],
        );
    }

    /**
     * SHA-256 of the row as JSON with sorted keys, so the same data always gives the same hash.
     *
     * @param  array<string, mixed>  $row
     */
    public static function hashOf(array $row): string
    {
        ksort($row);

        return hash('sha256', (string) json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));
    }
}
