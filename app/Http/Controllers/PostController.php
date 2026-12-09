<?php

namespace App\Http\Controllers;

use App\Enums\PostType;
use App\Models\Gallery;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public const PER_PAGE = 12;

    /**
     * News list, newest first. `?tur=haber|duyuru` filters by type; any other value means no filter.
     */
    public function index(Request $request): View
    {
        $tur = $request->query('tur');
        $type = is_string($tur) ? PostType::tryFrom($tur) : null;

        $posts = $this->listed()
            ->when($type !== null, fn (Builder $query) => $query->where('type', $type))
            ->with('media')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('pages.haberler.index', [
            'posts' => $posts,
            'type' => $type,
            'types' => PostType::cases(),
            'breadcrumbs' => [['label' => 'Medya', 'url' => null], ['label' => 'Haberler', 'url' => route('haberler.index', absolute: false)]],
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::query()->published()->where('slug', $slug)->with('media')->firstOrFail();

        return $this->render($post);
    }

    public function render(Post $post): View
    {
        $post->loadMissing('media');
        $hasPublicationDate = $post->getAttribute('published_at') !== null;

        return view('pages.haberler.show', [
            'post' => $post,
            'photos' => $this->photos($post),
            'previous' => $hasPublicationDate ? $this->neighbour($post, older: true) : null,
            'next' => $hasPublicationDate ? $this->neighbour($post, older: false) : null,
            'related' => $this->listed()->whereKeyNot($post->getKey())->with('media')
                ->orderByDesc('published_at')->orderByDesc('id')->limit(3)->get(),
            'sourceUrl' => $post->safeSourceUrl(),
            'breadcrumbs' => [
                ['label' => 'Medya', 'url' => null],
                ['label' => 'Haberler', 'url' => route('haberler.index', absolute: false)],
                ['label' => $post->title, 'url' => $post->url()],
            ],
        ]);
    }

    /**
     * Published posts without the ones the import flagged as possible duplicates.
     *
     * @return Builder<Post>
     */
    private function listed(): Builder
    {
        return Post::query()->published()->whereNull('possible_duplicate_of_id');
    }

    /**
     * The neighbouring listed post: the one published just before (older) or just after (newer).
     */
    private function neighbour(Post $post, bool $older): ?Post
    {
        $operator = $older ? '<' : '>';
        $publishedAt = $post->getAttribute('published_at');

        return $this->listed()
            ->where(fn (Builder $query) => $query
                ->where('published_at', $operator, $publishedAt)
                ->orWhere(fn (Builder $query) => $query
                    ->where('published_at', $publishedAt)
                    ->where('id', $operator, $post->getKey())))
            ->orderBy('published_at', $older ? 'desc' : 'asc')
            ->orderBy('id', $older ? 'desc' : 'asc')
            ->first();
    }

    /**
     * Photos of the linked gallery when that gallery is published.
     *
     * @return list<array{url: string, srcset: string|null, alt: string, caption: string|null}>
     */
    private function photos(Post $post): array
    {
        if ($post->gallery_id === null) {
            return [];
        }

        $gallery = Gallery::query()->published()->with('items.media')->find($post->gallery_id);

        return $gallery === null ? [] : GalleryController::photosOf($gallery);
    }
}
