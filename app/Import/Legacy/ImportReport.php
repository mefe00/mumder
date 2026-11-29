<?php

namespace App\Import\Legacy;

/**
 * Everything the import found out, collected for the console and the markdown report.
 * Strings are Turkish: the report is read by the editors, not by developers.
 */
final class ImportReport
{
    /** @var array<string, TableReport> */
    private array $tables = [];

    /** @var list<array{owner: string, path: string, reason: string}> */
    private array $missingImages = [];

    /** @var list<array{owner: string, message: string, revision: ?string}> */
    private array $flags = [];

    /** @var list<array{owner: string, column: string, value: string}> */
    private array $unmapped = [];

    /** @var array<string, list<string>> */
    private array $notes = [];

    /** @var array<string, int> */
    private array $ignoredTableRows = [];

    public function __construct(public readonly bool $dryRun = false) {}

    /**
     * Row counts of the old tables that are not imported at all (LegacySchema::ignoredTables()), for the static
     * "not imported" section. Read-only counts; identical in a dry and a real run.
     *
     * @param  array<string, int>  $counts
     */
    public function ignoredTableRows(array $counts): void
    {
        $this->ignoredTableRows = $counts;
    }

    public function table(string $name): TableReport
    {
        return $this->tables[$name] ??= new TableReport($name);
    }

    /**
     * @return array<string, TableReport>
     */
    public function tables(): array
    {
        return $this->tables;
    }

    /**
     * Whether a row of the given source table was counted as imported in this run (written or, in a
     * dry run, only counted). The TableReport name must be the source table name for this to work.
     */
    public function wasImported(string $table, string $key): bool
    {
        return isset($this->tables[$table]) && $this->tables[$table]->wasImported($key);
    }

    public function missingImage(string $owner, string $path, string $reason): void
    {
        $this->missingImages[] = ['owner' => $owner, 'path' => $path, 'reason' => $reason];
    }

    /**
     * @return list<array{owner: string, path: string, reason: string}>
     */
    public function missingImages(): array
    {
        return $this->missingImages;
    }

    /**
     * A record for an editor to look at. $revisionRef points at the revision list item it belongs to.
     */
    public function flag(string $owner, string $message, ?string $revisionRef = null): void
    {
        $this->flags[] = ['owner' => $owner, 'message' => $message, 'revision' => $revisionRef];
    }

    /**
     * @return list<array{owner: string, message: string, revision: ?string}>
     */
    public function flags(): array
    {
        return $this->flags;
    }

    /**
     * A filled legacy column that has no place in the new schema.
     */
    public function unmappedValue(string $owner, string $column, string $value): void
    {
        $this->unmapped[] = ['owner' => $owner, 'column' => $column, 'value' => $value];
    }

    /**
     * @return list<array{owner: string, column: string, value: string}>
     */
    public function unmappedValues(): array
    {
        return $this->unmapped;
    }

