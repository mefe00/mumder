<?php

use App\Filament\Exports\FormSubmissionExporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('prunes every old export in one run, beyond a single chunk', function () {
    Storage::fake('local');
    $user = userWithRole('super_admin');
    $old = now()->subDays(30);

    $rows = collect(range(1, 1005))->map(fn () => [
        'file_disk' => 'local',
        'file_name' => 'x',
        'exporter' => FormSubmissionExporter::class,
        'total_rows' => 1,
        'user_id' => $user->id,
        'created_at' => $old,
        'updated_at' => $old,
    ]);
    $rows->chunk(500)->each(fn ($chunk) => DB::table('exports')->insert($chunk->all()));
    $fresh = Export::query()->create([
        'file_disk' => 'local', 'file_name' => 'x', 'exporter' => FormSubmissionExporter::class, 'total_rows' => 1, 'user_id' => $user->id,
    ]);

    $this->artisan('mumder:prune-exports')->expectsOutput('1005 dışa aktarım silindi.')->assertSuccessful();

    expect(Export::query()->pluck('id')->all())->toBe([$fresh->id]);
});
