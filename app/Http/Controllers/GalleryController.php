<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use Illuminate\Contracts\View\View;

class GalleryController extends Controller
{
    public const PER_PAGE = 12;

    public function index(): View
    {
        $galleries = Gallery::query()->published()
            ->withCount('items')
            ->with('coverItem.media')
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return view('pages.galeri.index', [
            'galleries' => $galleries,
            'breadcrumbs' => [['label' => 'Medya', 'url' => null], ['label' => 'Galeri', 'url' => route('galeri.index', absolute: false)]],
        ]);
    }

    public function show(string $slug): View
    {
        $gallery = Gallery::query()->published()->where('slug', $slug)->with('items.media')->firstOrFail();

        return $this->render($gallery);
    }

    public function render(Gallery $gallery): View
    {
        $gallery->loadMissing('items.media');

        return view('pages.galeri.show', [
            'gallery' => $gallery,
            'photos' => self::photosOf($gallery),
            'breadcrumbs' => [
                ['label' => 'Medya', 'url' => null],
                ['label' => 'Galeri', 'url' => route('galeri.index', absolute: false)],
                ['label' => $gallery->title, 'url' => $gallery->url()],
            ],
        ]);
    }

    /**
     * Photos of a gallery in their sort order; an item without an image is left out.
     *
     * @return list<array{url: string, srcset: string|null, alt: string, caption: string|null}>
     */
    public static function photosOf(Gallery $gallery): array
    {
        $photos = [];

        foreach ($gallery->items as $item) {
            $url = $item->imageUrl();

            if ($url === null) {
                continue;
            }

            $photos[] = [
                'url' => $url,
                'srcset' => $item->responsiveSrcset('image'),
                'alt' => filled($item->alt) ? $item->alt : $gallery->title,
                'caption' => filled($item->caption) ? $item->caption : null,
            ];
        }

        return $photos;
    }
}
