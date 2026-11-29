<?php

namespace App\Console\Commands;

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\ImportPipeline;
use App\Import\Legacy\LegacyGrants;
use App\Import\Legacy\LegacySchema;
use App\Models\Board;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\ActivityLogStatus;
use Throwable;

class ImportLegacy extends Command
{
    protected $signature = 'mumder:import
        {--dry-run : Veritabanına yazmadan ne aktarılacağını raporlar}
        {--source=/legacy-site : Eski sitenin kök klasörü (uploads/, image/, .html)}';

    protected $description = 'Eski sitenin verisini yeni veritabanına aktarır (tekrar çalıştırılabilir)';

    /** Boards the import files its members under; BoardsSeeder creates them. */
    private const REQUIRED_BOARDS = ['yonetim-kurulu', 'denetim-kurulu', 'istisare-kurulu', 'rektorlerimiz'];

    public function handle(ImportPipeline $pipeline): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $source = (string) $this->option('source');

        if (! $this->preflight($source)) {
            $this->error('Önkontroller geçmedi, hiçbir şey aktarılmadı.');

            return self::FAILURE;
        }

        $ctx = ImportContext::make($source, $dryRun);
        $failed = false;

        $this->info($dryRun ? 'Kuru çalıştırma: veritabanına ve dosya sistemine yazılmayacak.' : 'Aktarım başlıyor.');

        // Row-by-row activity records would bury the log; one summary is written at the end instead.
        $status = app(ActivityLogStatus::class);
        $loggingWasOff = $status->disabled();
        $status->disable();

        try {
            foreach ($pipeline->steps() as $step) {
                $this->line('» '.$step->name());

                try {
                    $step->run($ctx);
                } catch (Throwable $e) {
                    $failed = true;
                    $ctx->report->note('Çöken adımlar', "{$step->name()}: ".$e::class.': '.$e->getMessage());
                    $this->error("{$step->name()} adımı durdu: ".$e->getMessage());

                    // Later steps rely on the earlier ones; running them on a half-done base would only mislead.
                    break;
                }
            }
        } finally {
            if (! $loggingWasOff) {
                $status->enable();
            }
        }

        try {
            $ctx->report->ignoredTableRows(LegacySchema::ignoredTableRowCounts(DB::connection('legacy')));
        } catch (Throwable $e) {
            $failed = true;
            $ctx->report->note('Çöken adımlar', 'Aktarılmayan tabloların satır sayısı okunamadı: '.$e::class);
        }

        $failed = $failed || $ctx->report->hasFailures();

        if (! $dryRun) {
            activity()
                ->withProperties($ctx->report->counts())
                ->log('Eski siteden içerik aktarıldı');
        }

        $path = $this->writeReport($ctx);

        $this->newLine();
        $this->table($ctx->report->consoleHeaders(), $ctx->report->consoleRows());
        $this->line('Eksik görsel: '.count($ctx->report->missingImages())
            .' · İşaret: '.count($ctx->report->flags())
            .' · Eşlenmeyen değer: '.count($ctx->report->unmappedValues()));
        $this->line("Rapor: {$path}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Everything that must hold before the first step. Prints each problem; true when there is none.
     */
    private function preflight(string $source): bool
    {
        $ok = true;

        try {
            DB::connection('legacy')->getPdo();
            $connected = true;
        } catch (Throwable $e) {
            $connected = false;
            $ok = false;
            $this->error('Eski veritabanına bağlanılamadı: '.$e->getMessage());
        }

        if ($connected) {
            if (! $this->legacyIsReadOnly()) {
                $ok = false;
            }

            try {
                foreach (LegacySchema::assertMatches(DB::connection('legacy')) as $message) {
                    $ok = false;
                    $this->error($message);
                }
            } catch (Throwable $e) {
                $ok = false;
                $this->error('Eski veritabanı şeması okunamadı: '.$e->getMessage());
            }
        }

        $present = Board::query()->whereIn('slug', self::REQUIRED_BOARDS)->pluck('slug')->all();

        if (array_diff(self::REQUIRED_BOARDS, $present) !== []) {
            $ok = false;
            $this->error('Kurullar eksik ('.implode(', ', array_diff(self::REQUIRED_BOARDS, $present)).'). Önce php artisan db:seed çalıştırın.');
        }

        if (! is_dir($source)) {
            $ok = false;
            $this->error("Kaynak klasörü bulunamadı: {$source}");
        }

        return $ok;
    }

    /**
     * The old database must never be written to (SPEC §0): stops when the connection's account holds a
     * write privilege that reaches it. Skipped when the driver cannot list grants (sqlite).
     */
    private function legacyIsReadOnly(): bool
    {
        $connection = DB::connection('legacy');

        try {
            $lines = app(LegacyGrants::class)->lines($connection);

            if ($lines === null) {
                return true;
            }

            $writes = LegacyGrants::writePrivileges($lines, $connection->getDatabaseName());
        } catch (Throwable $e) {
            $this->error('Eski veritabanı kullanıcısının yetkileri okunamadı: '.$e->getMessage());

            return false;
        }

        if ($writes === []) {
            return true;
        }

        $this->error('Eski veritabanı kullanıcısının yazma yetkisi var: '.implode(', ', $writes)
            .'. Eski veritabanına yalnız SELECT yetkili bir kullanıcıyla bağlanılmalı (LEGACY_DB_USERNAME ve LEGACY_DB_PASSWORD).');

        return false;
    }

    private function writeReport(ImportContext $ctx): string
    {
        $disk = Storage::disk('local');
        $relative = 'import-reports/'.now()->format('Ymd-His').($ctx->dryRun ? '-dry-run' : '').'.md';

        $disk->put($relative, $ctx->report->toMarkdown());

        return $disk->path($relative);
    }
}
