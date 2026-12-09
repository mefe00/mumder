<?php

namespace App\Http\Controllers;

use App\Models\AlumniStory;
use Illuminate\Contracts\View\View;

class AlumniStoryController extends Controller
{
    public const PER_PAGE = 12;

    /**
     * Success stories, newest first. With no story the page answers 200 with an empty list.
     */
    public function index(): View
    {
        $stories = AlumniStory::query()->published()
            ->with(['media', 'alumnus.person'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return view('pages.mezun-hikayeleri.index', [
            'stories' => $stories,
            'breadcrumbs' => [['label' => 'Mezunlar', 'url' => null], ['label' => 'Mezun Hikâyeleri', 'url' => route('mezun-hikayeleri.index', absolute: false)]],
        ]);
    }

    public function show(string $slug): View
    {
        $story = AlumniStory::query()->published()->where('slug', $slug)->with(['media', 'alumnus.person.media'])->firstOrFail();

        return $this->render($story);
    }

    public function render(AlumniStory $story): View
    {
        $story->loadMissing(['media', 'alumnus.person.media']);
        $alumnus = $story->alumnus;
        $person = $alumnus->person;

        return view('pages.mezun-hikayeleri.show', [
            'story' => $story,
            'alumnus' => $alumnus,
            // A deleted person is not shown.
            'person' => $person->trashed() ? null : $person,
            'breadcrumbs' => [
                ['label' => 'Mezunlar', 'url' => null],
                ['label' => 'Mezun Hikâyeleri', 'url' => route('mezun-hikayeleri.index', absolute: false)],
                ['label' => $story->title, 'url' => $story->url()],
            ],
        ]);
    }
}
