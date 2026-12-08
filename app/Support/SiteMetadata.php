<?php

namespace App\Support;

use App\Enums\PostType;
use App\Models\Event;
use App\Models\Post;
use App\Settings\GeneralSettings;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

final class SiteMetadata
{
    public const INDEX_ROUTES = [
        'home', 'haberler.index', 'galeri.index', 'bulten.index', 'etkinlikler.index',
        'projeler.index', 'mezunlar.index', 'mezun-hikayeleri.index', 'anlasmali-kurumlar.index',
    ];

    public static function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function canonical(Request $request): string
    {
        $query = [];
        $route = $request->route()?->getName();
        $type = $request->query('tur');
        if ($route === 'haberler.index' && is_string($type) && PostType::tryFrom($type) !== null) {
            $query['tur'] = $type;
        }
        $page = $request->query('page');
        if (in_array($route, self::INDEX_ROUTES, true) && $route !== 'home'
            && is_string($page) && ctype_digit($page) && (int) $page > 1) {
            $query['page'] = (int) $page;
        }

        return self::url(rtrim($request->getPathInfo(), '/'))
            .($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }

    /** @return array<string, mixed> */
    public static function organization(): array
    {
        $name = trim(app(GeneralSettings::class)->org_full_name);
        if ($name === '' || str_contains($name, '{{')) {
            $name = 'MÜMDER';
        }

        return ['@type' => 'NGO', '@id' => self::url('/#kurum'), 'name' => $name, 'url' => self::url('/')];
    }

    /** @return array<string, mixed> */
    public static function article(Post $post): array
    {
        $publishedAt = $post->getAttribute('published_at');
        $modifiedAt = $post->updated_at !== null && $post->created_at !== null && $post->updated_at->gt($post->created_at)
            ? $post->updated_at->toAtomString()
            : null;

        return array_filter([
            '@type' => $post->getRawOriginal('type') === PostType::Haber->value ? 'NewsArticle' : 'Article',
            'headline' => $post->title,
            'description' => $post->seoDescription(),
            'datePublished' => $publishedAt instanceof CarbonInterface ? $publishedAt->toAtomString() : null,
            'dateModified' => $modifiedAt,
            'mainEntityOfPage' => self::url($post->url()),
            'image' => $post->ogImageUrl(),
            'publisher' => self::organization(),
        ]);
    }

    /** @return array<string, mixed>|null */
    public static function event(Event $event): ?array
    {
        // Legacy events can have no location. The editor must enter it before the event is advertised to crawlers.
        if (blank($event->location)) {
            return null;
        }

        return array_filter([
            '@type' => 'Event',
            'name' => $event->title,
            'description' => $event->seoDescription(),
            'url' => self::url($event->url()),
            'startDate' => $event->starts_at->toAtomString(),
            'endDate' => $event->ends_at?->toAtomString(),
            'location' => ['@type' => 'Place', 'address' => $event->location],
            'image' => $event->ogImageUrl(),
            'organizer' => self::organization(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $entity
     * @param  list<array{label: string, url: string|null}>  $breadcrumbs
     * @return array<string, mixed>|null
     */
    public static function graph(?array $entity, array $breadcrumbs): ?array
    {
        $nodes = $entity === null ? [] : [$entity];
        $items = [];
        foreach ($breadcrumbs as $breadcrumb) {
            $path = $breadcrumb['url'];
            if ($path !== null && str_starts_with($path, '/') && ! str_starts_with($path, '//')) {
                $items[] = [
                    '@type' => 'ListItem', 'position' => count($items) + 1,
                    'name' => $breadcrumb['label'], 'item' => self::url($path),
                ];
            }
        }
        if (count($items) > 1) {
            $nodes[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
        }

        return $nodes === [] ? null : ['@context' => 'https://schema.org', '@graph' => $nodes];
    }
}
