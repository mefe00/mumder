<?php

namespace App\Http\Controllers;

use App\Models\AlumniStory;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Support\SiteMetadata;
use Illuminate\Http\Response;
use XMLWriter;

class SearchIndexController extends Controller
{
    public function robots(): Response
    {
        $text = ! app()->environment('production')
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow: /panel\nDisallow: /onizleme/\nSitemap: ".SiteMetadata::url('/sitemap.xml')."\n";

        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($this->paths() as $path) {
            $xml->startElement('url');
            $xml->writeElement('loc', SiteMetadata::url($path));
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** @return iterable<string> */
    private function paths(): iterable
    {
        foreach (SiteMetadata::INDEX_ROUTES as $name) {
            yield route($name, absolute: false);
        }

        $pages = [];
        foreach (Page::query()->published()->orderBy('id')->get(['id', 'parent_id', 'slug']) as $page) {
            $pages[$page->parent_id ?? 0][] = $page;
        }
        yield from $this->pagePaths($pages);

        foreach ([
            Post::query()->published()->whereNull('possible_duplicate_of_id'),
            Event::query()->published()->whereNull('possible_duplicate_of_id'),
            Gallery::query()->published(),
            Project::query()->published(),
            AlumniStory::query()->published(),
        ] as $query) {
            foreach ($query->orderBy('id')->cursor() as $item) {
                yield $item->url();
            }
        }
    }

    /**
     * @param  array<int, list<Page>>  $pages
     * @return iterable<string>
     */
    private function pagePaths(array $pages, int $parent = 0, string $prefix = '', int $depth = 1): iterable
    {
        foreach ($pages[$parent] ?? [] as $page) {
            $path = $prefix.'/'.$page->slug;
            yield $path;

            if ($depth < PageController::MAX_DEPTH) {
                yield from $this->pagePaths($pages, $page->id, $path, $depth + 1);
            }
        }
    }
}
