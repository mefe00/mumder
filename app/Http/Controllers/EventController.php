<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Contracts\View\View;

class EventController extends Controller
{
    public const PER_PAGE = 12;

    /**
     * Upcoming events (soonest first) and past ones (newest first, paginated). The clock decides which is which.
     */
    public function index(): View
    {
        return view('pages.etkinlikler.index', [
            'upcoming' => Event::query()->upcoming()->whereNull('possible_duplicate_of_id')->with('media')->get(),
            'past' => Event::query()->past()->whereNull('possible_duplicate_of_id')->with('media')->orderByDesc('id')->paginate(self::PER_PAGE),
            'breadcrumbs' => [['label' => 'Faaliyetler', 'url' => null], ['label' => 'Etkinlikler', 'url' => route('etkinlikler.index', absolute: false)]],
        ]);
    }

    public function show(string $slug): View
    {
        $event = Event::query()->published()->where('slug', $slug)->with('media')->firstOrFail();

        return $this->render($event);
    }

    public function render(Event $event): View
    {
        $event->loadMissing('media');

        return view('pages.etkinlikler.show', [
            'event' => $event,
            'hasEnded' => $event->hasEnded(),
            'breadcrumbs' => [
                ['label' => 'Faaliyetler', 'url' => null],
                ['label' => 'Etkinlikler', 'url' => route('etkinlikler.index', absolute: false)],
                ['label' => $event->title, 'url' => $event->url()],
            ],
        ]);
    }
}
