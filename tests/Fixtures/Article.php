<?php

namespace Tests\Fixtures;

use App\Http\Controllers\PreviewController;
use App\Models\Concerns\HasCoverImage;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Publishable;
use App\Models\Contracts\Previewable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/**
 * Test-only model exercising the shared model concerns.
 */
class Article extends Model implements HasMedia, Previewable
{
    use HasCoverImage, HasSeo, HasUniqueSlug, LogsChanges, Publishable, SoftDeletes;

    protected $table = 'fixture_articles';

    protected $guarded = [];

    public function previewUrl(): string
    {
        return PreviewController::urlFor($this);
    }
}
