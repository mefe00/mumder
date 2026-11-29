<?php

namespace App\Support;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Support\Collection;

/**
 * Builds the header (three levels) or footer (two levels) menu as a tree of MenuNode, read fresh on every call (caching comes in F7).
 *
 * Two queries in total: the menu items and the pages (trashed included, so a hierarchical path can be
 * resolved in memory). An item whose page is a draft, scheduled or deleted is left out with everything below it.
 */
class SiteMenu
{
    /**
     * Items whose page is a draft or scheduled are kept only with $includeDrafts (local previews);
     * items whose page is deleted or missing never appear.
     *
     * @return Collection<int, MenuNode>
     */
    public static function tree(MenuLocation $location, bool $includeDrafts = false): Collection
    {
        $items = [];

        foreach (MenuItem::query()
            ->where('location', $location)
            ->ordered()
            ->get(['id', 'location', 'parent_id', 'label', 'description', 'page_id', 'url', 'sort_order', 'is_button', 'button_style']) as $item) {
            $items[(int) $item->parent_id][] = $item;
        }

        /** @var Collection<int, Page> $pages */
        $pages = Page::withTrashed()->get(['id', 'parent_id', 'slug', 'status', 'published_at', 'deleted_at'])->keyBy('id');

        return self::build($items, $pages, 0, 1, MenuItem::maxLevel($location), $includeDrafts);
    }

    /**
     * @param  array<int, list<MenuItem>>  $items  grouped by parent id (0: top level), in sort order
     * @param  Collection<int, Page>  $pages
     * @return Collection<int, MenuNode>
     */
    private static function build(array $items, Collection $pages, int $parentId, int $level, int $maxLevel, bool $includeDrafts): Collection
    {
        $nodes = collect();

        foreach ($items[$parentId] ?? [] as $item) {
            $url = self::urlOf($item, $pages, $includeDrafts);

            if ($url === false) {
                continue;
            }

            $nodes->push(new MenuNode(
                label: $item->label,
                url: $url,
                isButton: $item->is_button,
                buttonStyle: $item->button_style,
                description: $item->description,
                children: $level < $maxLevel ? self::build($items, $pages, $item->id, $level + 1, $maxLevel, $includeDrafts) : collect(),
            ));
        }

        return $nodes;
    }

    /**
     * The entry's url, null when it has none, false when its page is not publicly there.
     *
     * @param  Collection<int, Page>  $pages
     */
    private static function urlOf(MenuItem $item, Collection $pages, bool $includeDrafts): string|false|null
    {
        if ($item->page_id === null) {
            return $item->url;
        }

        $page = $pages->get($item->page_id);

        if ($page === null || $page->trashed() || (! $includeDrafts && ! $page->isPublished())) {
            return false;
        }

        // Same result as Page::path(), without a query per ancestor. Stops on a loop.
        $slugs = [$page->slug];
        $seen = [$page->id];
        $parent = $page->parent_id === null ? null : $pages->get($page->parent_id);

        while ($parent !== null && ! in_array($parent->id, $seen, true)) {
            array_unshift($slugs, $parent->slug);
            $seen[] = $parent->id;
            $parent = $parent->parent_id === null ? null : $pages->get($parent->parent_id);
        }

        return '/'.implode('/', $slugs);
    }
}
