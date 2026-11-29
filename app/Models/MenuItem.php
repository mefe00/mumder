<?php

namespace App\Models;

use App\Casts\SafeUrlCast;
use App\Enums\ButtonStyle;
use App\Enums\MenuLocation;
use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Header or footer menu entry. It points to a page or to a link, never both, and nests up to three levels (the footer menu up to two).
 *
 * @property int $id
 * @property MenuLocation $location
 * @property int|null $parent_id
 * @property string $label
 * @property string|null $description
 * @property int|null $page_id
 * @property string|null $url
 * @property bool $is_button
 * @property ButtonStyle|null $button_style
 */
class MenuItem extends Model
{
    public const MAX_LEVEL = 3;

    public const FOOTER_MAX_LEVEL = 2;

    public const DESCRIPTION_MAX_LENGTH = 200;

    /** @use HasFactory<MenuItemFactory> */
    use HasFactory, LogsChanges, Sortable;

    protected $fillable = [
        'location', 'parent_id', 'label', 'description', 'page_id', 'url', 'sort_order', 'is_button', 'button_style',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'location' => MenuLocation::class,
            'url' => SafeUrlCast::class.':relative',
            'is_button' => 'boolean',
            'button_style' => ButtonStyle::class,
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MenuItem $item): void {
            $item->description = filled($item->description) ? trim($item->description) : null;

            if ($item->description !== null && mb_strlen($item->description) > self::DESCRIPTION_MAX_LENGTH) {
                throw ValidationException::withMessages([
                    'description' => 'Açıklama en fazla '.self::DESCRIPTION_MAX_LENGTH.' karakter olabilir.',
                ]);
            }

            $item->guardTarget();
            $item->guardButton();
            $item->guardParent();
        });
    }

    /**
     * @return BelongsTo<MenuItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->ordered();
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class)->withTrashed();
    }

    /**
     * Where the entry leads: the page path or the link.
     */
    public function targetUrl(): ?string
    {
        return $this->page_id !== null ? $this->page?->path() : $this->url;
    }

    /**
     * Deepest level the given menu may have.
     */
    public static function maxLevel(MenuLocation $location): int
    {
        return $location === MenuLocation::Footer ? self::FOOTER_MAX_LEVEL : self::MAX_LEVEL;
    }

    /**
     * Level of this entry: 1 for the top level.
     */
    public function level(): int
    {
        return self::levelBelow($this->parent_id);
    }

    /**
     * Level an entry would get under the given parent (null: top level). A loop counts as too deep.
     */
    public static function levelBelow(?int $parentId): int
    {
        $level = 1;
        $seen = [];

        while ($parentId !== null) {
            if (in_array($parentId, $seen, true)) {
                return PHP_INT_MAX;
            }

            $seen[] = $parentId;
            $level++;
            $parentId = static::query()->whereKey($parentId)->value('parent_id');
        }

        return $level;
    }

    /**
     * Height of the subtree: 1 for a leaf.
     */
    public function height(): int
    {
        $height = 1;
        $level = [$this->getKey()];

        // Capped: the guards keep the tree acyclic, the cap only protects against hand-edited data.
        while ($height < 10 && ($level = static::query()->whereIn('parent_id', $level)->pluck('id')->all()) !== []) {
            $height++;
        }

        return $height;
    }

    /**
     * IDs of every entry below this one.
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $ids = [];
        $level = [$this->getKey()];

        while ($level !== []) {
            $level = array_diff(static::query()->whereIn('parent_id', $level)->pluck('id')->all(), $ids, [$this->getKey()]);
            array_push($ids, ...$level);
        }

        return $ids;
    }

    private function guardTarget(): void
    {
        if (($this->page_id !== null) === filled($this->url)) {
            throw ValidationException::withMessages([
                'url' => 'Menü öğesi ya bir sayfaya ya da geçerli bir bağlantıya (site içi yol, http, https, mailto, tel) gitmeli; ikisi birden olamaz.',
            ]);
        }
    }

    private function guardButton(): void
    {
        if (! $this->is_button) {
            $this->button_style = null;

            return;
        }

        if ($this->location !== MenuLocation::Header || $this->parent_id !== null) {
            throw ValidationException::withMessages([
                'is_button' => 'Buton yalnız üst menünün ilk seviyesinde olabilir.',
            ]);
        }

        if ($this->button_style === null) {
            throw ValidationException::withMessages(['button_style' => 'Buton stili seçilmeli.']);
        }
    }

    private function guardParent(): void
    {
        if ($this->exists && $this->isDirty('location') && $this->children()->exists()) {
            throw ValidationException::withMessages(['location' => 'Alt öğeleri olan bir öğe başka menüye taşınamaz.']);
        }

        if ($this->parent_id === null) {
            return;
        }

        $parent = static::query()->find($this->parent_id);

        if ($parent === null) {
            throw ValidationException::withMessages(['parent_id' => 'Üst öğe bulunamadı.']);
        }

        if ($parent->location !== $this->location) {
            throw ValidationException::withMessages(['parent_id' => 'Üst öğe aynı menüde olmalı.']);
        }

        if ($this->exists && ((int) $this->parent_id === $this->getKey() || in_array((int) $this->parent_id, $this->descendantIds(), true))) {
            throw ValidationException::withMessages(['parent_id' => 'Bir öğe kendisinin ya da alt öğelerinin altına taşınamaz.']);
        }

        $height = $this->exists ? $this->height() : 1;

        $maxLevel = self::maxLevel($this->location);

        if (self::levelBelow($this->parent_id) + $height - 1 > $maxLevel) {
            throw ValidationException::withMessages(['parent_id' => 'Menü en fazla '.$maxLevel.' seviye olabilir.']);
        }
    }
}
