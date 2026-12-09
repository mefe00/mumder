<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\PageData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The fallback route: shows the fixed page whose path equals the request path, else hands the request to
 * RedirectFallbackController (redirect table, old image addresses, 404).
 *
 * The path is resolved one slug at a time (root with parent_id null, then child by child); the page and every
 * ancestor must be published and not trashed. A trailing slash does not matter; the slugs must match exactly
 * (the database collation is case-insensitive, the comparison here is not).
 */
class PageController extends Controller
{
    public const MAX_DEPTH = 8;

    public function __invoke(Request $request): View|RedirectResponse
    {
        $chain = self::resolve($request->getPathInfo());

        if ($chain === null) {
            return app(RedirectFallbackController::class)($request);
        }

        return $this->render($chain[array_key_last($chain)], $chain);
    }

    /** @param non-empty-list<Page>|null $chain */
    public function render(Page $page, ?array $chain = null): View
    {
        if ($chain === null) {
            $chain = [$page];
            $ancestor = $page;
            while (count($chain) < self::MAX_DEPTH && $ancestor->parent !== null) {
                $ancestor = $ancestor->parent;
                array_unshift($chain, $ancestor);
            }
        }

        return view('pages.page.'.$page->template->value, PageData::for($page, $chain));
    }

    /**
     * Root-first chain of published pages for the path, or null.
     *
     * @return non-empty-list<Page>|null
     */
    public static function resolve(string $pathInfo): ?array
    {
        $segments = explode('/', trim($pathInfo, '/'));

        if ($segments === [''] || count($segments) > self::MAX_DEPTH) {
            return null;
        }

        $chain = [];
        $parentId = null;

        foreach ($segments as $segment) {
            $slug = rawurldecode($segment);

            if ($slug === '' || ! mb_check_encoding($slug, 'UTF-8')) {
                return null;
            }

            $page = Page::query()->published()->where('parent_id', $parentId)->where('slug', $slug)->first();

            if (! $page instanceof Page || $page->slug !== $slug) {
                return null;
            }

            $chain[] = $page;
            $parentId = $page->id;
        }

        return $chain;
    }
}
