<?php

namespace App\Support;

use App\Models\Board;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Real content of the home page. Read only; only published content is returned, and posts the import flagged
 * as possible duplicates are left out. Empty sections come back empty (no placeholders).
 */
class HomeContent
{
    /** Number of slider posts the "latest" list steps over. */
    public const SLIDER_LIMIT = 5;

    /** Slug of the "Başkan'dan Mesaj" page. */
    private const PRESIDENT_PAGE_SLUG = 'baskandan-mesaj';

    /** @var array<int, Collection<int, Post>> */
    private array $slider = [];

    public function __construct(private readonly HomepageSettings $homepage) {}

    /**
     * Featured published posts; when there are none, the latest published posts.
     *
     * @return Collection<int, Post>
     */
    public function sliderPosts(int $limit = self::SLIDER_LIMIT): Collection
    {
        return $this->slider[$limit] ??= $this->featuredOrLatest($limit);
    }

    /**
     * Latest published posts, without the ones already in the slider (default slider size) unless $excludeSlider is false.
     *
     * @return Collection<int, Post>
     */
    public function latestPosts(int $limit = 4, bool $excludeSlider = true): Collection
    {
        $query = Post::query()->published()
            ->whereNull('possible_duplicate_of_id')
            ->with('media')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit($limit);

        if ($excludeSlider) {
            $query->whereNotIn('id', $this->sliderPosts()->modelKeys());
        }

        return $query->get();
    }

    /**
     * @return array<int, array{label: string, value: string, suffix: string|null}>
     */
    public function stats(): array
    {
        return Stat::query()->ordered()->get()
            ->map(fn (Stat $stat): array => [
                'label' => $stat->label,
                'value' => $stat->value,
                'suffix' => $stat->suffix,
            ])->all();
    }

    /**
     * @return array<int, array{title: string, description: string, link: string|null}>
     */
    public function services(): array
    {
        return Service::query()->ordered()->get()
            ->map(fn (Service $service): array => [
                'title' => $service->title,
                'description' => $service->description,
                'link' => $service->link,
            ])->all();
    }

    /**
     * Null while the name or the quote is empty. The photo is the one set in the settings, else the chair's photo.
     *
     * @return array{name: string, title: string, quote: string, photoUrl: string|null, url: string|null}|null
     */
    public function president(): ?array
    {
        $settings = $this->homepage;

        if (blank($settings->president_name) || blank($settings->president_quote)) {
            return null;
        }

        return [
            'name' => $settings->president_name,
            'title' => filled($settings->president_title) ? $settings->president_title : 'Yönetim Kurulu Başkanı',
            'quote' => $settings->president_quote,
            'photoUrl' => filled($settings->president_photo_path)
                ? Storage::disk('public')->url($settings->president_photo_path)
                : $this->chairPhotoUrl(),
            'url' => $this->presidentPageUrl(),
        ];
    }

    public function publicBenefitText(): ?string
    {
        return filled($this->homepage->public_benefit_text) ? $this->homepage->public_benefit_text : null;
    }

    /**
     * Variables of the home page view. The data of a section that is switched off is empty.
     *
     * @return array<string, mixed>
     */
    public function pageData(int $latestLimit = 4): array
    {
        $sections = $this->sections();
        $open = fn (string $section): bool => $sections[$section] ?? false;

        return [
            'slides' => $open('slider') ? $this->sliderPosts() : new Collection,
            'latestPosts' => $open('latest_news') ? $this->latestPosts($latestLimit, excludeSlider: $open('slider')) : new Collection,
            'stats' => $open('stats') ? $this->stats() : [],
            'services' => $open('services') ? $this->services() : [],
            'president' => $open('president') ? $this->president() : null,
            'publicBenefitText' => $open('public_benefit') ? $this->publicBenefitText() : null,
            'sections' => $sections,
        ];
    }

    /**
     * @return array<string, bool>
     */
    public function sections(): array
    {
        return $this->homepage->sections;
    }

    /**
     * Photo of the current chair of the Yönetim Kurulu (small conversion), if the person has one.
     */
    private function chairPhotoUrl(): ?string
    {
        $board = Board::query()->where('slug', 'yonetim-kurulu')->first();

        $chair = $board?->currentMembers()
            ->where('is_chair', true)
            ->with('person.media')
            ->reorder()
            ->orderBy('sort_order')->orderBy('id')
            ->first();

        return $chair?->person?->photoUrl('480');
    }

    /**
     * Address of the published "Başkan'dan Mesaj" page; null when it is missing, deleted, a draft or scheduled
     * (or any ancestor is).
     */
    private function presidentPageUrl(): ?string
    {
        $page = Page::query()->published()->where('slug', self::PRESIDENT_PAGE_SLUG)->first();

        if ($page === null) {
            return null;
        }

        for ($parentId = $page->parent_id, $guard = 0; $parentId !== null && $guard < 10; $guard++) {
            $parent = Page::query()->published()->find($parentId);

            if ($parent === null) {
                return null;
            }

            $parentId = $parent->parent_id;
        }

        return $page->path();
    }

    /**
     * @return Collection<int, Post>
     */
    private function featuredOrLatest(int $limit): Collection
    {
        $posts = Post::query()->featured()->whereNull('possible_duplicate_of_id')->with('media')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit($limit)->get();

        if ($posts->isNotEmpty()) {
            return $posts;
        }

        return Post::query()->published()->whereNull('possible_duplicate_of_id')->with('media')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit($limit)->get();
    }
}
