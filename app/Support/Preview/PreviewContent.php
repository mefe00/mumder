<?php

namespace App\Support\Preview;

use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Post;
use App\Models\Service;
use App\Models\Stat;
use App\Settings\HomepageSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Content of the design previews: real published records, with clearly marked placeholders where the
 * database has nothing yet. Read only; only published content is ever returned. Posts flagged as possible duplicates by the import are left out.
 */
class PreviewContent
{
    /** Number of slider posts the "latest" list steps over. */
    private const SLIDER_LIMIT = 5;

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
     * Latest published posts, without the ones already in the slider (default slider size).
     *
     * @return Collection<int, Post>
     */
    public function latestPosts(int $limit): Collection
    {
        return Post::query()->published()
            ->whereNull('possible_duplicate_of_id')
            ->whereNotIn('id', $this->sliderPosts()->modelKeys())
            ->with('media')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array<int, array{label: string, value: string, suffix: string|null, placeholder: bool}>
     */
    public function stats(): array
    {
        $stats = Stat::query()->ordered()->get();

        if ($stats->isEmpty()) {
            return array_map(
                fn (int $number): array => ['label' => "Rakam başlığı {$number}", 'value' => '000', 'suffix' => null, 'placeholder' => true],
                range(1, 4),
            );
        }

        return $stats->map(fn (Stat $stat): array => [
            'label' => $stat->label,
            'value' => $stat->value,
            'suffix' => $stat->suffix,
            'placeholder' => false,
        ])->all();
    }

    /**
     * @return array<int, array{title: string, description: string, link: string|null, placeholder: bool}>
     */
    public function services(): array
    {
        $services = Service::query()->ordered()->get();

        if ($services->isEmpty()) {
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

        return $services->map(fn (Service $service): array => [
            'title' => $service->title,
            'description' => $service->description,
            'link' => $service->link,
            'placeholder' => false,
        ])->all();
    }

    /**
     * @return array{name: string, title: string, quote: string, photoUrl: string|null, placeholder: bool}
     */
    public function president(): array
    {
        $settings = $this->homepage;

        if (blank($settings->president_name) || blank($settings->president_quote)) {
            return [
                'name' => 'Başkan Adı Soyadı',
                'title' => 'Yönetim Kurulu Başkanı',
                'quote' => 'Bu, başkan mesajı için yer tutucu bir cümledir; gerçek alıntı eklendiğinde yerini alacaktır.',
                'photoUrl' => null,
                'placeholder' => true,
            ];
        }

        return [
            'name' => $settings->president_name,
            'title' => filled($settings->president_title) ? $settings->president_title : 'Yönetim Kurulu Başkanı',
            'quote' => $settings->president_quote,
            'photoUrl' => filled($settings->president_photo_path)
                ? Storage::disk('public')->url($settings->president_photo_path)
                : null,
            'placeholder' => false,
        ];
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
