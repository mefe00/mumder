<?php

namespace App\Import\Legacy;

/**
 * Counts and details for one imported table. In a dry run "imported" means "would be imported".
 */
final class TableReport
{
    private int $source = 0;

    /** @var array<string, true> */
    private array $imported = [];

    /** @var array<string, bool> key => whether the source row changed since the last import */
    private array $alreadyImported = [];

    /** @var array<string, string> */
    private array $skipped = [];

    /** @var array<string, string> */
    private array $failed = [];

    public function __construct(public readonly string $name) {}

    public function source(int $n): void
    {
        $this->source += $n;
    }

    public function imported(string $key): void
    {
        $this->imported[$key] = true;
    }

    public function alreadyImported(string $key, bool $sourceChanged): void
    {
        $this->alreadyImported[$key] = $sourceChanged;
    }

    public function skipped(string $key, string $reason): void
    {
        $this->skipped[$key] = $reason;
    }

    public function failed(string $key, string $message): void
    {
        $this->failed[$key] = $message;
    }

    public function wasImported(string $key): bool
    {
        return isset($this->imported[$key]);
    }

    public function sourceCount(): int
    {
        return $this->source;
    }

    public function importedCount(): int
    {
        return count($this->imported);
    }

    public function alreadyImportedCount(): int
    {
        return count($this->alreadyImported);
    }

    public function skippedCount(): int
    {
        return count($this->skipped);
    }

    public function failedCount(): int
    {
        return count($this->failed);
    }

    /**
     * @return list<string> keys of the already imported rows whose source changed since
     */
    public function changedKeys(): array
    {
        return array_map(strval(...), array_keys(array_filter($this->alreadyImported)));
    }

    /**
     * @return array<string, string> key => reason
     */
    public function skippedRows(): array
    {
        return $this->skipped;
    }

    /**
     * @return array<string, string> key => message
     */
    public function failedRows(): array
    {
        return $this->failed;
    }

    /**
     * @return array{source: int, imported: int, already_imported: int, skipped: int, failed: int}
     */
    public function counts(): array
    {
        return [
            'source' => $this->source,
            'imported' => $this->importedCount(),
            'already_imported' => $this->alreadyImportedCount(),
            'skipped' => $this->skippedCount(),
            'failed' => $this->failedCount(),
        ];
    }
}
