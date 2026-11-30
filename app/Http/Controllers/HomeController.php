<?php

namespace App\Http\Controllers;

use App\Support\HomeContent;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

class HomeController extends Controller
{
    /**
     * Home page. The data of a section that is switched off is sent empty.
     */
    public function __invoke(HomeContent $home): View
    {
        $sections = $home->sections();
        $open = fn (string $section): bool => $sections[$section] ?? false;

        return view('pages.home', [
            'slides' => $open('slider') ? $home->sliderPosts() : new Collection,
            'latestPosts' => $open('latest_news') ? $home->latestPosts(excludeSlider: $open('slider')) : new Collection,
            'stats' => $open('stats') ? $home->stats() : [],
            'services' => $open('services') ? $home->services() : [],
            'president' => $open('president') ? $home->president() : null,
            'publicBenefitText' => $open('public_benefit') ? $home->publicBenefitText() : null,
            'sections' => $sections,
        ]);
    }
}
