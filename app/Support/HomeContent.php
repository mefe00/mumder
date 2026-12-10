<?php

namespace App\Support;

use App\Models\Alumnus;
use App\Models\Board;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Page;
use App\Models\PartnerInstitution;
use App\Models\Person;
use App\Models\Post;
use App\Models\Service;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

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
     * The home page requires a quotation. The message page can show the current chair's portrait without one.
     *
     * @return array{name: string, title: string, quote: string, photoUrl: string|null, url: string|null}|null
     */
    public function president(bool $requireQuote = true): ?array
    {
        $settings = $this->homepage;

        if ($requireQuote && (blank($settings->president_name) || blank($settings->president_quote))) {
            return null;
        }

        $chair = blank($settings->president_name) || blank($settings->president_photo_path) ? $this->currentChair() : null;
        $name = filled($settings->president_name) ? $settings->president_name : $chair?->name;
        if (blank($name)) {
            return null;
        }

        $photoUrl = filled($settings->president_photo_path)
            ? Storage::disk('public')->url($settings->president_photo_path)
            : $chair?->photoUrl('480');

        if (! $requireQuote && $photoUrl === null && Str::lower(Str::ascii(trim($name), 'tr')) === 'mehmet genc') {
            $photoUrl = asset('images/mehmet-genc.webp');
        }

        return [
            'name' => $name,
            'title' => filled($settings->president_title) ? $settings->president_title : 'Yönetim Kurulu Başkanı',
            'quote' => (string) $settings->president_quote,
            'photoUrl' => $photoUrl,
            'url' => $this->presidentPageUrl(),
        ];
    }

    public function publicBenefitText(): ?string
    {
        return filled($this->homepage->public_benefit_text) ? $this->homepage->public_benefit_text : null;
    }

    /**
     * Photos of the newest published galleries, taken round-robin so that they come from different galleries
     * (the first photo of each gallery, then the second of each, and so on).
     *
     * Truncated legacy images (flat grey lower part) are skipped here only, and so are repeats of the same frame
     * (same file size and pixel size, e.g. one photo kept in two galleries): the first one stays. To still reach
     * the limit, more candidates than the limit are read.
     *
     * @return list<array{id: int, url: string, srcset: string|null, alt: string, galleryTitle: string, galleryUrl: string|null, ratio: float|null, poster: bool|null}>
     */
    public function galleryPhotos(int $limit = 12): array
    {
        $candidates = $limit * 2;

        $galleries = Gallery::query()->published()
            ->with(['items' => fn ($items) => $items->limit($candidates), 'items.media'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit($candidates)->get();

        $photos = [];
        $seen = [];

        for ($round = 0; count($photos) < $limit; $round++) {
            $added = false;

            foreach ($galleries as $gallery) {
                $item = $gallery->items->values()->get($round);

                if ($item === null) {
                    continue;
                }

                $added = true;
                $url = $item->imageUrl();

                if ($url === null || count($photos) >= $limit || $item->imageIsTruncated('image')) {
                    continue;
                }

                $ratio = $item->imageRatio('image');
                $fingerprint = $this->imageFingerprint($item);

                if ($fingerprint !== null && isset($seen[$fingerprint])) {
                    continue;
                }

                if ($fingerprint !== null) {
                    $seen[$fingerprint] = true;
                }

                $photos[] = [
                    'id' => $item->id,
                    'url' => $url,
                    'srcset' => $item->responsiveSrcset('image'),
                    'alt' => filled($item->alt) ? $item->alt : $gallery->title,
                    'galleryTitle' => $gallery->title,
                    'galleryUrl' => null,
                    'ratio' => $ratio,
                    'poster' => $item->imagePoster('image'),
                ];
            }

            if (! $added) {
                break;
            }
        }

        return $photos;
    }

    /**
     * Same file size and same pixel size count as the same frame; null when the item has no sized image.
     */
    private function imageFingerprint(GalleryItem $item): ?string
    {
        $media = $item->getFirstMedia('image');
        $size = $media instanceof Media ? MediaDimensions::stored($media) : null;

        return $media instanceof Media && $size !== null
            ? $media->size.':'.$size[0].'x'.$size[1]
            : null;
    }

    /**
     * The first alumni (featured first, then the panel's order) whose person has a photo.
     *
     * @return list<array{id: int, name: string, title: string|null, photoUrl: string, photoSrcset: string|null, photoAlt: string}>
     */
    public function alumni(int $limit = 6): array
    {
        $alumni = [];

        foreach (Alumnus::query()->with('person.media')->orderByDesc('is_featured')->ordered()->get() as $alumnus) {
            $person = $alumnus->person;
            $photoUrl = $person->trashed() ? null : $person->photoUrl();

            if ($photoUrl === null) {
                continue;
            }

            $alumni[] = [
                'id' => $alumnus->id,
                'name' => $person->name,
                'title' => filled($alumnus->current_position) ? $alumnus->current_position : ($person->title ?: null),
                'photoUrl' => $photoUrl,
                'photoSrcset' => $person->responsiveSrcset('photo'),
                'photoAlt' => filled($person->photo_alt) ? $person->photo_alt : $person->name,
            ];

            if (count($alumni) === $limit) {
                break;
            }
        }

        return $alumni;
    }

    /**
     * Up to three upcoming published events; when there are none, the three most recent past ones.
     *
     * @return list<array{id: int, title: string, url: string, startsAt: CarbonInterface, endsAt: CarbonInterface|null, location: string|null, imageUrl: string|null, imageSrcset: string|null, imageAlt: string, upcoming: bool, imageRatio: float|null, imagePoster: bool|null}>
     */
    public function events(int $limit = 3): array
    {
        $upcoming = Event::query()->upcoming()->whereNull('possible_duplicate_of_id')->with('media')->limit($limit)->get();
        $isUpcoming = $upcoming->isNotEmpty();
        $events = $isUpcoming ? $upcoming : Event::query()->past()->whereNull('possible_duplicate_of_id')->with('media')->limit($limit)->get();

        return $events->map(fn (Event $event): array => [
            'id' => $event->id,
            'title' => $event->title,
            'url' => $event->url(),
            'startsAt' => $event->starts_at,
            'endsAt' => $event->ends_at,
            'location' => filled($event->location) ? $event->location : null,
            'imageUrl' => $event->coverUrl(),
            'imageSrcset' => $event->coverSrcset(),
            'imageAlt' => filled($event->cover_alt) ? $event->cover_alt : $event->title,
            'upcoming' => $isUpcoming,
            'imageRatio' => $event->coverRatio(),
            'imagePoster' => $event->coverPoster(),
        ])->values()->all();
    }

    /**
     * Partner institutions whose benefit has not expired, in the panel's order.
     *
     * @return list<array{id: int, name: string, logoUrl: string|null, logoAlt: string, url: string|null}>
     */
    public function partners(): array
    {
        return PartnerInstitution::query()->active()->with('media')->ordered()->get()
            ->map(fn (PartnerInstitution $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'logoUrl' => $partner->logoUrl(),
                'logoAlt' => filled($partner->logo_alt) ? $partner->logo_alt : $partner->name,
                'url' => $partner->url,
            ])->all();
    }

    /**
     * The four quick access cards under the welcome text. The addresses are the fixed ones of SPEC §4 (the pages are
     * seeded at these places); they are not looked up by slug, because the same slug can exist in another branch
     * and a draft page must not leak its path. A page that is not published answers 404 like any other address.
     *
     * @return list<array{title: string, description: string, url: string}>
     */
    public function quickLinks(): array
    {
        return [
            [
                'title' => 'Burs Başvurusu',
                'description' => 'İhtiyaç sahibi öğrencilerimize eğitim hayatlarında destek sağlıyoruz.',
                'url' => '/burs/burs-basvurusu',
            ],
            [
                'title' => 'Üye Ol',
                'description' => 'Mezunlar topluluğunun bir parçası olun, ağımızdan yararlanın.',
                'url' => '/uye-ol',
            ],
            [
                'title' => 'Etkinlikler',
                'description' => 'Geziler, buluşmalar ve seminerlerle bir araya geliyoruz.',
                'url' => '/faaliyetler/etkinlikler',
            ],
            [
                'title' => 'Destek Ol',
                'description' => 'Bağışınızla yeni burslara ve projelere ortak olun.',
                'url' => '/destek-ol',
            ],
        ];
    }

    /**
     * Variables of the home page view. The data of a section that is switched off is empty.
     *
     * @return array<string, mixed>
     */
    public function pageData(int $latestLimit = 5): array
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
            'galleryPhotos' => $open('gallery') ? $this->galleryPhotos() : [],
            'alumni' => $open('alumni') ? $this->alumni() : [],
            'events' => $open('events') ? $this->events() : [],
            'partners' => $open('partners') ? $this->partners() : [],
            'quickLinks' => $open('welcome') ? $this->quickLinks() : [],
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

    private function currentChair(): ?Person
    {
        $board = Board::query()->where('slug', 'yonetim-kurulu')->first();

        $chair = $board?->currentMembers()
            ->where('is_chair', true)
            ->whereHas('person', fn ($query) => $query->withoutTrashed())
            ->with('person.media')
            ->reorder()
            ->orderBy('sort_order')->orderBy('id')
            ->first();

        return $chair?->person;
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
