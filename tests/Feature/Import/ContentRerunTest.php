<?php

use App\Import\Legacy\ImportContext;
use App\Import\Legacy\LegacyMap;
use App\Import\Legacy\Steps\ContentStep;
use App\Models\Gallery;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Legacy\LegacyDatabase;
use Tests\Fixtures\Legacy\LegacySite;

function rerunContent(string $source): ImportContext
{
    $ctx = ImportContext::make($source);
    (new ContentStep)->run($ctx);

    return $ctx;
}

function rerunPost(int $id): Post
{
    $target = LegacyMap::lookup('icerikler', (string) $id, Post::class)->target;
    assert($target instanceof Post);

    return $target;
}

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    LegacyDatabase::fresh();
    $this->source = LegacySite::make(['uploads/haberler/a-1.webp', 'uploads/haberler/a-2.webp']);
    $this->id = LegacyDatabase::content([
        'baslik' => 'Genel Kurul toplantısı yapıldı',
        'gorseller' => json_encode(['uploads/haberler/a-1.webp', 'uploads/haberler/a-2.webp']),
    ]);
    rerunContent($this->source);
});

it('keeps a title edited in the panel and creates no copy on a re-run', function () {
    rerunPost($this->id)->update(['title' => 'Panelde düzeltilmiş başlık']);

    $ctx = rerunContent($this->source);

    expect(rerunPost($this->id)->title)->toBe('Panelde düzeltilmiş başlık')
        ->and(Post::withTrashed()->count())->toBe(1)
        ->and(Gallery::withTrashed()->count())->toBe(1)
        ->and(DB::table('media')->count())->toBe(2)
        ->and($ctx->report->table('icerikler')->counts())->toBe(['source' => 1, 'imported' => 0, 'already_imported' => 1, 'skipped' => 0, 'failed' => 0])
        ->and($ctx->report->table('icerikler')->changedKeys())->toBe([])
        ->and($ctx->report->toMarkdown())->toContain('Zaten aktarılmış');
});

it('lists a changed source row as changed and does not update it', function () {
    DB::connection('legacy')->table('icerikler')->where('id', $this->id)->update(['baslik' => 'Kaynakta değişen başlık']);

    $ctx = rerunContent($this->source);

    expect(rerunPost($this->id)->title)->toBe('Genel Kurul toplantısı yapıldı')
        ->and($ctx->report->table('icerikler')->changedKeys())->toBe([(string) $this->id])
        ->and($ctx->report->toMarkdown())->toContain('Kaynakta değişmiş, güncellenmedi');
});

it('leaves a trashed news item in the trash', function () {
    rerunPost($this->id)->delete();

    $ctx = rerunContent($this->source);

    expect(Post::withTrashed()->count())->toBe(1)
        ->and(Post::query()->count())->toBe(0)
        ->and(Post::withTrashed()->firstOrFail()->trashed())->toBeTrue()
        ->and($ctx->report->table('icerikler')->alreadyImportedCount())->toBe(1);
});

it('does not bring back a news item deleted for good', function () {
    rerunPost($this->id)->forceDelete();

    $ctx = rerunContent($this->source);

    expect(Post::withTrashed()->count())->toBe(0)
        ->and($ctx->report->table('icerikler')->importedCount())->toBe(0)
        ->and($ctx->report->table('icerikler')->skippedRows())->toBe([(string) $this->id => 'panelden silinmiş, yeniden oluşturulmadı']);
});

it('does not flag a cleared duplicate candidate again', function () {
    $copy = LegacyDatabase::content(['baslik' => 'Genel Kurul toplantısı yapıldı', 'gorseller' => null]);
    rerunContent($this->source);

    expect(rerunPost($copy)->possible_duplicate_of_id)->toBe(rerunPost($this->id)->id);

    Post::query()->whereKey(rerunPost($copy)->id)->update(['possible_duplicate_of_id' => null]);

    $ctx = rerunContent($this->source);

    expect(rerunPost($copy)->possible_duplicate_of_id)->toBeNull()
        ->and(Post::query()->whereNotNull('possible_duplicate_of_id')->count())->toBe(0)
        ->and($ctx->report->table('icerikler')->importedCount())->toBe(0);
});

it('compares a new row with an earlier import but never changes the earlier one', function () {
    $later = LegacyDatabase::content(['baslik' => 'Genel Kurul toplantısı yapıldı', 'gorseller' => null, 'yayin_tarihi' => '2026-03-09']);

    $earlier = LegacyDatabase::content(['baslik' => 'Genel Kurul toplantısı yapıldı', 'gorseller' => null, 'yayin_tarihi' => '2026-03-05']);

    $ctx = rerunContent($this->source);

    // 2026-03-05 is earlier than the one imported before (03-07): the old row is part of the cluster
    // but stays untouched, the new later row points at the earliest one.
    expect(rerunPost($this->id)->possible_duplicate_of_id)->toBeNull()
        ->and(rerunPost($earlier)->possible_duplicate_of_id)->toBeNull()
        ->and(rerunPost($later)->possible_duplicate_of_id)->toBe(rerunPost($earlier)->id)
        ->and($ctx->report->table('icerikler')->importedCount())->toBe(2);
});
