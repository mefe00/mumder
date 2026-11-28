<?php

namespace App\Console\Commands;

use Filament\Actions\Exports\Models\Export;
use Illuminate\Console\Command;

/**
 * Export files hold applicant data, so they are kept only for a short while: this removes the
 * export rows older than N days together with their files on the export disk.
 */
class PruneExports extends Command
{
    protected $signature = 'mumder:prune-exports {--days=7 : Bu günden eski dışa aktarımlar silinir}';

    protected $description = 'Eski dışa aktarım kayıtlarını ve dosyalarını siler';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('--days en az 1 olmalıdır.');

            return self::FAILURE;
        }

        $count = 0;

        Export::query()
            ->where('created_at', '<', now()->subDays($days))
            ->chunkById(500, function ($exports) use (&$count): void {
                foreach ($exports as $export) {
                    $export->deleteFileDirectory();
                    $export->delete();

                    $count++;
                }
            });

        $this->info("{$count} dışa aktarım silindi.");

        return self::SUCCESS;
    }
}
