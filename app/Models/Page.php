<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\PageTemplate;
use App\Http\Controllers\PreviewController;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Publishable;
use App\Models\Concerns\Sortable;
use App\Models\Contracts\Previewable;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Fixed page in a tree. The URL is the slugs of its ancestors and itself ("/hakkimizda/tarihcemiz").
 *
 * `template_options` holds the options of the chosen template only (see PageTemplate::optionKeys()).
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $title
 * @property string $slug
 * @property PageTemplate $template
 * @property array<string, mixed>|null $template_options
 */
class Page extends Model implements HasMedia, Previewable
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasSeo, HasUniqueSlug, InteractsWithMedia, LogsChanges, Publishable, SoftDeletes, Sortable;

    protected $fillable = [
        'parent_id', 'title', 'slug', 'body', 'template', 'template_options', 'sort_order',
        'status', 'published_at', 'seo_title', 'seo_description',
    ];

    protected $attributes = ['template' => 'default'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'body' => CleanHtml::class.':images',
            'template' => PageTemplate::class,
            'template_options' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            $page->guardParent();
            $page->keepOwnTemplateOptions();
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og_image')->useDisk('public')->singleFile();
    }

    /**
     * Trashed parents still count: the path of a child must not change when its parent is trashed.
     *
     * @return BelongsTo<Page, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id')->withTrashed();
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->ordered();
    }

    /**
     * Slugs of the ancestors and the page itself, joined: "/hakkimizda/tarihcemiz".
     */
    public function path(): string
    {
        $slugs = [$this->slug];

        foreach ($this->ancestors() as $ancestor) {
            array_unshift($slugs, $ancestor->slug);
        }

        return '/'.implode('/', $slugs);
    }

    /**
     * Whether the page, or any ancestor at the top of its tree, is the root with the given slug.
     */
    public function isInSection(string $rootSlug): bool
    {
        $root = $this->ancestors()->last() ?? $this;

        return $root->slug === $rootSlug;
    }

    /**
     * IDs of the top-level page with the given slug and of everything below it (trashed included).
     *
     * @return array<int, int>
     */
    public static function sectionIds(string $rootSlug): array
    {
        $rootId = static::withTrashed()->whereNull('parent_id')->where('slug', $rootSlug)->value('id');

        if ($rootId === null) {
            return [];
        }

        $ids = [$rootId];
        $level = [$rootId];

        while ($level !== []) {
            $level = array_diff(static::withTrashed()->whereIn('parent_id', $level)->pluck('id')->all(), $ids);
            array_push($ids, ...$level);
        }

        return $ids;
    }

    /**
     * IDs of every page below this one, at any depth.
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $ids = [];
        $level = [$this->getKey()];

        while ($level !== []) {
            $level = array_diff(static::withTrashed()->whereIn('parent_id', $level)->pluck('id')->all(), $ids, [$this->getKey()]);
            array_push($ids, ...$level);
        }

        return $ids;
    }

    public function previewUrl(): string
    {
        return PreviewController::urlFor($this);
    }

    /**
     * Ancestors from the parent upwards. Stops on a loop instead of following it.
     *
     * @return Collection<int, Page>
     */
    private function ancestors(): Collection
    {
        $ancestors = collect();
        $seen = [$this->getKey()];
        $parentId = $this->parent_id;

        while ($parentId !== null && ! in_array($parentId, $seen, true)) {
            $parent = static::withTrashed()->find($parentId, ['id', 'parent_id', 'slug']);

            if ($parent === null) {
                break;
            }

            $ancestors->push($parent);
            $seen[] = $parent->id;
            $parentId = $parent->parent_id;
        }

        return $ancestors;
    }

    /**
     * A page cannot sit below itself or one of its own descendants.
     */
    private function guardParent(): void
    {
        if ($this->parent_id === null || ! $this->exists) {
            return;
        }

        if ((int) $this->parent_id === $this->getKey() || in_array((int) $this->parent_id, $this->descendantIds(), true)) {
            throw ValidationException::withMessages([
                'parent_id' => 'Bir sayfa kendisinin ya da alt sayfalarının altına taşınamaz.',
            ]);
        }
    }

    /**
     * Keeps only the options of the current template and casts the board id.
     */
    private function keepOwnTemplateOptions(): void
    {
        $template = $this->template ?? PageTemplate::Default;
        $options = array_intersect_key((array) $this->template_options, array_flip($template->optionKeys()));
        $options = array_filter($options, static fn (mixed $value): bool => $value !== null && $value !== '');

        if (isset($options['board_id'])) {
            $options['board_id'] = (int) $options['board_id'];
        }

        $this->template_options = $options === [] ? null : $options;
    }
}
