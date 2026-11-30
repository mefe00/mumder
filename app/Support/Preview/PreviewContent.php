<?php

namespace App\Support\Preview;

use App\Models\Alumnus;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\PartnerInstitution;
use App\Models\Post;
use App\Settings\HomepageSettings;
use App\Support\HomeContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Content of the design previews: the real home page content (HomeContent) with clearly marked placeholders
 * where the database has nothing yet. Read only.
 */
class PreviewContent
{
    private readonly HomeContent $home;

    public function __construct(private readonly HomepageSettings $homepage, ?HomeContent $home = null)
    {
        $this->home = $home ?? new HomeContent($homepage);
    }

    /**
     * Featured published posts; when there are none, the latest published posts.
     *
     * @return Collection<int, Post>
     */
    public function sliderPosts(int $limit = HomeContent::SLIDER_LIMIT): Collection
    {
        return $this->home->sliderPosts($limit);
    }

    /**
     * Latest published posts, without the ones already in the slider (default slider size).
     *
     * @return Collection<int, Post>
     */
    public function latestPosts(int $limit): Collection
    {
        return $this->home->latestPosts($limit);
    }

    /**
     * @return array<int, array{label: string, value: string, suffix: string|null, placeholder: bool}>
     */
    public function stats(): array
    {
        $stats = $this->home->stats();

        if ($stats === []) {
            return array_map(
                fn (int $number): array => ['label' => "Rakam başlığı {$number}", 'value' => '000', 'suffix' => null, 'placeholder' => true],
                range(1, 4),
            );
        }

        return array_map(fn (array $stat): array => $stat + ['placeholder' => false], $stats);
    }

    /**
     * @return array<int, array{title: string, description: string, link: string|null, placeholder: bool}>
     */
    public function services(): array
    {
        $services = $this->home->services();

        if ($services === []) {
            return array_map(
                fn (int $number): array => [
                    'title' => "Hizmet başlığı {$number}",
                    'description' => 'Bu, hizmet açıklaması için yer tutucu bir metindir.',
                    'link' => null,
                    'placeholder' => true,
                ],
                range(1, 6),
            );
        }

        return array_map(fn (array $service): array => $service + ['placeholder' => false], $services);
    }

    /**
     * @return array{name: string, title: string, quote: string, photoUrl: string|null, url: string|null, placeholder: bool}
     */
    public function president(): array
    {
        $president = $this->home->president();

        if ($president === null) {
            return [
                'name' => 'Başkan Adı Soyadı',
                'title' => 'Yönetim Kurulu Başkanı',
                'quote' => 'Bu, başkan mesajı için yer tutucu bir cümledir; gerçek alıntı eklendiğinde yerini alacaktır.',
                'photoUrl' => null,
                'url' => null,
                'placeholder' => true,
            ];
        }

        return $president + ['placeholder' => false];
    }

    public function publicBenefitText(): string
    {
        return $this->homepage->public_benefit_text;
    }

    /**
     * Current members of the board, chair first, then in the panel's sort order.
     *
     * @return Collection<int, BoardMember>
     */
    public function boardMembers(string $boardSlug = 'yonetim-kurulu'): Collection
    {
        $board = Board::query()->where('slug', $boardSlug)->first();

        if ($board === null) {
            return new Collection;
        }

        return $board->currentMembers()
            ->with('person.media')
            ->reorder()
            ->orderByDesc('is_chair')->orderBy('sort_order')->orderBy('id')
            ->get();
    }

    /**
     * Photos of the newest published galleries, taken round-robin so that they come from different galleries
     * (the first photo of each gallery, then the second of each, and so on).
     *
     * @return list<array{url: string, srcset: string|null, alt: string, galleryTitle: string, galleryUrl: string|null}>
     */
    public function galleryPhotos(int $limit = 12): array
    {
        $galleries = Gallery::query()->published()
            ->with('items.media')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit($limit)->get();

        $photos = [];

        for ($round = 0; count($photos) < $limit; $round++) {
            $added = false;

            foreach ($galleries as $gallery) {
                $item = $gallery->items->values()->get($round);

                if ($item === null) {
                    continue;
                }

                $added = true;
                $url = $item->imageUrl();

                if ($url !== null && count($photos) < $limit) {
                    $photos[] = [
                        'url' => $url,
                        'srcset' => $item->responsiveSrcset('image'),
                        'alt' => filled($item->alt) ? $item->alt : $gallery->title,
                        'galleryTitle' => $gallery->title,
                        'galleryUrl' => null,
                    ];
                }
            }

            if (! $added) {
                break;
            }
        }

        return $photos;
    }

    /**
     * The first alumni (featured first, then the panel's order) whose person has a photo.
     *
     * @return list<array{name: string, title: string|null, photoUrl: string, photoSrcset: string|null, photoAlt: string}>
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
     * @return list<array{title: string, startsAt: CarbonInterface, endsAt: CarbonInterface|null, location: string|null, imageUrl: string|null, imageSrcset: string|null, imageAlt: string, upcoming: bool}>
     */
    public function events(int $limit = 3): array
    {
        $upcoming = Event::query()->upcoming()->with('media')->limit($limit)->get();
        $isUpcoming = $upcoming->isNotEmpty();
        $events = $isUpcoming ? $upcoming : Event::query()->past()->with('media')->limit($limit)->get();

        return $events->map(fn (Event $event): array => [
            'title' => $event->title,
            'startsAt' => $event->starts_at,
            'endsAt' => $event->ends_at,
            'location' => filled($event->location) ? $event->location : null,
            'imageUrl' => $event->coverUrl(),
            'imageSrcset' => $event->coverSrcset(),
            'imageAlt' => filled($event->cover_alt) ? $event->cover_alt : $event->title,
            'upcoming' => $isUpcoming,
        ])->values()->all();
    }

    /**
     * Partner institutions whose benefit has not expired, in the panel's order.
     *
     * @return list<array{name: string, logoUrl: string|null, logoAlt: string, url: string|null}>
     */
    public function partners(): array
    {
        return PartnerInstitution::query()->active()->with('media')->ordered()->get()
            ->map(fn (PartnerInstitution $partner): array => [
                'name' => $partner->name,
                'logoUrl' => $partner->logoUrl(),
                'logoAlt' => filled($partner->logo_alt) ? $partner->logo_alt : $partner->name,
                'url' => $partner->url,
            ])->all();
    }
}
