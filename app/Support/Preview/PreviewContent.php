<?php

namespace App\Support\Preview;

use App\Models\Board;
use App\Models\BoardMember;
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
     * @return list<array{url: string, srcset: string|null, alt: string, galleryTitle: string, galleryUrl: string|null}>
     */
    public function galleryPhotos(int $limit = 12): array
    {
        return $this->home->galleryPhotos($limit);
    }

    /**
     * @return list<array{name: string, title: string|null, photoUrl: string, photoSrcset: string|null, photoAlt: string}>
     */
    public function alumni(int $limit = 6): array
    {
        return $this->home->alumni($limit);
    }

    /**
     * @return list<array{title: string, startsAt: CarbonInterface, endsAt: CarbonInterface|null, location: string|null, imageUrl: string|null, imageSrcset: string|null, imageAlt: string, upcoming: bool}>
     */
    public function events(int $limit = 3): array
    {
        return $this->home->events($limit);
    }

    /**
     * @return list<array{name: string, logoUrl: string|null, logoAlt: string, url: string|null}>
     */
    public function partners(): array
    {
        return $this->home->partners();
    }
}