    /**
     * Free-form line under a heading; the same line is kept once.
     */
    public function note(string $section, string $line): void
    {
        $this->notes[$section] ??= [];

        if (! in_array($line, $this->notes[$section], true)) {
            $this->notes[$section][] = $line;
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function notes(): array
    {
        return $this->notes;
    }

    public function hasFailures(): bool
    {
        foreach ($this->tables as $table) {
            if ($table->failedCount() > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function consoleHeaders(): array
    {
        return ['Tablo', 'Kaynak', $this->dryRun ? 'Aktarılacak' : 'Aktarılan', 'Zaten aktarılmış', 'Atlanan', 'Hata'];
    }

    /**
     * One row per table, in the order of consoleHeaders().
     *
     * @return list<array<int, string|int>>
     */
    public function consoleRows(): array
    {
        $rows = [];

        foreach ($this->tables as $name => $table) {
            $rows[] = [$name, $table->sourceCount(), $table->importedCount(), $table->alreadyImportedCount(), $table->skippedCount(), $table->failedCount()];
        }

        return $rows;
    }

    /**
     * Counts per table, as stored in the activity log summary.
     *
     * @return array<string, array{source: int, imported: int, already_imported: int, skipped: int, failed: int}>
     */
    public function counts(): array
    {
        return array_map(fn (TableReport $table): array => $table->counts(), $this->tables);
    }

    public function toMarkdown(): string
    {
        $md = [];
        $md[] = $this->dryRun ? '# Eski site aktarımı: kuru çalıştırma' : '# Eski site aktarımı';
        $md[] = '';
        $md[] = $this->dryRun
            ? 'Kuru çalıştırma: veritabanına ve dosya sistemine hiçbir şey yazılmadı. "Aktarılacak" sütunu gerçek çalıştırmada aktarılacak kayıt sayısıdır.'
            : 'Gerçek çalıştırma: kayıtlar veritabanına yazıldı.';
        $md[] = '';
        $md[] = '## Özet';
        $md[] = '';
        $md[] = '| '.implode(' | ', $this->consoleHeaders()).' |';
        $md[] = '|'.str_repeat('---|', count($this->consoleHeaders()));

        foreach ($this->consoleRows() as $row) {
            $md[] = '| '.implode(' | ', array_map(fn (string|int $cell): string => $this->cell((string) $cell), $row)).' |';
        }

        $md[] = '';
        $md[] = '- Eksik görsel: '.count($this->missingImages);
        $md[] = '- İşaret: '.count($this->flags);
        $md[] = '- Eşlenmeyen değer: '.count($this->unmapped);

        foreach ($this->tables as $name => $table) {
            $details = [];

            foreach ($table->failedRows() as $key => $message) {
                $details[] = "- Hata · {$key}: {$message}";
            }

            foreach ($table->skippedRows() as $key => $reason) {
                $details[] = "- Atlanan · {$key}: {$reason}";
            }

            foreach ($table->changedKeys() as $key) {
                $details[] = "- Kaynakta değişmiş, güncellenmedi · {$key}";
            }

            if ($details !== []) {
                $md[] = '';
                $md[] = "## {$name}";
                $md[] = '';
                array_push($md, ...$details);
            }
        }

        if ($this->missingImages !== []) {
            $md[] = '';
            $md[] = '## Eksik görseller';
            $md[] = '';

            foreach ($this->missingImages as $image) {
                $path = $image['path'] === '' ? '(boş)' : $image['path'];
                $md[] = "- {$image['owner']} · {$path}: {$image['reason']}";
            }
        }

        if ($this->flags !== []) {
            $md[] = '';
            $md[] = '## İşaretler';
            $md[] = '';

            foreach ($this->flags as $flag) {
                $ref = $flag['revision'] === null ? '' : " (revizyon: {$flag['revision']})";
                $md[] = "- {$flag['owner']}: {$flag['message']}{$ref}";
            }
        }

        if ($this->unmapped !== []) {
            $md[] = '';
            $md[] = '## Eşlenmeyen değerler';
            $md[] = '';

            foreach ($this->unmapped as $value) {
                $md[] = "- {$value['owner']} · {$value['column']}: {$value['value']}";
            }
        }

        array_push($md, ...$this->notImportedSection());

        foreach ($this->notes as $section => $lines) {
            $md[] = '';
            $md[] = "## {$section}";
            $md[] = '';

            foreach ($lines as $line) {
                $md[] = "- {$line}";
            }
        }

        return implode("\n", $md)."\n";
    }

    /**
     * The fixed "Aktarılmayan tablo ve kolonlar" section, generated from the 'ignored:' entries of
     * LegacySchema::COLUMNS, so nothing the importer leaves behind goes unmentioned.
     *
     * @return list<string>
     */
    private function notImportedSection(): array
    {
        $md = ['', '## Aktarılmayan tablo ve kolonlar', ''];
        $wholeTables = LegacySchema::ignoredTables();

        foreach (LegacySchema::ignoredColumns() as $table => $columns) {
            if (in_array($table, $wholeTables, true)) {
                $rows = array_key_exists($table, $this->ignoredTableRows) ? " · {$this->ignoredTableRows[$table]} satır" : '';
                $md[] = "- `{$table}`: tablonun tamamı aktarılmaz{$rows}";
            } else {
                $md[] = "- `{$table}`: aşağıdaki kolonlar aktarılmaz";
            }

            foreach ($columns as $column => $reason) {
                $md[] = "  - `{$table}.{$column}`: {$reason}";
            }
        }

        return $md;
    }

    private function cell(string $value): string
    {
        return str_replace(['|', "\n"], ['\\|', ' '], $value);
    }
}
