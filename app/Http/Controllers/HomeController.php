<?php

namespace App\Http\Controllers;

use App\Support\HomeContent;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Home page. The data of a section that is switched off is sent empty.
     */
    public function __invoke(HomeContent $home): View
    {
        return view('pages.home', $home->pageData());
    }
}
